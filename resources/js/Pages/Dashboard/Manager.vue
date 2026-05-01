<script setup>
import { computed } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import {
    UserGroupIcon, CheckCircleIcon, ClockIcon, ClipboardDocumentCheckIcon,
    ChartBarIcon, BellAlertIcon, MapPinIcon, ArrowRightIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    period: String,
    role: String,
    kpi: Object,
    team: Array,
    chart: Array,
    tasks: Array,
    pendingApprovals: Number,
});

const page = usePage();
const project = computed(() => page.props.projectContext?.current);

const periods = [
    { val: 'day', label: 'Hari' },
    { val: 'week', label: 'Minggu' },
    { val: 'month', label: 'Bulan' },
];

function setPeriod(p) {
    router.get(route('project.dashboard', project.value.id), { period: p }, { preserveScroll: true });
}

/* Build polyline points for chart (responsive) */
const chartPoints = computed(() => {
    if (!props.chart?.length) return { present: '', late: '', absent: '', max: 1 };
    const max = Math.max(1, ...props.chart.flatMap(d => [d.present, d.late, d.absent])) * 1.2;
    const w = 100, h = 100;
    const step = w / (props.chart.length - 1 || 1);
    const series = (key) => props.chart
        .map((d, i) => `${(i * step).toFixed(2)},${(h - (d[key] / max) * h).toFixed(2)}`)
        .join(' ');
    return {
        present: series('present'),
        late: series('late'),
        absent: series('absent'),
        max,
    };
});

function fmtIDDate(s) {
    if (!s) return '';
    return new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}
function fmtMin(min) {
    if (!min) return '-';
    return Math.floor(min / 60) + ' jam';
}
</script>

<template>
    <Head :title="project?.name ?? 'Dashboard'" />
    <AppLayout :title="project?.name ?? 'Dashboard Proyek'">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <p class="text-sm text-slate-500">Pantauan tim & aktivitas proyek ini.</p>
            </div>
            <div class="flex items-center gap-2">
                <Link v-if="pendingApprovals > 0" :href="route('requests.index', project.id) + '?status=pending'" class="btn-secondary text-sm">
                    <BellAlertIcon class="size-4 text-amber-600" /> {{ pendingApprovals }} Pengajuan menunggu
                </Link>
                <div class="inline-flex bg-white border border-slate-200 rounded-xl p-1 shadow-card">
                    <button v-for="p in periods" :key="p.val"
                        @click="setPeriod(p.val)"
                        :class="['px-3.5 py-1.5 text-sm rounded-lg font-medium transition',
                            period === p.val ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-slate-50']">
                        {{ p.label }}
                    </button>
                </div>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard label="Total Karyawan" :value="kpi.total_members" :icon="UserGroupIcon" accent="brand" />
            <StatCard label="Total Kehadiran" :value="kpi.total_attendance" :icon="CheckCircleIcon" accent="success" />
            <StatCard label="Total Jam Kerja" :value="kpi.total_work_hours" suffix="jam" :icon="ClockIcon" accent="info" />
            <StatCard label="Tugas Selesai" :value="`${kpi.tasks_completed}/${kpi.tasks_total}`" :sublabel="`${kpi.percent}% selesai`" :icon="ClipboardDocumentCheckIcon" accent="warning" />
        </div>

        <!-- Activity monitoring + chart -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-5">
            <!-- Daftar tim hari ini -->
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800">Activity Monitoring</h3>
                    <span class="text-xs text-slate-500">{{ team?.length }} anggota tim</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="text-left px-5 py-2.5 font-medium">Nama</th>
                                <th class="text-left px-3 py-2.5 font-medium">Check In</th>
                                <th class="text-left px-3 py-2.5 font-medium">Check Out</th>
                                <th class="text-left px-3 py-2.5 font-medium">Total Jam</th>
                                <th class="text-left px-3 py-2.5 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!team?.length">
                                <td colspan="5" class="text-center py-8">
                                    <EmptyState title="Belum ada tim" description="Tambahkan anggota proyek dari menu Anggota Proyek." />
                                </td>
                            </tr>
                            <tr v-for="m in team" :key="m.id" class="hover:bg-brand-50/30">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <Avatar :name="m.name" :src="m.avatar_url" size="sm" />
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-800 truncate">{{ m.name }}</p>
                                            <StatusBadge :status="m.role" type="role" />
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-mono text-slate-700">{{ m.check_in ?? '--:--' }}</td>
                                <td class="px-3 py-3 font-mono text-slate-700">{{ m.check_out ?? '--:--' }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ fmtMin(m.work_min) }}</td>
                                <td class="px-3 py-3"><StatusBadge :status="m.status" type="attendance" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Chart kehadiran -->
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2"><ChartBarIcon class="size-4 text-brand-700" /> Kehadiran Karyawan</h3>
                    <span class="text-xs text-slate-500">7 hari</span>
                </div>
                <div class="p-5">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="w-full h-40">
                        <polyline :points="chartPoints.present" fill="none" stroke="#10b981" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline :points="chartPoints.late" fill="none" stroke="#f59e0b" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline :points="chartPoints.absent" fill="none" stroke="#f43f5e" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="flex flex-wrap items-center justify-between mt-3 text-xs">
                        <div class="flex items-center gap-3">
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> Hadir</span>
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Terlambat</span>
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-rose-500"></span> Absen</span>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-7 text-[10px] text-slate-400 text-center">
                        <span v-for="d in chart" :key="d.date">{{ d.label }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tasks -->
        <div class="card mt-5">
            <div class="card-header">
                <h3 class="font-semibold text-slate-800">Daftar Tugas Terbaru</h3>
                <Link :href="route('activities.index', project.id)" class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                    Lihat semua <ArrowRightIcon class="size-3" />
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="text-left px-5 py-2.5 font-medium">Tugas</th>
                            <th class="text-left px-3 py-2.5 font-medium">Penanggung Jawab</th>
                            <th class="text-left px-3 py-2.5 font-medium">Progres</th>
                            <th class="text-left px-3 py-2.5 font-medium">Tenggat</th>
                            <th class="text-left px-3 py-2.5 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="!tasks?.length">
                            <td colspan="5"><EmptyState title="Belum ada tugas" description="Buat aktivitas dari menu Aktivitas." /></td>
                        </tr>
                        <tr v-for="t in tasks" :key="t.id" class="hover:bg-brand-50/30">
                            <td class="px-5 py-3">
                                <Link :href="route('activities.show', [project.id, t.id])" class="font-medium text-slate-800 hover:text-brand-700">{{ t.title }}</Link>
                            </td>
                            <td class="px-3 py-3">{{ t.assignee?.name ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-brand-600 rounded-full" :style="`width:${t.progress}%`"></div>
                                    </div>
                                    <span class="text-xs text-slate-600">{{ t.progress }}%</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-slate-700">{{ fmtIDDate(t.target_date) }}</td>
                            <td class="px-3 py-3"><StatusBadge :status="t.status" type="activity" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
