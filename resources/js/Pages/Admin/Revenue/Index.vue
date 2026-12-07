<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { formatVnd } from '@/Composables/useFormat';
import { askConfirm } from '@/Composables/useConfirmAction';
import { Search, Trash2, Ticket, EyeOff, RotateCcw, BarChart3, UserCheck } from 'lucide-vue-next';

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
    transactions: { data: Array<any>; links: Array<any> };
    filters: { search: string; status: string };
}>();

const search = ref(props.filters.search || '');
const selectedYear = ref<number>(props.year);
const selectedMonth = ref<string>(props.month ? String(props.month) : 'all');

function navigate(overrides: { year?: number; month?: number | null; status?: string; search?: string } = {}) {
    const nextYear = overrides.year ?? selectedYear.value;
    const nextMonth = overrides.month !== undefined
        ? overrides.month
        : (selectedMonth.value !== 'all' && selectedMonth.value !== '' ? Number(selectedMonth.value) : null);
    const nextStatus = overrides.status ?? props.filters.status;
    const nextSearch = overrides.search !== undefined ? overrides.search : search.value;

    router.get(
        '/admin/revenue',
        {
            year: nextYear,
            month: nextMonth === null ? 'all' : nextMonth,
            status: nextStatus || 'active',
            search: nextSearch || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function onPeriodChange() {
    navigate({
        year: Number(selectedYear.value),
        month: selectedMonth.value !== 'all' && selectedMonth.value !== '' ? Number(selectedMonth.value) : null,
    });
}

function selectStatus(s: string) {
    navigate({ status: s });
}

function submitSearch() {
    navigate({ search: search.value });
}

function filterByCoupon(code: string) {
    search.value = code;
    submitSearch();
}

function toggleExcludeTransaction(t: any) {
    const nextAction = t.is_excluded
        ? `Tính lại giao dịch ${t.code} vào báo cáo Doanh thu?`
        : `Đánh dấu giao dịch ${t.code} (${formatVnd(Math.abs(t.amount))}) là đơn test / loại khỏi báo cáo Doanh thu? Lịch sử vẫn được giữ nguyên và có thể bật lại bất kỳ lúc nào.`;

    askConfirm({
        title: t.is_excluded ? 'Tính lại vào doanh thu' : 'Loại khỏi doanh thu (Đơn test)',
        message: nextAction,
        confirmText: t.is_excluded ? 'Tính lại' : 'Loại khỏi doanh thu',
        onConfirm: () => {
            router.post(`/admin/revenue/${t.id}/toggle-exclude`, {}, { preserveScroll: true });
        },
    });
}

function confirmDeleteTransaction(t: any) {
    askConfirm({
        title: 'Xóa vĩnh viễn bản ghi giao dịch',
        message: `Bạn có chắc muốn xóa vĩnh viễn bản ghi ${t.code} (${t.user_email})? Nếu chỉ muốn bỏ đơn test khỏi doanh thu, hãy dùng nút "Loại DT" để giữ lịch sử đối soát.`,
        confirmText: 'Xóa vĩnh viễn',
        variant: 'danger',
        onConfirm: () => {
            router.delete(`/admin/revenue/${t.id}`, { preserveScroll: true });
        },
    });
}
</script>

<template>
    <AdminLayout title="Doanh thu & Đơn hàng">
        <Head title="Doanh thu & Đơn hàng" />

        <div class="space-y-5">
            <!-- Thanh chọn kỳ gọn + Link sang trang Báo cáo Dashboard -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <select
                        v-model.number="selectedYear"
                        @change="onPeriodChange"
                        class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-mono-num font-bold text-[#0B1437] focus:outline-none focus:border-[#1D6AE5] cursor-pointer shadow-2xs"
                    >
                        <option v-for="y in availableYears" :key="y" :value="y">Năm {{ y }}</option>
                    </select>
                    <select
                        v-model="selectedMonth"
                        @change="onPeriodChange"
                        class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold text-[#0B1437] focus:outline-none focus:border-[#1D6AE5] cursor-pointer shadow-2xs"
                    >
                        <option value="all">Cả năm {{ selectedYear }}</option>
                        <option v-for="m in 12" :key="m" :value="String(m)">Tháng {{ m }}/{{ selectedYear }}</option>
                    </select>
                    <span class="text-slate-500 font-medium hidden sm:inline">
                        · {{ periodMetrics.orders_count }} đơn hợp lệ
                    </span>
                </div>

                <Link
                    :href="month ? `/admin/reports?year=${year}&month=${month}` : `/admin/reports?year=${year}`"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-[#1D6AE5]/40 text-xs font-bold text-[#0B1437] hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <BarChart3 class="w-3.5 h-3.5 text-[#1D6AE5]" />
                    <span>Báo cáo Biểu đồ &amp; Thống kê chi tiết →</span>
                </Link>
            </div>

            <!-- 4 Thẻ số tiền gọn gàng -->
            <div class="surface-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 lg:divide-x divide-slate-200 text-xs rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="p-5">
                    <div class="text-xs text-slate-600 font-bold uppercase tracking-wider">Doanh thu ròng ({{ periodMetrics.label }})</div>
                    <div class="text-2xl font-black font-mono-num text-[#0B1437] mt-2">{{ formatVnd(periodMetrics.net_revenue) }}</div>
                    <div v-if="periodMetrics.refund_revenue > 0" class="text-[11px] font-mono-num font-semibold text-amber-700 mt-1">
                        Gộp {{ formatVnd(periodMetrics.gross_revenue) }} − Hoàn {{ formatVnd(periodMetrics.refund_revenue) }}
                    </div>
                    <div class="text-[11px] font-mono-num font-semibold text-slate-500 mt-1">
                        Lũy kế: {{ formatVnd(allTimeMetrics.net_revenue) }}
                    </div>
                </div>
                <div class="p-5">
                    <div class="text-xs text-slate-600 font-bold uppercase tracking-wider">Giá vốn ròng ({{ periodMetrics.label }})</div>
                    <div class="text-2xl font-black font-mono-num text-slate-800 mt-2">{{ formatVnd(periodMetrics.net_cost) }}</div>
                    <div v-if="periodMetrics.refund_cost > 0" class="text-[11px] font-mono-num font-semibold text-emerald-700 mt-1">
                        Đối tác hoàn vốn: -{{ formatVnd(periodMetrics.refund_cost) }}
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
                            {{ periodMetrics.margin_percent }}%
                        </span>
                    </div>
                    <div
                        class="text-2xl font-black font-mono-num mt-2"
                        :class="periodMetrics.net_profit >= 0 ? 'text-emerald-800' : 'text-rose-700'"
                    >
                        {{ formatVnd(periodMetrics.net_profit) }}
                    </div>
                    <div class="text-[11px] text-emerald-800 font-bold font-mono-num mt-1">
                        Lãi lũy kế: {{ formatVnd(allTimeMetrics.net_profit) }} ({{ allTimeMetrics.margin_percent }}%)
                    </div>
                </div>
            </div>

            <!-- Bảng đối soát đơn khách mua -->
            <div class="surface-card overflow-hidden rounded-2xl border border-slate-200/90 shadow-xs">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mr-1">
                            Giao dịch đơn hàng · {{ periodMetrics.label }}
                        </h3>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="st in [
                                    { key: 'active', label: 'Đơn hợp lệ' },
                                    { key: 'all', label: 'Tất cả' },
                                    { key: 'cancel_refund', label: 'Hoàn hủy VPS' },
                                    { key: 'excluded', label: 'Đơn test / Lỗi' },
                                ]"
                                :key="st.key"
                                type="button"
                                @click="selectStatus(st.key)"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border cursor-pointer transition"
                                :class="filters.status === st.key ? 'bg-[#0B1437] text-white border-[#0B1437]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
                            >
                                {{ st.label }}
                            </button>
                        </div>
                    </div>

                    <form @submit.prevent="submitSearch" class="relative w-full lg:w-72">
                        <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Tìm tên/email khách, mã đơn, IP, coupon..."
                            class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-300 text-xs font-medium focus:outline-none focus:border-[#1D6AE5] shadow-2xs transition"
                        />
                    </form>
                </div>

                <!-- Mobile Card List -->
                <div class="lg:hidden divide-y divide-slate-200/80">
                    <div v-if="transactions.data.length === 0" class="py-10 px-4 text-center text-xs text-slate-500 font-medium">
                        Không có giao dịch nào trong kỳ {{ periodMetrics.label }} khớp bộ lọc.
                    </div>
                    <div
                        v-for="t in transactions.data"
                        :key="`m-${t.id}`"
                        class="p-4 space-y-2.5 text-xs"
                        :class="t.is_excluded ? 'bg-slate-50/90 opacity-75' : t.is_cancel_refund ? 'bg-rose-50/35' : 'bg-white'"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-mono font-bold text-[#0B1437] truncate">{{ t.code }}</div>
                                <div class="font-mono-num text-[11px] text-slate-500 mt-0.5">{{ t.created_at }}</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    v-if="t.can_toggle_exclude"
                                    type="button"
                                    @click="toggleExcludeTransaction(t)"
                                    class="px-2 py-1 rounded-lg border text-[11px] font-bold cursor-pointer transition inline-flex items-center gap-1"
                                    :class="t.is_excluded ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600 hover:border-amber-300 hover:text-amber-700'"
                                >
                                    <RotateCcw v-if="t.is_excluded" class="w-3 h-3" />
                                    <EyeOff v-else class="w-3 h-3" />
                                    <span>{{ t.is_excluded ? 'Tính lại' : 'Đơn test' }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="confirmDeleteTransaction(t)"
                                    class="p-1.5 rounded-lg border border-slate-200 text-slate-400 hover:text-rose-600 hover:border-rose-200 cursor-pointer transition"
                                    title="Xóa bản ghi"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <div class="font-bold text-[#0B1437] leading-relaxed break-words" :class="t.is_excluded ? 'line-through text-slate-500' : ''">{{ t.description }}</div>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                <span v-if="t.is_cancel_refund" class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10.5px] font-bold">
                                    {{ t.refund_channel === 'bank' ? 'Hoàn hủy · Bank ngoài' : 'Hoàn hủy · Cộng ví' }}
                                </span>
                                <span v-if="t.is_excluded" class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10.5px] font-bold">
                                    Đơn test — Đã loại khỏi DT
                                </span>
                                <span v-if="t.status === 'refunded'" class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10.5px] font-bold">
                                    Đơn lỗi — Đã hoàn tiền
                                </span>
                                <button
                                    v-if="t.coupon_code"
                                    type="button"
                                    @click="filterByCoupon(t.coupon_code)"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-mono font-bold text-emerald-800 cursor-pointer transition"
                                >
                                    <Ticket class="w-3 h-3 text-emerald-600 shrink-0" />
                                    <span>{{ t.coupon_code }}</span>
                                    <span v-if="t.discount_amount > 0">(-{{ formatVnd(t.discount_amount) }})</span>
                                </button>
                            </div>
                        </div>

                        <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 p-2.5 space-y-2 text-[11px]">
                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <span class="text-slate-500 font-semibold shrink-0">Khách</span>
                                <div class="text-right min-w-0">
                                    <Link v-if="t.user_id" :href="`/admin/users/${t.user_id}`" class="font-bold text-[#0B1437] hover:text-[#1D6AE5] block truncate">
                                        {{ t.user_name ? `${t.user_name} (${t.user_email})` : t.user_email }}
                                    </Link>
                                    <span v-else class="font-mono text-slate-400 italic truncate">{{ t.user_email }}</span>
                                    <div v-if="t.purchased_by" class="text-[10px] text-indigo-700 font-semibold mt-0.5 truncate">
                                        Mua hộ bởi: {{ t.purchased_by.name || t.purchased_by.email }}
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/70 font-mono-num">
                                <div>
                                    <div class="text-[10px] font-sans font-bold uppercase text-slate-400">Thu khách</div>
                                    <div class="font-extrabold mt-0.5" :class="t.amount < 0 ? 'text-rose-600' : 'text-[#0B1437]'">{{ formatVnd(t.amount) }}</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-[10px] font-sans font-bold uppercase text-slate-400">Vốn gốc</div>
                                    <div class="font-bold mt-0.5" :class="t.provider_cost < 0 ? 'text-emerald-700' : 'text-slate-700'">{{ formatVnd(t.provider_cost) }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[10px] font-sans font-bold uppercase text-slate-400">Lãi đơn</div>
                                    <div class="font-black mt-0.5" :class="t.profit > 0 ? 'text-emerald-700' : t.profit < 0 ? 'text-rose-600' : 'text-slate-400'">
                                        {{ formatVnd(t.profit) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/90 text-xs font-bold uppercase tracking-wider text-slate-600">
                                <th class="py-3 px-4">Mã GD</th>
                                <th class="py-3 px-4">Khách hàng</th>
                                <th class="py-3 px-4">Nội dung</th>
                                <th class="py-3 px-4 text-right">Thu khách</th>
                                <th class="py-3 px-4 text-right">Vốn gốc</th>
                                <th class="py-3 px-4 text-right">Lãi đơn</th>
                                <th class="py-3 px-4">Thời gian</th>
                                <th class="py-3 px-4 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-if="transactions.data.length === 0">
                                <td colspan="8" class="py-10 px-4 text-center text-xs text-slate-500 font-medium">
                                    Không có giao dịch nào trong kỳ {{ periodMetrics.label }} khớp bộ lọc.
                                </td>
                            </tr>
                            <tr
                                v-for="t in transactions.data"
                                :key="t.id"
                                class="transition"
                                :class="t.is_excluded ? 'bg-slate-50/90 opacity-75 hover:opacity-100' : t.is_cancel_refund ? 'bg-rose-50/35 hover:bg-rose-50/60' : 'hover:bg-slate-50/70'"
                            >
                                <td class="py-3 px-4 font-mono font-bold text-[#0B1437] whitespace-nowrap">{{ t.code }}</td>
                                <td class="py-3 px-4">
                                    <Link
                                        v-if="t.user_id"
                                        :href="`/admin/users/${t.user_id}`"
                                        class="group block"
                                    >
                                        <div v-if="t.user_name" class="font-bold text-[#0B1437] group-hover:text-[#1D6AE5] transition-colors">{{ t.user_name }}</div>
                                        <div class="font-mono text-[11px] font-medium text-slate-600 group-hover:text-[#1D6AE5] transition-colors">{{ t.user_email }}</div>
                                    </Link>
                                    <span v-else class="font-mono font-medium text-slate-400 italic">{{ t.user_email }}</span>
                                    <div v-if="t.purchased_by" class="mt-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 text-[10.5px] font-semibold text-indigo-800">
                                        <UserCheck class="w-3 h-3 shrink-0" />
                                        <span>Mua hộ: {{ t.purchased_by.name || t.purchased_by.email }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-[#0B1437]" :class="t.is_excluded ? 'line-through text-slate-500' : ''">{{ t.description }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span v-if="t.is_cancel_refund" class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10.5px] font-bold">
                                            {{ t.refund_channel === 'bank' ? 'Hoàn hủy · Bank ngoài' : 'Hoàn hủy · Cộng ví' }}
                                        </span>
                                        <span v-if="t.is_excluded" class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10.5px] font-bold">
                                            Đơn test — Đã loại khỏi DT
                                        </span>
                                        <span v-if="t.status === 'refunded'" class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10.5px] font-bold">
                                            Đơn lỗi — Đã hoàn tiền
                                        </span>
                                        <button
                                            v-if="t.coupon_code"
                                            type="button"
                                            @click="filterByCoupon(t.coupon_code)"
                                            title="Lọc các đơn dùng mã giảm giá này"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-mono font-bold text-emerald-800 cursor-pointer transition"
                                        >
                                            <Ticket class="w-3 h-3 text-emerald-600 shrink-0" />
                                            <span>Mã giảm giá: {{ t.coupon_code }}</span>
                                            <span v-if="t.discount_amount > 0">(-{{ formatVnd(t.discount_amount) }})</span>
                                        </button>
                                        <span v-else-if="t.discount_amount > 0" class="text-[11px] font-mono font-semibold text-indigo-700">
                                            Ưu đãi / Chiết khấu (-{{ formatVnd(t.discount_amount) }})
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono-num font-extrabold whitespace-nowrap" :class="t.is_excluded ? 'text-slate-400 line-through' : t.amount < 0 ? 'text-rose-600' : 'text-[#0B1437]'">
                                    {{ formatVnd(t.amount) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono-num font-bold whitespace-nowrap" :class="t.is_excluded ? 'text-slate-400 line-through' : t.provider_cost < 0 ? 'text-emerald-700' : 'text-slate-700'">
                                    {{ formatVnd(t.provider_cost) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono-num font-black whitespace-nowrap" :class="t.profit > 0 ? 'text-emerald-700' : t.profit < 0 ? 'text-rose-600' : 'text-slate-400'">
                                    {{ formatVnd(t.profit) }}
                                </td>
                                <td class="py-3 px-4 font-mono-num text-slate-600 font-medium whitespace-nowrap">{{ t.created_at }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            v-if="t.can_toggle_exclude"
                                            type="button"
                                            @click="toggleExcludeTransaction(t)"
                                            class="px-2 py-1 rounded-lg border text-[11px] font-bold cursor-pointer transition inline-flex items-center gap-1"
                                            :class="t.is_excluded ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-slate-200 text-slate-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-800'"
                                            :title="t.is_excluded ? 'Tính lại đơn này vào doanh thu' : 'Đánh dấu đơn test / loại khỏi doanh thu'"
                                        >
                                            <RotateCcw v-if="t.is_excluded" class="w-3 h-3" />
                                            <EyeOff v-else class="w-3 h-3" />
                                            <span>{{ t.is_excluded ? 'Tính lại' : 'Loại DT' }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="confirmDeleteTransaction(t)"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer transition"
                                            title="Xóa vĩnh viễn bản ghi"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="px-5 pb-4">
                    <PaginationBar :links="transactions.links" />
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
