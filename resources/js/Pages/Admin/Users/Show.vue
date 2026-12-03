<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatVnd } from '@/Composables/useFormat';
import { askConfirm } from '@/Composables/useConfirmAction';
import {
    ArrowLeft,
    Trash2,
    Server,
    Globe,
    TrendingUp,
    Wallet,
    ScrollText,
    ShieldCheck,
    ShieldAlert,
    Ticket,
    Ban,
    User as UserIcon,
    Phone,
    Mail,
    Calendar,
    KeyRound,
    Users,
} from 'lucide-vue-next';

const props = defineProps<{
    member: {
        id: number;
        name: string;
        email: string;
        email_verified: boolean;
        email_verified_at: string | null;
        phone: string | null;
        balance: number;
        total_topup: number;
        total_spent: number;
        role: number;
        role_label: string;
        discount_percent: number;
        proxy_discount_percent: number;
        ref_code: string | null;
        referrer: { id: number; name: string; email: string } | null;
        referrals_count: number;
        vps_total_count: number;
        proxy_total_count: number;
        dedicated_total_count: number;
        has_api_key: boolean;
        webhook_url: string | null;
        created_at: string | null;
    };
    vouchers: Array<{
        id: number;
        coupon_id: number;
        code: string;
        description: string;
        discount_label: string;
        is_welcome: boolean;
        is_used: boolean;
        is_expired: boolean;
        is_usable: boolean;
        claimed_at: string | null;
        expires_at: string | null;
        used_at: string | null;
    }>;
    welcomeGuard?: {
        code: string;
        percent: number;
        can_manually_use_without_row: boolean;
    };
    vpsInstances: Array<any>;
    proxies: Array<any>;
    transactions: Array<any>;
}>();

const balanceForm = useForm({
    amount: 50000,
    note: '',
});

const roleForm = useForm({
    discount_percent: props.member.discount_percent,
    proxy_discount_percent: props.member.proxy_discount_percent,
    role: props.member.role,
});

function verifyUserEmail() {
    askConfirm({
        title: 'Xác thực Email thủ công',
        message: `Xác nhận đánh dấu email ${props.member.email} là ĐÃ XÁC THỰC để khách có thể đăng nhập & sử dụng ngay?`,
        confirmText: 'Xác thực ngay',
        onConfirm: () => router.post(`/admin/users/${props.member.id}/verify-email`, {}, { preserveScroll: true }),
    });
}

function revokeUserVoucher(v: { id: number; code: string }) {
    askConfirm({
        title: `Thu hồi mã ${v.code}`,
        message: `Vô hiệu hóa và gỡ mã ${v.code} khỏi tài khoản ${props.member.email}? Khách sẽ không thể chọn trong ví hoặc tự nhập lại mã này.`,
        confirmText: 'Thu hồi voucher',
        onConfirm: () =>
            router.post(`/admin/users/${props.member.id}/vouchers/${v.id}/revoke`, {}, { preserveScroll: true }),
    });
}

function blockWelcomeVoucher() {
    const code = props.welcomeGuard?.code || 'WELCOME10';
    askConfirm({
        title: `Chặn ưu đãi thành viên mới (${code})`,
        message: `Chặn tài khoản ${props.member.email} không thể sử dụng mã ${code} cho đơn hàng đầu tiên?`,
        confirmText: `Chặn mã ${code}`,
        onConfirm: () => router.post(`/admin/users/${props.member.id}/revoke-welcome`, {}, { preserveScroll: true }),
    });
}
</script>

<template>
    <AdminLayout :title="`Hồ sơ thành viên: ${member.email}`">
        <Head :title="member.email" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link href="/admin/users" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-[#0B1437]">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>Danh sách người dùng</span>
                </Link>
                <div class="flex items-center gap-2">
                    <button
                        v-if="!member.email_verified"
                        type="button"
                        @click="verifyUserEmail"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition"
                    >
                        <ShieldCheck class="w-3.5 h-3.5" />
                        <span>Xác thực Email hộ</span>
                    </button>
                    <button
                        type="button"
                        @click="
                            askConfirm({
                                title: 'Xóa tài khoản người dùng',
                                message: `Bạn có chắc muốn xóa tài khoản ${member.email}? Thao tác này không thể hoàn tác.`,
                                confirmText: 'Xóa tài khoản',
                                onConfirm: () => router.delete(`/admin/users/${member.id}`),
                            })
                        "
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 text-xs font-semibold hover:bg-rose-50 cursor-pointer"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Xóa người dùng</span>
                    </button>
                </div>
            </div>

            <!-- Khối Hồ sơ đầy đủ của thành viên -->
            <div class="surface-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-slate-200/80">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-600">
                                ID #{{ member.id }}
                            </span>
                            <h2 class="text-base sm:text-lg font-extrabold text-[#0B1437]">{{ member.name }}</h2>
                            <span
                                class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border"
                                :class="
                                    member.role === 1
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : member.role === 2
                                          ? 'bg-blue-50 text-[#1D6AE5] border-blue-200'
                                          : 'bg-slate-100 text-slate-700 border-slate-200'
                                "
                            >
                                {{ member.role_label }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold border"
                                :class="
                                    member.email_verified
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : 'bg-rose-50 text-rose-700 border-rose-200'
                                "
                            >
                                <ShieldCheck v-if="member.email_verified" class="w-3 h-3" />
                                <ShieldAlert v-else class="w-3 h-3" />
                                <span>{{ member.email_verified ? `Đã xác thực (${member.email_verified_at})` : 'Chưa xác thực Email' }}</span>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1.5 font-mono font-medium text-[#0B1437]">
                                <Mail class="w-3.5 h-3.5 text-slate-400" />
                                {{ member.email }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-mono font-medium">
                                <Phone class="w-3.5 h-3.5 text-slate-400" />
                                {{ member.phone || 'Chưa cập nhật SĐT' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-mono-num">
                                <Calendar class="w-3.5 h-3.5 text-slate-400" />
                                Tạo lúc: {{ member.created_at || '—' }}
                            </span>
                        </div>
                    </div>

                    <div class="text-left sm:text-right shrink-0">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Số dư ví hiện tại</div>
                        <div class="font-mono-num text-xl font-extrabold text-[#1D6AE5] mt-0.5">{{ formatVnd(member.balance) }}</div>
                    </div>
                </div>

                <!-- Grid chỉ số & thông tin phụ -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Tổng tiền đã nạp</div>
                        <div class="font-mono-num text-sm font-extrabold text-emerald-700 mt-1">{{ formatVnd(member.total_topup) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Tổng đã chi tiêu</div>
                        <div class="font-mono-num text-sm font-extrabold text-[#0B1437] mt-1">{{ formatVnd(member.total_spent) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Mã Ref / Đã giới thiệu</div>
                        <div class="font-mono font-bold text-[#0B1437] mt-1">
                            {{ member.ref_code || '—' }}
                            <span class="text-slate-500 font-sans font-semibold">({{ member.referrals_count }} người)</span>
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Người giới thiệu</div>
                        <div class="mt-1 truncate">
                            <Link
                                v-if="member.referrer"
                                :href="`/admin/users/${member.referrer.id}`"
                                class="font-mono font-bold text-[#1D6AE5] hover:underline"
                            >
                                #{{ member.referrer.id }} · {{ member.referrer.email }}
                            </Link>
                            <span v-else class="text-slate-500 font-medium">Đăng ký trực tiếp</span>
                        </div>
                    </div>
                </div>

                <div
                    v-if="member.has_api_key || member.webhook_url || member.dedicated_total_count > 0"
                    class="flex flex-wrap items-center gap-3 pt-1 text-[11.5px] text-slate-600"
                >
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-semibold">
                        <KeyRound class="w-3.5 h-3.5 text-slate-500" />
                        API Key Reseller: <strong class="text-[#0B1437]">{{ member.has_api_key ? 'Đã khởi tạo' : 'Chưa tạo' }}</strong>
                    </span>
                    <span v-if="member.webhook_url" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono">
                        Webhook: {{ member.webhook_url }}
                    </span>
                    <span v-if="member.dedicated_total_count > 0" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 font-bold text-[#1D6AE5]">
                        Dedicated Server: {{ member.dedicated_total_count }}
                    </span>
                </div>
            </div>

            <!-- Thanh liên kết nhanh chéo giữa các trang quản trị của khách này -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <Link
                    :href="`/admin/instances?search=${encodeURIComponent(member.email)}`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-200 font-bold text-slate-700 hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <Server class="w-3.5 h-3.5 text-[#1D6AE5]" />
                    <span>Cloud VPS ({{ member.vps_total_count }})</span>
                </Link>
                <Link
                    :href="`/admin/proxies?search=${encodeURIComponent(member.email)}`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-200 font-bold text-slate-700 hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <Globe class="w-3.5 h-3.5 text-indigo-600" />
                    <span>Proxy IPv4 ({{ member.proxy_total_count }})</span>
                </Link>
                <Link
                    :href="`/admin/revenue?search=${encodeURIComponent(member.email)}`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-200 font-bold text-slate-700 hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <TrendingUp class="w-3.5 h-3.5 text-emerald-600" />
                    <span>Đơn hàng &amp; Doanh thu</span>
                </Link>
                <Link
                    :href="`/admin/topups?search=${encodeURIComponent(member.email)}`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-200 font-bold text-slate-700 hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <Wallet class="w-3.5 h-3.5 text-amber-600" />
                    <span>Lịch sử nạp tiền</span>
                </Link>
                <Link
                    :href="`/admin/ledger?search=${encodeURIComponent(member.email)}`"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-200 font-bold text-slate-700 hover:text-[#1D6AE5] transition shadow-2xs"
                >
                    <ScrollText class="w-3.5 h-3.5 text-slate-600" />
                    <span>Sổ cái ví (Full Ledger)</span>
                </Link>
            </div>

            <!-- Quản lý Ví Voucher của User (Thu hồi WELCOME10 / Voucher săn được) -->
            <div class="surface-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase text-slate-700">
                        <Ticket class="w-4 h-4 text-[#1D6AE5]" />
                        <span>Ví Voucher của thành viên ({{ vouchers.length }})</span>
                    </div>
                    <button
                        v-if="welcomeGuard?.can_manually_use_without_row"
                        type="button"
                        @click="blockWelcomeVoucher"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-[11.5px] font-bold cursor-pointer transition"
                    >
                        <Ban class="w-3.5 h-3.5" />
                        <span>Chặn mã thành viên mới ({{ welcomeGuard.code }} -{{ welcomeGuard.percent }}%)</span>
                    </button>
                </div>

                <div
                    v-if="welcomeGuard?.can_manually_use_without_row"
                    class="px-5 py-3 bg-amber-50/80 border-b border-amber-200/80 text-xs text-amber-900"
                >
                    Lưu ý: Tài khoản mới này chưa lưu voucher vào ví nhưng vẫn đủ điều kiện nhập tay mã
                    <strong class="font-mono">{{ welcomeGuard.code }}</strong> (-{{ welcomeGuard.percent }}%) ở bước thanh toán. Bấm nút
                    <strong>Chặn mã thành viên mới</strong> ở trên nếu bạn không muốn áp dụng mã này.
                </div>

                <div v-if="vouchers.length === 0" class="py-6 px-5 text-center text-xs text-slate-500">
                    Thành viên này chưa có voucher nào trong ví.
                </div>
                <div v-else class="divide-y divide-slate-200/80">
                    <div
                        v-for="v in vouchers"
                        :key="v.id"
                        class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs bg-white"
                    >
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-amber-300 font-mono font-bold text-[11.5px]">
                                    {{ v.code }}
                                </span>
                                <span class="font-bold text-[#0B1437]">{{ v.discount_label }}</span>
                                <span
                                    v-if="v.is_welcome"
                                    class="px-1.5 py-0.5 rounded bg-blue-50 border border-blue-200 text-[#1D6AE5] text-[10px] font-bold"
                                >
                                    Thành viên mới
                                </span>
                                <span
                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                    :class="
                                        v.is_usable
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : v.is_used
                                              ? 'bg-slate-100 text-slate-600 border-slate-200'
                                              : 'bg-amber-50 text-amber-700 border-amber-200'
                                    "
                                >
                                    {{ v.is_usable ? 'Đang khả dụng' : v.is_used ? `Đã dùng / Thu hồi (${v.used_at})` : 'Đã hết hạn' }}
                                </span>
                            </div>
                            <div class="text-slate-600 text-[11.5px]">
                                {{ v.description || 'Voucher ưu đãi' }}
                                <span v-if="v.expires_at" class="text-slate-400 font-mono-num"> · Hạn: {{ v.expires_at }}</span>
                            </div>
                        </div>

                        <button
                            v-if="v.is_usable"
                            type="button"
                            @click="revokeUserVoucher(v)"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold cursor-pointer transition shrink-0"
                        >
                            <Ban class="w-3.5 h-3.5" />
                            <span>Thu hồi / Gỡ bỏ</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Balance Adjustment via WalletService -->
                <form
                    @submit.prevent="balanceForm.post(`/admin/users/${member.id}/balance`, { preserveScroll: true, onSuccess: () => balanceForm.reset('note') })"
                    class="surface-card p-6 space-y-4 text-xs"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#0B1437]">Điều chỉnh số dư ví (Có lưu sổ cái)</h3>
                        <span class="font-mono-num text-base font-extrabold text-[#1D6AE5]">{{ formatVnd(member.balance) }}</span>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Số tiền (+ để cộng, - để trừ VNĐ)</label>
                        <input v-model.number="balanceForm.amount" type="number" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono-num font-bold" />
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Lý do hiển thị trên sao kê</label>
                        <input v-model="balanceForm.note" type="text" placeholder="VD: Hỗ trợ bù thời gian bảo trì" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>
                    <button type="submit" :disabled="balanceForm.processing" class="px-4 py-2 rounded-lg bg-[#0B1437] text-white font-semibold cursor-pointer">
                        Thực hiện điều chỉnh
                    </button>
                </form>

                <!-- Discount & Role -->
                <form
                    @submit.prevent="roleForm.post(`/admin/users/${member.id}/discount`, { preserveScroll: true })"
                    class="surface-card p-6 space-y-4 text-xs"
                >
                    <h3 class="text-sm font-bold text-[#0B1437]">Chiết khấu VIP &amp; Cấp quyền Đại lý API</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold mb-1">Chiết khấu Cloud VPS (%)</label>
                            <input v-model.number="roleForm.discount_percent" type="number" min="0" max="100" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono-num font-bold" />
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Chiết khấu Proxy (%)</label>
                            <input v-model.number="roleForm.proxy_discount_percent" type="number" min="0" max="100" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono-num font-bold" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Vai trò hệ thống</label>
                        <select v-model.number="roleForm.role" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option :value="0">Khách hàng tiêu chuẩn</option>
                            <option :value="2">Đại lý Reseller (Mở quyền API v1)</option>
                            <option :value="1">Quản trị viên (Admin)</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="roleForm.processing" class="px-4 py-2 rounded-lg bg-[#1D6AE5] text-white font-semibold cursor-pointer">
                        Lưu phân quyền &amp; Chiết khấu
                    </button>
                </form>
            </div>

            <!-- Danh sách Cloud VPS & Proxy của thành viên -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="surface-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold uppercase text-slate-700">Cloud VPS ({{ member.vps_total_count }})</span>
                        <Link
                            v-if="member.vps_total_count > 0"
                            :href="`/admin/instances?search=${encodeURIComponent(member.email)}`"
                            class="font-semibold text-[#1D6AE5] hover:underline"
                        >
                            Xem tất cả
                        </Link>
                    </div>
                    <div v-if="vpsInstances.length === 0" class="py-6 px-4 text-center text-xs text-slate-500">
                        Chưa có Cloud VPS nào.
                    </div>
                    <div v-else class="divide-y divide-slate-200/80 max-h-72 overflow-y-auto">
                        <Link
                            v-for="v in vpsInstances"
                            :key="v.id"
                            :href="`/admin/instances/${v.id}`"
                            class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 text-xs transition"
                        >
                            <div class="min-w-0">
                                <div class="font-bold text-[#0B1437] truncate">{{ v.label }} <span class="font-mono text-slate-500 font-normal">({{ v.specs }})</span></div>
                                <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ v.public_ip || 'Chưa có IP' }} · HSD: {{ v.expires_at || '—' }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 shrink-0">
                                {{ v.status }}
                            </span>
                        </Link>
                    </div>
                </div>

                <div class="surface-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold uppercase text-slate-700">Proxy IPv4 ({{ member.proxy_total_count }})</span>
                        <Link
                            v-if="member.proxy_total_count > 0"
                            :href="`/admin/proxies?search=${encodeURIComponent(member.email)}`"
                            class="font-semibold text-[#1D6AE5] hover:underline"
                        >
                            Xem tất cả
                        </Link>
                    </div>
                    <div v-if="proxies.length === 0" class="py-6 px-4 text-center text-xs text-slate-500">
                        Chưa có Proxy nào.
                    </div>
                    <div v-else class="divide-y divide-slate-200/80 max-h-72 overflow-y-auto">
                        <Link
                            v-for="p in proxies"
                            :key="p.id"
                            :href="`/admin/proxies/${p.id}`"
                            class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 text-xs transition"
                        >
                            <div class="min-w-0">
                                <div class="font-mono font-bold text-[#0B1437] truncate">{{ p.endpoint }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ p.title }} · HSD: {{ p.expires_at || '—' }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 shrink-0">
                                {{ p.status }}
                            </span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="surface-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 text-xs font-bold uppercase text-slate-700">
                    20 Giao dịch gần nhất
                </div>
                <!-- Mobile Card List -->
                <div class="sm:hidden divide-y divide-slate-200/80">
                    <div v-if="transactions.length === 0" class="py-8 px-4 text-center text-xs text-slate-500">
                        Chưa có giao dịch nào.
                    </div>
                    <div v-for="t in transactions" :key="`m-${t.id}`" class="p-4 space-y-2 bg-white text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-mono font-bold text-[#0B1437] min-w-0 truncate">
                                <Link
                                    v-if="t.code"
                                    :href="`/admin/revenue?search=${encodeURIComponent(t.code)}`"
                                    class="hover:text-[#1D6AE5] transition-colors"
                                >
                                    {{ t.code }}
                                </Link>
                                <span v-else>#{{ t.id }}</span>
                            </div>
                            <div class="font-mono-num font-extrabold text-[#0B1437] shrink-0">{{ formatVnd(t.amount) }}</div>
                        </div>
                        <div class="text-slate-700 leading-relaxed break-words">{{ t.description }}</div>
                        <div class="flex flex-wrap items-center justify-between gap-1.5 pt-1 text-[11px]">
                            <span v-if="t.coupon_code" class="font-mono font-semibold text-emerald-700">
                                Mã: {{ t.coupon_code }}<span v-if="t.discount_amount > 0"> (-{{ formatVnd(t.discount_amount) }})</span>
                            </span>
                            <span v-else />
                            <span class="font-mono-num text-slate-500">{{ t.created_at }}</span>
                        </div>
                    </div>
                </div>
                <!-- Desktop Table -->
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="t in transactions" :key="t.id">
                                <td class="py-3 px-4 font-mono font-bold text-[#0B1437]">
                                    <Link
                                        v-if="t.code"
                                        :href="`/admin/revenue?search=${encodeURIComponent(t.code)}`"
                                        class="hover:text-[#1D6AE5] transition-colors"
                                    >
                                        {{ t.code }}
                                    </Link>
                                    <span v-else>#{{ t.id }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-700">
                                    <div>{{ t.description }}</div>
                                    <div v-if="t.coupon_code" class="text-[11px] font-mono font-semibold text-emerald-700 mt-0.5">
                                        Mã giảm giá: {{ t.coupon_code }}<span v-if="t.discount_amount > 0"> (-{{ formatVnd(t.discount_amount) }})</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono-num font-bold">{{ formatVnd(t.amount) }}</td>
                                <td class="py-3 px-4 font-mono-num text-slate-500 text-right">{{ t.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
