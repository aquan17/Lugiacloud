<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { formatVnd } from '@/Composables/useFormat';
import { Search } from 'lucide-vue-next';

const props = defineProps<{
    users: { data: Array<any>; links: Array<any> };
    filters: { search: string };
}>();

const search = ref(props.filters.search || '');

function submitSearch() {
    router.get('/admin/users', { search: search.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Quản lý Người dùng & Đại lý">
        <Head title="Người dùng & Phân quyền" />

        <div class="space-y-5">
            <div class="flex items-center justify-between gap-4">
                <form @submit.prevent="submitSearch" class="relative w-full max-w-sm">
                    <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Tìm theo tên, email, số điện thoại..."
                        class="w-full pl-8 pr-3 py-2 rounded-xl bg-white border border-slate-300 text-xs font-medium focus:outline-none focus:border-[#1D6AE5] shadow-2xs transition"
                    />
                </form>
            </div>

            <div class="surface-card overflow-hidden rounded-2xl border border-slate-200/90 shadow-xs">
                <!-- Mobile Card List -->
                <div class="lg:hidden divide-y divide-slate-200/80">
                    <div v-if="users.data.length === 0" class="py-12 px-4 text-center text-xs text-slate-500 font-medium">
                        Không tìm thấy thành viên nào.
                    </div>
                    <div v-for="u in users.data" :key="`m-${u.id}`" class="p-4 space-y-3 bg-white">
                        <div class="flex items-start justify-between gap-2.5">
                            <Link :href="`/admin/users/${u.id}`" class="group min-w-0 block">
                                <div class="font-extrabold text-[13px] text-[#0B1437] group-hover:text-[#1D6AE5] truncate transition-colors">
                                    #{{ u.id }} · {{ u.name }}
                                </div>
                                <div class="text-[11px] font-mono font-medium text-slate-500 truncate mt-0.5">{{ u.email }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10.5px]">
                                    <span v-if="u.phone" class="font-mono font-semibold text-slate-600">{{ u.phone }}</span>
                                    <span
                                        class="px-1.5 py-0.5 rounded font-bold border"
                                        :class="
                                            u.email_verified
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-rose-50 text-rose-700 border-rose-200'
                                        "
                                    >
                                        {{ u.email_verified ? 'Đã xác thực' : 'Chưa xác thực' }}
                                    </span>
                                </div>
                            </Link>
                            <span
                                class="px-2 py-0.5 rounded-md text-[11px] font-bold border shrink-0"
                                :class="
                                    u.role === 1
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : u.role === 2
                                          ? 'bg-blue-50 text-[#1D6AE5] border-blue-200'
                                          : 'bg-slate-100 text-slate-700 border-slate-200'
                                "
                            >
                                {{ u.role_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 rounded-xl bg-slate-50/90 border border-slate-200/70 p-2.5 text-[11.5px]">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Số dư ví</div>
                                <div class="font-mono-num font-extrabold text-[#0B1437] mt-0.5">{{ formatVnd(u.balance) }}</div>
                            </div>
                            <div class="min-w-0 text-right">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Dịch vụ</div>
                                <div class="font-mono-num font-bold text-slate-800 mt-0.5">
                                    <Link :href="`/admin/instances?search=${encodeURIComponent(u.email)}`" class="hover:text-[#1D6AE5]">{{ u.vps_count }} VPS</Link>
                                    <span class="mx-1 text-slate-400">·</span>
                                    <Link :href="`/admin/proxies?search=${encodeURIComponent(u.email)}`" class="hover:text-[#1D6AE5]">{{ u.proxy_count }} IP</Link>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Chiết khấu riêng</div>
                                <div class="font-mono-num font-semibold text-slate-700 mt-0.5">VPS -{{ u.discount_percent }}% · Proxy -{{ u.proxy_discount_percent }}%</div>
                            </div>
                            <div class="min-w-0 text-right">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tham gia</div>
                                <div class="font-mono-num text-slate-600 mt-0.5">{{ u.created_at }}</div>
                            </div>
                        </div>

                        <Link
                            :href="`/admin/users/${u.id}`"
                            class="w-full inline-flex items-center justify-center px-3 py-2 rounded-xl border border-blue-200 bg-blue-50/80 hover:bg-blue-100 text-[#1D6AE5] text-xs font-bold transition"
                        >
                            Quản lý thành viên
                        </Link>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/90 text-xs font-bold uppercase tracking-wider text-slate-600">
                                <th class="py-3 px-4">Thành viên</th>
                                <th class="py-3 px-4">Phân quyền</th>
                                <th class="py-3 px-4 text-right">Số dư ví</th>
                                <th class="py-3 px-4">Chiết khấu riêng</th>
                                <th class="py-3 px-4">Dịch vụ</th>
                                <th class="py-3 px-4">Ngày tham gia</th>
                                <th class="py-3 px-4 text-right">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80">
                            <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4">
                                    <Link :href="`/admin/users/${u.id}`" class="group block">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-mono text-[11px] text-slate-400">#{{ u.id }}</span>
                                            <span class="font-bold text-[#0B1437] group-hover:text-[#1D6AE5] transition-colors">{{ u.name }}</span>
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                                :class="
                                                    u.email_verified
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : 'bg-rose-50 text-rose-700 border-rose-200'
                                                "
                                            >
                                                {{ u.email_verified ? 'Verified' : 'Chưa xác thực' }}
                                            </span>
                                        </div>
                                        <div class="text-xs font-mono font-medium text-slate-600 group-hover:text-[#1D6AE5] transition-colors mt-0.5">
                                            {{ u.email }}<span v-if="u.phone" class="text-slate-400"> · {{ u.phone }}</span>
                                        </div>
                                    </Link>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="px-2.5 py-0.5 rounded-md text-xs font-bold border"
                                        :class="
                                            u.role === 1
                                                ? 'bg-amber-50 text-amber-800 border-amber-200'
                                                : u.role === 2
                                                  ? 'bg-blue-50 text-[#1D6AE5] border-blue-200'
                                                  : 'bg-slate-100 text-slate-700 border-slate-200'
                                        "
                                    >
                                        {{ u.role_label }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono-num font-extrabold text-[#0B1437]">{{ formatVnd(u.balance) }}</td>
                                <td class="py-3.5 px-4 font-mono-num font-bold text-slate-700">
                                    VPS -{{ u.discount_percent }}% · Proxy -{{ u.proxy_discount_percent }}%
                                </td>
                                <td class="py-3.5 px-4 font-mono-num font-bold text-slate-800 whitespace-nowrap">
                                    <Link
                                        :href="`/admin/instances?search=${encodeURIComponent(u.email)}`"
                                        class="hover:text-[#1D6AE5] transition-colors"
                                        title="Xem danh sách VPS của khách này"
                                    >
                                        {{ u.vps_count }} VPS
                                    </Link>
                                    <span class="mx-1 text-slate-400">·</span>
                                    <Link
                                        :href="`/admin/proxies?search=${encodeURIComponent(u.email)}`"
                                        class="hover:text-[#1D6AE5] transition-colors"
                                        title="Xem danh sách Proxy của khách này"
                                    >
                                        {{ u.proxy_count }} IP
                                    </Link>
                                </td>
                                <td class="py-3.5 px-4 font-mono-num text-slate-600 font-medium">{{ u.created_at }}</td>
                                <td class="py-3.5 px-4 text-right">
                                    <Link :href="`/admin/users/${u.id}`" class="font-bold text-[#1D6AE5] hover:text-[#1557C0] transition-colors">Quản lý</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <PaginationBar :links="users.links" />
        </div>
    </AdminLayout>
</template>
