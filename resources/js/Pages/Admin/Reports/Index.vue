<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatVnd } from '@/Composables/useFormat';
import { Calendar, BarChart3, Layers, ArrowUpRight } from 'lucide-vue-next';

interface PeriodMetrics {
    label: string;
    orders_count: number;
    gross_revenue: number;
    refund_revenue: number;
    net_revenue: number;
    gross_cost: number;
    refund_cost: number;
    net_cost: number;
    affiliate: number;
    net_profit: number;
    margin_percent: number;
}

interface MonthlyRow {
    month: number;
    label: string;
    orders_count: number;
    gross_revenue: number;
    refund_revenue: number;
    revenue: number;
    gross_cost: number;
    refund_cost: number;
    cost: number;
    affiliate: number;
    profit: number;
    margin_percent: number;
}

interface YearlyRow {
    year: number;
    orders_count: number;
    gross_revenue: number;
    refund_revenue: number;
    net_revenue: number;
    net_cost: number;
    affiliate: number;
    net_profit: number;
    margin_percent: number;
}

const props = defineProps<{
    periodMetrics: PeriodMetrics;
    allTimeMetrics: {
        orders_count: number;
        gross_revenue: number;
        refund_revenue: number;
        net_revenue: number;
        net_cost: number;
        affiliate: number;
        net_profit: number;
        margin_percent: number;
        excluded_count: number;
    };
    year: number;
    month: number | null;
    availableYears: number[];
    monthlyChart: MonthlyRow[];
    yearlySummary: YearlyRow[];
}>();

const breakdownTab = ref<'monthly' | 'yearly'>('monthly');

const maxBarValue = computed(() =>
    Math.max(1, ...props.monthlyChart.map((m) => Math.max(m.revenue, m.profit, 0)))
);

const yearTotalRow = computed(() => {
    return props.monthlyChart.reduce(
        (acc, m) => {
            acc.orders_count += m.orders_count;
            acc.gross_revenue += m.gross_revenue;
            acc.refund_revenue += m.refund_revenue;
            acc.revenue += m.revenue;
            acc.cost += m.cost;
            acc.affiliate += m.affiliate;
            acc.profit += m.profit;
            return acc;
        },
        { orders_count: 0, gross_revenue: 0, refund_revenue: 0, revenue: 0, cost: 0, affiliate: 0, profit: 0 }
    );
});

function formatCompactVnd(val: number): string {
    const abs = Math.abs(val);
    const sign = val < 0 ? '-' : '';
    if (abs === 0) return '0';
    if (abs >= 1_000_000_000) return `${sign}${(abs / 1_000_000_000).toFixed(1).replace(/\.0$/, '')}tỷ`;
    if (abs >= 1_000_000) return `${sign}${(abs / 1_000_000).toFixed(1).replace(/\.0$/, '')}tr`;
    if (abs >= 1_000) return `${sign}${Math.round(abs / 1_000)}k`;
    return `${sign}${abs}`;
}

function navigate(nextYear: number, nextMonth: number | null) {
    router.get(
        '/admin/reports',
        {
            year: nextYear,
            month: nextMonth ?? undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function selectYear(y: number) {
    navigate(y, null);
}

function selectMonth(m: number | null) {
    const target = m !== null && props.month === m ? null : m;
    navigate(props.year, target);
}
</script>

<template>
    <AdminLayout title="Báo cáo Dashboard — Biểu đồ & Thống kê">
        <Head title="Báo cáo Dashboard" />

        <div class="space-y-6">
            <!-- Thanh chọn Năm & Tháng -->
            <div class="surface-card p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <Calendar class="w-4 h-4 text-[#1D6AE5]" />
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#0B1437]">Kỳ thống kê:</span>
                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs font-extrabold text-[#1D6AE5]">
                            {{ periodMetrics.label }}
                        </span>
                        <span class="text-xs text-slate-500 font-medium">
                            ({{ periodMetrics.orders_count }} đơn hợp lệ)
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-bold text-slate-500 mr-0.5">Năm:</span>
                            <button
                                v-for="y in availableYears"
                                :key="y"
                                type="button"
                                @click="selectYear(y)"
                                class="px-3 py-1.5 rounded-lg text-xs font-mono-num font-bold border cursor-pointer transition shadow-2xs"
                                :class="y === year ? 'bg-[#0B1437] text-white border-[#0B1437]' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                            >
                                {{ y }}
                            </button>
                        </div>
                        <Link
                            :href="month ? `/admin/revenue?year=${year}&month=${month}&status=all` : `/admin/revenue?year=${year}&month=all&status=all`"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#1D6AE5] hover:bg-[#1558c4] text-white text-xs font-bold transition shadow-2xs"
                        >
                            <span>Xem danh sách đơn</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                </div>

                <!-- Chọn nhanh Tháng -->
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        @click="selectMonth(null)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border cursor-pointer transition"
                        :class="month === null ? 'bg-[#1D6AE5] text-white border-[#1D6AE5]' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                    >
                        Cả năm {{ year }}
                    </button>
                    <button
                        v-for="m in monthlyChart"
                        :key="`pill-${m.month}`"
                        type="button"
                        @click="selectMonth(m.month)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-mono-num font-bold border cursor-pointer transition"
                        :class="
                            month === m.month
                                ? 'bg-[#1D6AE5] text-white border-[#1D6AE5]'
                                : m.orders_count > 0 || m.refund_revenue > 0
                                    ? 'bg-white border-slate-200 text-[#0B1437] hover:border-[#1D6AE5]/50 hover:bg-blue-50/40'
                                    : 'bg-slate-50 border-slate-200/70 text-slate-400 hover:text-slate-600'
                        "
                    >
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <!-- 4 Thẻ KPI động -->
            <div class="surface-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 lg:divide-x divide-slate-200 text-xs rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="p-5">
                    <div class="text-xs text-slate-600 font-bold uppercase tracking-wider">Doanh thu ròng ({{ periodMetrics.label }})</div>
                    <div class="text-2xl font-black font-mono-num text-[#0B1437] mt-2">{{ formatVnd(periodMetrics.net_revenue) }}</div>
                    <div v-if="periodMetrics.refund_revenue > 0" class="text-[11px] font-mono-num font-semibold text-amber-700 mt-1">
                        Gộp {{ formatVnd(periodMetrics.gross_revenue) }} − Hoàn {{ formatVnd(periodMetrics.refund_revenue) }}
                    </div>
                    <div class="text-[11px] font-mono-num font-semibold text-slate-500 mt-1">
                        Lũy kế toàn thời gian: {{ formatVnd(allTimeMetrics.net_revenue) }}
                    </div>
                </div>
                <div class="p-5">
                    <div class="text-xs text-slate-600 font-bold uppercase tracking-wider">Giá vốn ròng ({{ periodMetrics.label }})</div>
                    <div class="text-2xl font-black font-mono-num text-slate-800 mt-2">{{ formatVnd(periodMetrics.net_cost) }}</div>
                    <div v-if="periodMetrics.refund_cost > 0" class="text-[11px] font-mono-num font-semibold text-emerald-700 mt-1">
                        Đối tác đã hoàn vốn: -{{ formatVnd(periodMetrics.refund_cost) }}
                    </div>
                    <div class="text-[11px] font-mono-num font-semibold text-slate-500 mt-1">
                        Lũy kế: {{ formatVnd(allTimeMetrics.net_cost) }}
                    </div>
                </div>
                <div class="p-5">
                    <div class="text-xs text-slate-600 font-bold uppercase tracking-wider">Chi Affiliate ({{ periodMetrics.label }})</div>
                    <div class="text-2xl font-black font-mono-num text-amber-700 mt-2">{{ formatVnd(periodMetrics.affiliate) }}</div>
                    <div class="text-[11px] font-mono-num font-semibold text-slate-500 mt-1">
                        Lũy kế: {{ formatVnd(allTimeMetrics.affiliate) }}
                    </div>
                    <div v-if="allTimeMetrics.excluded_count > 0" class="text-[11px] font-medium text-slate-500 mt-0.5">
                        Đang ẩn {{ allTimeMetrics.excluded_count }} đơn test
                    </div>
                </div>
                <div class="p-5 bg-emerald-50/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs text-emerald-900 font-bold uppercase tracking-wider">Lợi nhuận ròng</span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-mono-num font-extrabold text-[11px]">
                            Biên {{ periodMetrics.margin_percent }}%
                        </span>
                    </div>
                    <div
                        class="text-2xl font-black font-mono-num mt-2"
                        :class="periodMetrics.net_profit >= 0 ? 'text-emerald-800' : 'text-rose-700'"
                    >
                        {{ formatVnd(periodMetrics.net_profit) }}
                    </div>
                    <div class="text-[11px] text-emerald-800 font-bold font-mono-num mt-1">
                        Lãi ròng lũy kế: {{ formatVnd(allTimeMetrics.net_profit) }} ({{ allTimeMetrics.margin_percent }}%)
                    </div>
                </div>
            </div>

            <!-- Biểu đồ cột tương tác 12 tháng -->
            <div class="surface-card p-5 sm:p-6 space-y-5 rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#0B1437] flex items-center gap-2">
                            <BarChart3 class="w-4 h-4 text-[#1D6AE5]" />
                            <span>Biểu đồ Doanh thu ròng &amp; Lợi nhuận theo tháng ({{ year }})</span>
                        </h3>
                        <p class="text-xs text-slate-600 font-medium mt-0.5">
                            Đã tự động trừ đơn lỗi, đơn test (đã loại) và tiền hoàn hủy giữa kỳ. Bấm vào từng cột tháng để xem số chi tiết tháng đó.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-bold text-slate-600 shrink-0">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-[#1D6AE5]"></span> Doanh thu ròng
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span> Lãi ròng
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto pb-1">
                    <div class="grid grid-cols-12 gap-1.5 sm:gap-2 items-end h-56 pt-6 border-b border-slate-200 min-w-[600px]">
                        <button
                            v-for="m in monthlyChart"
                            :key="m.month"
                            type="button"
                            @click="selectMonth(m.month)"
                            class="flex flex-col items-center gap-1 h-full justify-end group rounded-t-xl px-1 pt-2 transition cursor-pointer"
                            :class="month === m.month ? 'bg-blue-50/90 ring-1 ring-[#1D6AE5]/40' : 'hover:bg-slate-50'"
                            :title="`${m.label}/${year} · Doanh thu ròng: ${formatVnd(m.revenue)} · Vốn ròng: ${formatVnd(m.cost)} · Affiliate: ${formatVnd(m.affiliate)} · Lãi ròng: ${formatVnd(m.profit)}`"
                        >
                            <span class="text-[10px] font-mono-num font-bold text-slate-600 group-hover:text-[#1D6AE5] leading-none">
                                {{ m.revenue !== 0 ? formatCompactVnd(m.revenue) : '' }}
                            </span>
                            <div class="w-full flex justify-center items-end gap-1 h-40">
                                <div
                                    class="w-3 sm:w-4 rounded-t transition-all"
                                    :class="month === m.month ? 'bg-[#1D6AE5]' : 'bg-[#1D6AE5]/85 group-hover:bg-[#1D6AE5]'"
                                    :style="{ height: `${m.revenue > 0 ? Math.max(4, Math.round((m.revenue / maxBarValue) * 100)) : 2}%` }"
                                />
                                <div
                                    class="w-3 sm:w-4 rounded-t transition-all"
                                    :class="m.profit >= 0 ? 'bg-emerald-600/85 group-hover:bg-emerald-600' : 'bg-rose-500'"
                                    :style="{ height: `${m.profit > 0 ? Math.max(3, Math.round((m.profit / maxBarValue) * 100)) : 2}%` }"
                                />
                            </div>
                            <span
                                class="text-xs font-mono-num font-bold pb-1.5"
                                :class="month === m.month ? 'text-[#1D6AE5]' : 'text-slate-600'"
                            >
                                {{ m.label }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bảng chi tiết 12 tháng & So sánh các năm -->
            <div class="surface-card p-5 sm:p-6 space-y-4 rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-xs font-bold">
                        <button
                            type="button"
                            @click="breakdownTab = 'monthly'"
                            class="px-3 py-1.5 rounded-lg cursor-pointer transition inline-flex items-center gap-1.5"
                            :class="breakdownTab === 'monthly' ? 'bg-white text-[#0B1437] shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            <Calendar class="w-3.5 h-3.5" />
                            <span>Chi tiết 12 tháng ({{ year }})</span>
                        </button>
                        <button
                            type="button"
                            @click="breakdownTab = 'yearly'"
                            class="px-3 py-1.5 rounded-lg cursor-pointer transition inline-flex items-center gap-1.5"
                            :class="breakdownTab === 'yearly' ? 'bg-white text-[#0B1437] shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            <Layers class="w-3.5 h-3.5" />
                            <span>Tổng hợp các năm ({{ yearlySummary.length }})</span>
                        </button>
                    </div>
                    <span class="text-[11px] text-slate-500 font-medium">
                        {{ breakdownTab === 'monthly' ? 'Bấm vào một tháng để xem KPI tháng đó hoặc bấm "Xem đơn" để đối soát.' : 'Bấm vào một năm để chuyển sang xem chi tiết 12 tháng của năm đó.' }}
                    </span>
                </div>

                <!-- Bảng chi tiết 12 tháng -->
                <div v-if="breakdownTab === 'monthly'" class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="py-2.5 px-3">Tháng</th>
                                <th class="py-2.5 px-3 text-right">Số đơn</th>
                                <th class="py-2.5 px-3 text-right">DT Gộp</th>
                                <th class="py-2.5 px-3 text-right">Hoàn khách</th>
                                <th class="py-2.5 px-3 text-right">DT Ròng</th>
                                <th class="py-2.5 px-3 text-right">Vốn ròng</th>
                                <th class="py-2.5 px-3 text-right">Affiliate</th>
                                <th class="py-2.5 px-3 text-right">Lãi ròng</th>
                                <th class="py-2.5 px-3 text-right">Biên</th>
                                <th class="py-2.5 px-3 text-right">Đơn hàng</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono-num">
                            <tr
                                v-for="m in monthlyChart"
                                :key="`row-${m.month}`"
                                @click="selectMonth(m.month)"
                                class="cursor-pointer transition"
                                :class="
                                    month === m.month
                                        ? 'bg-blue-50/80 font-bold'
                                        : m.orders_count === 0 && m.refund_revenue === 0
                                            ? 'text-slate-400 hover:bg-slate-50'
                                            : 'hover:bg-slate-50/80'
                                "
                            >
                                <td class="py-2.5 px-3 font-sans font-bold" :class="month === m.month ? 'text-[#1D6AE5]' : 'text-[#0B1437]'">
                                    Tháng {{ m.month }}/{{ year }}
                                </td>
                                <td class="py-2.5 px-3 text-right">{{ m.orders_count }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(m.gross_revenue) }}</td>
                                <td class="py-2.5 px-3 text-right" :class="m.refund_revenue > 0 ? 'text-rose-600 font-bold' : ''">
                                    {{ m.refund_revenue > 0 ? `-${formatVnd(m.refund_revenue)}` : '0đ' }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-extrabold text-[#0B1437]">{{ formatVnd(m.revenue) }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(m.cost) }}</td>
                                <td class="py-2.5 px-3 text-right text-amber-700">{{ formatVnd(m.affiliate) }}</td>
                                <td class="py-2.5 px-3 text-right font-black" :class="m.profit > 0 ? 'text-emerald-700' : m.profit < 0 ? 'text-rose-600' : ''">
                                    {{ formatVnd(m.profit) }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-[11px]">{{ m.margin_percent }}%</td>
                                <td class="py-2.5 px-3 text-right font-sans" @click.stop>
                                    <Link
                                        :href="`/admin/revenue?year=${year}&month=${m.month}`"
                                        class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#1D6AE5] hover:underline"
                                    >
                                        <span>Xem đơn</span>
                                        <ArrowUpRight class="w-3 h-3" />
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-100/90 border-t border-slate-200 font-mono-num font-black text-[#0B1437]">
                                <td class="py-2.5 px-3 font-sans">TỔNG NĂM {{ year }}</td>
                                <td class="py-2.5 px-3 text-right">{{ yearTotalRow.orders_count }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(yearTotalRow.gross_revenue) }}</td>
                                <td class="py-2.5 px-3 text-right text-rose-700">
                                    {{ yearTotalRow.refund_revenue > 0 ? `-${formatVnd(yearTotalRow.refund_revenue)}` : '0đ' }}
                                </td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(yearTotalRow.revenue) }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(yearTotalRow.cost) }}</td>
                                <td class="py-2.5 px-3 text-right text-amber-800">{{ formatVnd(yearTotalRow.affiliate) }}</td>
                                <td class="py-2.5 px-3 text-right" :class="yearTotalRow.profit >= 0 ? 'text-emerald-800' : 'text-rose-700'">
                                    {{ formatVnd(yearTotalRow.profit) }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-[11px]">
                                    {{ yearTotalRow.revenue > 0 ? ((yearTotalRow.profit / yearTotalRow.revenue) * 100).toFixed(1) : '0.0' }}%
                                </td>
                                <td class="py-2.5 px-3 text-right font-sans">
                                    <Link
                                        :href="`/admin/revenue?year=${year}&month=all&status=all`"
                                        class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#1D6AE5] hover:underline"
                                    >
                                        <span>Cả năm</span>
                                        <ArrowUpRight class="w-3 h-3" />
                                    </Link>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Bảng tổng hợp theo từng Năm -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="py-2.5 px-3">Năm</th>
                                <th class="py-2.5 px-3 text-right">Số đơn</th>
                                <th class="py-2.5 px-3 text-right">DT Gộp</th>
                                <th class="py-2.5 px-3 text-right">Hoàn khách</th>
                                <th class="py-2.5 px-3 text-right">DT Ròng</th>
                                <th class="py-2.5 px-3 text-right">Vốn ròng</th>
                                <th class="py-2.5 px-3 text-right">Affiliate</th>
                                <th class="py-2.5 px-3 text-right">Lãi ròng</th>
                                <th class="py-2.5 px-3 text-right">Biên</th>
                                <th class="py-2.5 px-3 text-right">Đơn hàng</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono-num">
                            <tr
                                v-for="yRow in yearlySummary"
                                :key="`yr-${yRow.year}`"
                                @click="selectYear(yRow.year); breakdownTab = 'monthly'"
                                class="cursor-pointer transition"
                                :class="yRow.year === year ? 'bg-blue-50/80 font-bold' : 'hover:bg-slate-50/80'"
                            >
                                <td class="py-2.5 px-3 font-sans font-extrabold" :class="yRow.year === year ? 'text-[#1D6AE5]' : 'text-[#0B1437]'">
                                    Năm {{ yRow.year }}
                                </td>
                                <td class="py-2.5 px-3 text-right">{{ yRow.orders_count }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(yRow.gross_revenue) }}</td>
                                <td class="py-2.5 px-3 text-right" :class="yRow.refund_revenue > 0 ? 'text-rose-600 font-bold' : ''">
                                    {{ yRow.refund_revenue > 0 ? `-${formatVnd(yRow.refund_revenue)}` : '0đ' }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-extrabold text-[#0B1437]">{{ formatVnd(yRow.net_revenue) }}</td>
                                <td class="py-2.5 px-3 text-right">{{ formatVnd(yRow.net_cost) }}</td>
                                <td class="py-2.5 px-3 text-right text-amber-700">{{ formatVnd(yRow.affiliate) }}</td>
                                <td class="py-2.5 px-3 text-right font-black" :class="yRow.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-600'">
                                    {{ formatVnd(yRow.net_profit) }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-[11px]">{{ yRow.margin_percent }}%</td>
                                <td class="py-2.5 px-3 text-right font-sans" @click.stop>
                                    <Link
                                        :href="`/admin/revenue?year=${yRow.year}&month=all&status=all`"
                                        class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#1D6AE5] hover:underline"
                                    >
                                        <span>Xem đơn</span>
                                        <ArrowUpRight class="w-3 h-3" />
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
