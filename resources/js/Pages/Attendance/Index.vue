<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { CalendarDaysIcon, MapPinIcon, ExclamationTriangleIcon, ArrowDownTrayIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    attendances: Object,
    filters: Object,
    role: String,
});

const page = usePage();
const project = page.props.projectContext.current;
const filters = reactive({ month: props.filters.month });

watch(filters, (v) => {
    router.get(route('attendance.index', project.id), v, { preserveState: true, preserveScroll: true, replace: true });
}, { deep: true });

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
const fmtMin = (m) => m ? Math.floor(m/60) + 'j ' + (m%60) + 'm' : '-';

const exportUrl = computed(() => {
    const u = new URL(route('export.attendance', project.id), window.location.origin);
    u.searchParams.set('month', filters.month);
    return u.toString();
});
</script>

<template>
    <Head title="Riwayat Presensi" />
    <AppLayout title="Riwayat Presensi">
        <div class="card p-4 flex flex-wrap items-center gap-3 mb-5">
            <label class="label !mb-0 !mr-2">Periode bulan:</label>
            <input v-model="filters.month" type="month" class="input max-w-xs" />
            <a :href="exportUrl" class="btn-secondary ml-auto" title="Unduh riwayat kehadiran bulan ini ke Excel (.xls)">
                <ArrowDownTrayIcon class="size-4" />
                Export XLS
            </a>
        </div>

        <div class="card">
            <EmptyState v-if="!attendances.data.length" title="Belum ada presensi" description="Mulai dengan check-in pada periode ini." :icon="CalendarDaysIcon" />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="text-left px-5 py-2.5 font-medium">Tanggal</th>
                            <th v-if="['supervisor','admin_proyek','super_admin'].includes(role)" class="text-left px-3 py-2.5 font-medium">Karyawan</th>
                            <th class="text-left px-3 py-2.5 font-medium">Check-in</th>
                            <th class="text-left px-3 py-2.5 font-medium">Check-out</th>
                            <th class="text-left px-3 py-2.5 font-medium">Total</th>
                            <th class="text-left px-3 py-2.5 font-medium">Status</th>
                            <th class="text-left px-3 py-2.5 font-medium">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="a in attendances.data" :key="a.id" class="hover:bg-brand-50/30">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ fmtIDDate(a.date) }}</td>
                            <td v-if="['supervisor','admin_proyek','super_admin'].includes(role)" class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    <Avatar :name="a.user.name" :src="a.user.avatar_path ? `/storage/${a.user.avatar_path}` : null" size="sm" />
                                    <span class="text-slate-700 truncate">{{ a.user.name }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 font-mono text-slate-700">{{ a.check_in_at?.slice(11,16) ?? '--:--' }}</td>
                            <td class="px-3 py-3 font-mono text-slate-700">{{ a.check_out_at?.slice(11,16) ?? '--:--' }}</td>
                            <td class="px-3 py-3 text-slate-700">{{ fmtMin(a.work_minutes) }}</td>
                            <td class="px-3 py-3"><StatusBadge :status="a.status" type="attendance" /></td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-1">
                                    <span v-if="a.check_in_out_of_range" title="Check-in di luar radius" class="badge-warning">
                                        <ExclamationTriangleIcon class="size-3" /> OOR
                                    </span>
                                    <span v-if="a.check_in_distance_m" class="text-xs text-slate-500 flex items-center gap-1">
                                        <MapPinIcon class="size-3" /> {{ a.check_in_distance_m }} m
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="attendances.data.length && attendances.last_page > 1" class="px-5 py-3 border-t border-slate-100 flex items-center justify-between text-sm">
                <p class="text-slate-500">{{ attendances.from }}-{{ attendances.to }} dari {{ attendances.total }}</p>
                <div class="flex gap-1">
                    <Link v-for="link in attendances.links" :key="link.label" :href="link.url ?? ''"
                        v-html="link.label"
                        :class="['px-3 py-1.5 rounded-lg text-xs',
                            link.active ? 'bg-brand-700 text-white' : link.url ? 'bg-white border border-slate-200 hover:bg-slate-50' : 'text-slate-400 cursor-not-allowed']"
                        :preserve-scroll="true" :preserve-state="true" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
