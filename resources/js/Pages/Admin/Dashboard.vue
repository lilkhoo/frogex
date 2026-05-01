<script setup>
import { computed } from 'vue';
import { Link, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import {
    UserGroupIcon, BriefcaseIcon, ClockIcon, ClipboardDocumentCheckIcon,
    ChartBarIcon, ArrowRightIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    kpi: Object,
    team: Array,
    chart: Array,
    projects: Array,
    tasks: Array,
});

const chartPoints = computed(() => {
    if (!props.chart?.length) return { present: '', late: '', absent: '' };
    const max = Math.max(1, ...props.chart.flatMap(d => [d.present, d.late, d.absent])) * 1.2;
    const w = 100, h = 100;
    const step = w / (props.chart.length - 1 || 1);
    const series = (key) => props.chart
        .map((d, i) => `${(i * step).toFixed(2)},${(h - (d[key] / max) * h).toFixed(2)}`)
        .join(' ');
    return {
        present: series('present'),
        late:    series('late'),
        absent:  series('absent'),
    };
});

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }) : '';
const fmtMin = (m) => m ? Math.floor(m / 60) + ' jam' : '-';
</script>

<template>
    <Head title="Admin Dashboard" />
    <AppLayout title="Admin Dashboard">
        <p class="text-sm text-slate-500 mb-5">Pandangan menyeluruh seluruh proyek aktif.</p>

        <!-- KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard label="Total Karyawan" :value="kpi.total_users" :icon="UserGroupIcon" accent="brand" />
            <StatCard label="Total Proyek Aktif" :value="kpi.total_projects" :icon="BriefcaseIcon" accent="info" />
            <StatCard label="Hadir Hari Ini" :value="kpi.total_attendance_today" :icon="ClipboardDocumentCheckIcon" accent="success" />
            <StatCard label="Jam Kerja Minggu Ini" :value="kpi.total_work_hours_week" suffix="jam" :icon="ClockIcon" accent="warning" />
        </div>

        <!-- Activity monitoring & chart -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-5">
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800">Activity Monitoring</h3>
                    <span class="text-xs text-slate-500">{{ team?.length }} aktivitas terbaru</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="text-left px-5 py-2.5 font-medium">Karyawan</th>
                                <th class="text-left px-3 py-2.5 font-medium">Proyek</th>
                                <th class="text-left px-3 py-2.5 font-medium">Check In</th>
                                <th class="text-left px-3 py-2.5 font-medium">Check Out</th>
                                <th class="text-left px-3 py-2.5 font-medium">Total Jam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!team?.length">
                                <td colspan="5"><EmptyState title="Belum ada presensi hari ini" /></td>
                            </tr>
                            <tr v-for="m in team" :key="m.id" class="hover:bg-brand-50/30">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <Avatar :name="m.name" :src="m.avatar_url" size="sm" />
                                        <span class="font-medium text-slate-800 truncate">{{ m.name }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ m.project }}</td>
                                <td class="px-3 py-3 font-mono text-slate-700">{{ m.check_in ?? '--:--' }}</td>
                                <td class="px-3 py-3 font-mono text-slate-700">{{ m.check_out ?? '--:--' }}</td>
                                <td class="px-3 py-3">{{ fmtMin(m.work_min) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2"><ChartBarIcon class="size-4 text-brand-700" /> Kehadiran Karyawan</h3>
                    <span class="text-xs text-slate-500">7 hari</span>
                </div>
                <div class="p-5">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="w-full h-44">
                        <polyline :points="chartPoints.present" fill="none" stroke="#10b981" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline :points="chartPoints.late" fill="none" stroke="#f59e0b" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline :points="chartPoints.absent" fill="none" stroke="#f43f5e" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="flex flex-wrap gap-3 mt-3 text-xs">
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> Hadir</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Terlambat</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-rose-500"></span> Absen</span>
                    </div>
                    <div class="mt-3 grid grid-cols-7 text-[10px] text-slate-400 text-center">
                        <span v-for="d in chart" :key="d.date">{{ d.label }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Projects list + Tasks -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800">Proyek Aktif</h3>
                    <Link :href="route('admin.projects.index')" class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                        Kelola <ArrowRightIcon class="size-3" />
                    </Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <EmptyState v-if="!projects?.length" title="Belum ada proyek" />
                    <Link v-for="p in projects" :key="p.id" :href="route('project.switch', p.id)"
                        class="px-5 py-3 flex items-center gap-3 hover:bg-brand-50/30 transition">
                        <div class="size-10 bg-brand-50 text-brand-700 rounded-xl grid place-items-center"><BriefcaseIcon class="size-5" /></div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-800 truncate">{{ p.name }}</p>
                            <p class="text-xs text-slate-500">{{ p.users_count }} anggota · {{ p.activities_count }} aktivitas</p>
                        </div>
                    </Link>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800">Tugas Terbaru Lintas Proyek</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    <EmptyState v-if="!tasks?.length" title="Belum ada tugas" />
                    <div v-for="t in tasks" :key="t.id" class="px-5 py-3 flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-800 text-sm truncate">{{ t.title }}</p>
                            <p class="text-xs text-slate-500">{{ t.project?.name }} • {{ t.assignee?.name ?? '—' }} • {{ fmtIDDate(t.target_date) }}</p>
                        </div>
                        <StatusBadge :status="t.status" type="activity" />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
