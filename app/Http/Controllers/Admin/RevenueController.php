<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateLog;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $revenueTypes = Transaction::REVENUE_TYPES;
        $cancelRefundTypes = Transaction::CANCEL_REFUND_TYPES;
        $year = (int) $request->input('year', date('Y'));
        if ($year < 2020 || $year > 2100) {
            $year = (int) date('Y');
        }

        $rawMonth = $request->input('month');
        $month = ($rawMonth !== null && $rawMonth !== '' && (int) $rawMonth >= 1 && (int) $rawMonth <= 12)
            ? (int) $rawMonth
            : null;

        $statusFilter = (string) $request->input('status', 'all');
        if (!in_array($statusFilter, ['all', 'active', 'cancel_refund', 'excluded'], true)) {
            $statusFilter = 'all';
        }

        $search = trim((string) $request->input('search', ''));

        $isSqlite = DB::getDriverName() === 'sqlite';
        $monthExpr = $isSqlite ? "CAST(strftime('%m', created_at) AS INTEGER)" : 'MONTH(created_at)';
        $yearExpr = $isSqlite ? "CAST(strftime('%Y', created_at) AS INTEGER)" : 'YEAR(created_at)';

        $revInSql = "'" . implode("','", $revenueTypes) . "'";
        $cancelInSql = "'" . implode("','", $cancelRefundTypes) . "'";
        $isCancelRefundSql = "(type IN ({$cancelInSql}) OR (type = 'refund' AND idempotency_key LIKE 'admin_cancel_refund_vps_%'))";

        // 1. Tổng hợp toàn thời gian (All-time)
        $allTimeTxn = Transaction::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN ABS(amount) ELSE 0 END), 0) as gross_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(amount) ELSE 0 END), 0) as refund_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN provider_cost ELSE 0 END), 0) as gross_cost")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(provider_cost) ELSE 0 END), 0) as refund_cost")
            ->selectRaw("SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN 1 ELSE 0 END) as orders_count")
            ->selectRaw("SUM(CASE WHEN (type IN ({$revInSql}) OR {$isCancelRefundSql}) AND status = 'excluded' THEN 1 ELSE 0 END) as excluded_count")
            ->first();

        $allTimeAffiliate = (int) AffiliateLog::sum('commission');
        $allTimeGrossRev = (int) ($allTimeTxn->gross_revenue ?? 0);
        $allTimeRefundRev = (int) ($allTimeTxn->refund_revenue ?? 0);
        $allTimeNetRev = $allTimeGrossRev - $allTimeRefundRev;
        $allTimeGrossCost = (int) ($allTimeTxn->gross_cost ?? 0);
        $allTimeRefundCost = (int) ($allTimeTxn->refund_cost ?? 0);
        $allTimeNetCost = $allTimeGrossCost - $allTimeRefundCost;
        $allTimeNetProfit = $allTimeNetRev - $allTimeNetCost - $allTimeAffiliate;

        // 2. Tổng hợp theo từng tháng trong năm đang chọn ($year)
        $monthlyTxnRows = Transaction::query()
            ->whereYear('created_at', $year)
            ->selectRaw("{$monthExpr} as month")
            ->selectRaw("SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN 1 ELSE 0 END) as orders_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN ABS(amount) ELSE 0 END), 0) as gross_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(amount) ELSE 0 END), 0) as refund_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN provider_cost ELSE 0 END), 0) as gross_cost")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(provider_cost) ELSE 0 END), 0) as refund_cost")
            ->groupBy('month')
            ->get()
            ->keyBy(fn ($r) => (int) $r->month);

        $monthlyAffRows = AffiliateLog::query()
            ->whereYear('created_at', $year)
            ->selectRaw("{$monthExpr} as month, COALESCE(SUM(commission), 0) as affiliate")
            ->groupBy('month')
            ->get()
            ->keyBy(fn ($r) => (int) $r->month);

        $monthlyChart = [];
        $yearTotals = [
            'orders_count' => 0,
            'gross_revenue' => 0,
            'refund_revenue' => 0,
            'net_revenue' => 0,
            'gross_cost' => 0,
            'refund_cost' => 0,
            'net_cost' => 0,
            'affiliate' => 0,
            'net_profit' => 0,
        ];

        for ($m = 1; $m <= 12; $m++) {
            $r = $monthlyTxnRows->get($m);
            $a = $monthlyAffRows->get($m);

            $orders = (int) ($r->orders_count ?? 0);
            $grossRev = (int) ($r->gross_revenue ?? 0);
            $refundRev = (int) ($r->refund_revenue ?? 0);
            $netRev = $grossRev - $refundRev;
            $grossCost = (int) ($r->gross_cost ?? 0);
            $refundCost = (int) ($r->refund_cost ?? 0);
            $netCost = $grossCost - $refundCost;
            $aff = (int) ($a->affiliate ?? 0);
            $netProfit = $netRev - $netCost - $aff;
            $marginPct = $netRev > 0 ? round(($netProfit / $netRev) * 100, 1) : 0.0;

            $monthlyChart[] = [
                'month' => $m,
                'label' => 'T' . $m,
                'orders_count' => $orders,
                'gross_revenue' => $grossRev,
                'refund_revenue' => $refundRev,
                'revenue' => $netRev,
                'gross_cost' => $grossCost,
                'refund_cost' => $refundCost,
                'cost' => $netCost,
                'affiliate' => $aff,
                'profit' => $netProfit,
                'margin_percent' => $marginPct,
            ];

            $yearTotals['orders_count'] += $orders;
            $yearTotals['gross_revenue'] += $grossRev;
            $yearTotals['refund_revenue'] += $refundRev;
            $yearTotals['net_revenue'] += $netRev;
            $yearTotals['gross_cost'] += $grossCost;
            $yearTotals['refund_cost'] += $refundCost;
            $yearTotals['net_cost'] += $netCost;
            $yearTotals['affiliate'] += $aff;
            $yearTotals['net_profit'] += $netProfit;
        }

        // 3. Thẻ KPI động theo kỳ đang chọn (nếu chọn 1 tháng cụ thể thì show đúng tháng đó, ngược lại show cả năm)
        if ($month !== null) {
            $mRow = $monthlyChart[$month - 1];
            $periodMetrics = [
                'label' => "Tháng {$month}/{$year}",
                'orders_count' => $mRow['orders_count'],
                'gross_revenue' => $mRow['gross_revenue'],
                'refund_revenue' => $mRow['refund_revenue'],
                'net_revenue' => $mRow['revenue'],
                'gross_cost' => $mRow['gross_cost'],
                'refund_cost' => $mRow['refund_cost'],
                'net_cost' => $mRow['cost'],
                'affiliate' => $mRow['affiliate'],
                'net_profit' => $mRow['profit'],
                'margin_percent' => $mRow['margin_percent'],
            ];
        } else {
            $periodMetrics = array_merge($yearTotals, [
                'label' => "Cả năm {$year}",
                'margin_percent' => $yearTotals['net_revenue'] > 0
                    ? round(($yearTotals['net_profit'] / $yearTotals['net_revenue']) * 100, 1)
                    : 0.0,
            ]);
        }

        // 4. Bảng so sánh tổng hợp từng năm
        $yearlyTxnRows = Transaction::query()
            ->selectRaw("{$yearExpr} as yr")
            ->selectRaw("SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN 1 ELSE 0 END) as orders_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN ABS(amount) ELSE 0 END), 0) as gross_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(amount) ELSE 0 END), 0) as refund_revenue")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ({$revInSql}) AND status NOT IN ('refunded', 'excluded') THEN provider_cost ELSE 0 END), 0) as gross_cost")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$isCancelRefundSql} AND status != 'excluded' THEN ABS(provider_cost) ELSE 0 END), 0) as refund_cost")
            ->groupBy('yr')
            ->orderByDesc('yr')
            ->get()
            ->keyBy(fn ($r) => (int) $r->yr);

        $yearlyAffRows = AffiliateLog::query()
            ->selectRaw("{$yearExpr} as yr, COALESCE(SUM(commission), 0) as affiliate")
            ->groupBy('yr')
            ->get()
            ->keyBy(fn ($r) => (int) $r->yr);

        $availableYears = $yearlyTxnRows->keys()
            ->merge($yearlyAffRows->keys())
            ->push((int) date('Y'))
            ->push($year)
            ->map(fn ($y) => (int) $y)
            ->filter(fn ($y) => $y >= 2020)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $yearlySummary = [];
        foreach ($availableYears as $y) {
            $r = $yearlyTxnRows->get($y);
            $a = $yearlyAffRows->get($y);
            $grossRev = (int) ($r->gross_revenue ?? 0);
            $refundRev = (int) ($r->refund_revenue ?? 0);
            $netRev = $grossRev - $refundRev;
            $netCost = (int) ($r->gross_cost ?? 0) - (int) ($r->refund_cost ?? 0);
            $aff = (int) ($a->affiliate ?? 0);
            $netProfit = $netRev - $netCost - $aff;

            $yearlySummary[] = [
                'year' => $y,
                'orders_count' => (int) ($r->orders_count ?? 0),
                'gross_revenue' => $grossRev,
                'refund_revenue' => $refundRev,
                'net_revenue' => $netRev,
                'net_cost' => $netCost,
                'affiliate' => $aff,
                'net_profit' => $netProfit,
                'margin_percent' => $netRev > 0 ? round(($netProfit / $netRev) * 100, 1) : 0.0,
            ];
        }

        // 5. Bảng đối soát từng đơn hàng & bản ghi hoàn hủy (lọc đúng theo năm/tháng/trạng thái/tìm kiếm)
        $query = Transaction::with(['user:id,name,email'])
            ->where(function ($q) use ($revenueTypes, $cancelRefundTypes) {
                $q->whereIn('type', $revenueTypes)
                    ->orWhereIn('type', $cancelRefundTypes)
                    ->orWhere(function ($legacy) {
                        $legacy->where('type', 'refund')
                            ->where('idempotency_key', 'like', 'admin_cancel_refund_vps_%');
                    });
            })
            ->whereYear('created_at', $year)
            ->when($month !== null, fn ($q) => $q->whereMonth('created_at', $month))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($statusFilter === 'active') {
            $query->whereIn('type', $revenueTypes)->whereNotIn('status', ['refunded', 'excluded']);
        } elseif ($statusFilter === 'cancel_refund') {
            $query->where(function ($q) use ($cancelRefundTypes) {
                $q->whereIn('type', $cancelRefundTypes)
                    ->orWhere(function ($legacy) {
                        $legacy->where('type', 'refund')
                            ->where('idempotency_key', 'like', 'admin_cancel_refund_vps_%');
                    });
            });
        } elseif ($statusFilter === 'excluded') {
            $query->whereIn('status', ['excluded', 'refunded']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('coupon_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('vps', fn ($vq) => $vq->where('label', 'like', "%{$search}%")->orWhere('public_ip', 'like', "%{$search}%"))
                    ->orWhereHas('proxy', fn ($pq) => $pq->where('ip', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->paginate(20)->withQueryString()->through(function (Transaction $t) use ($cancelRefundTypes) {
            $isCancelRefund = in_array($t->type, $cancelRefundTypes, true)
                || ($t->type === 'refund' && str_starts_with((string) $t->idempotency_key, 'admin_cancel_refund_vps_'));
            $status = $t->status ?: 'completed';
            $rawAmount = abs((int) $t->amount);
            $rawCost = abs((int) $t->provider_cost);

            if ($status === 'refunded' || $status === 'excluded') {
                $netAmount = 0;
                $netCost = 0;
                $profit = 0;
            } elseif ($isCancelRefund) {
                $netAmount = -$rawAmount;
                $netCost = -$rawCost;
                $profit = $netAmount - $netCost;
            } else {
                $netAmount = $rawAmount;
                $netCost = $rawCost;
                $profit = $netAmount - $netCost;
            }

            $refundChannel = null;
            if ($isCancelRefund) {
                $refundChannel = $t->type === 'cancel_refund_bank' ? 'bank' : 'wallet';
            }

            return [
                'id' => $t->id,
                'code' => $t->code ?: ('#' . $t->id),
                'user_id' => $t->user?->id,
                'user_name' => $t->user?->name,
                'user_email' => $t->user?->email ?? 'Đã xóa',
                'type' => $t->type,
                'status' => $status,
                'is_cancel_refund' => $isCancelRefund,
                'refund_channel' => $refundChannel,
                'is_excluded' => $status === 'excluded',
                'can_toggle_exclude' => $status !== 'refunded',
                'description' => $t->description,
                'coupon_code' => $t->coupon_code,
                'discount_amount' => (int) $t->discount_amount,
                'amount' => $isCancelRefund ? -$rawAmount : $rawAmount,
                'provider_cost' => $isCancelRefund ? -$rawCost : $rawCost,
                'profit' => $profit,
                'created_at' => $t->created_at?->format('d/m/Y H:i'),
            ];
        });

        return Inertia::render('Admin/Revenue/Index', [
            'periodMetrics' => $periodMetrics,
            'allTimeMetrics' => [
                'orders_count' => (int) ($allTimeTxn->orders_count ?? 0),
                'gross_revenue' => $allTimeGrossRev,
                'refund_revenue' => $allTimeRefundRev,
                'net_revenue' => $allTimeNetRev,
                'net_cost' => $allTimeNetCost,
                'affiliate' => $allTimeAffiliate,
                'net_profit' => $allTimeNetProfit,
                'margin_percent' => $allTimeNetRev > 0 ? round(($allTimeNetProfit / $allTimeNetRev) * 100, 1) : 0.0,
                'excluded_count' => (int) ($allTimeTxn->excluded_count ?? 0),
            ],
            'year' => $year,
            'month' => $month,
            'availableYears' => $availableYears,
            'monthlyChart' => $monthlyChart,
            'yearlySummary' => $yearlySummary,
            'transactions' => $transactions,
            'filters' => [
                'search' => $search,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function yearly(Request $request)
    {
        return $this->index($request);
    }

    /**
     * Bật/tắt loại trừ giao dịch (VD: đơn mua test nội bộ) khỏi báo cáo Doanh thu mà không xóa mất lịch sử.
     */
    public function toggleExclude(Transaction $transaction)
    {
        if ($transaction->status === 'refunded') {
            return back()->with('info', 'Giao dịch này đã là đơn lỗi hoàn tiền tự động (đã được loại khỏi doanh thu).');
        }

        $nextStatus = $transaction->status === 'excluded' ? 'completed' : 'excluded';
        $transaction->update(['status' => $nextStatus]);

        return back()->with(
            'success',
            $nextStatus === 'excluded'
                ? "Đã đánh dấu đơn {$transaction->code} là đơn test / loại khỏi báo cáo doanh thu."
                : "Đã tính lại đơn {$transaction->code} vào báo cáo doanh thu."
        );
    }

    public function destroy(Transaction $transaction)
    {
        $transaction->delete();
        return back()->with('success', 'Đã xóa bản ghi giao dịch.');
    }
}
