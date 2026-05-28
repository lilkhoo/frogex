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
    ChartBarSquareIcon, BellAlertIcon, ArrowRightIcon, ChevronRightIcon,
    ArrowTrendingUpIcon, ArrowTrendingDownIcon,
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

const periodLabel = computed(() => ({
    day:   'Hari ini',
    week:  'Minggu Ini',
    month: 'Bulan Ini',
}[props.period] ?? 'Minggu Ini'));

const deltaText = computed(() => {
    const d = Number(props.kpi?.attendance_rate_delta ?? 0);
    if (d === 0) return 'sama seperti periode sebelumnya';
    return `${d > 0 ? '+' : ''}${d}% dari periode sebelumnya`;
});

const deltaPositive = computed(() => Number(props.kpi?.attendance_rate_delta ?? 0) >= 0);

/* ===== Chart geometry — viewBox supaya scalable, fixed coordinate utk presisi curve ===== */
const CH_W = 480;
const CH_H = 160;
const PAD_T = 16;
const PAD_B = 28;
const PAD_L = 8;
const PAD_R = 8;

const chartMax = computed(() => {
    const arr = props.chart ?? [];
    if (!arr.length) return 1;
    return Math.max(1, ...arr.flatMap(d => [d.present, d.late, d.absent])) * 1.25;
});

const points = computed(() => {
    const arr = props.chart ?? [];
    const n = arr.length;
    if (!n) return [];
    const innerW = CH_W - PAD_L - PAD_R;
    const innerH = CH_H - PAD_T - PAD_B;
    const xAt = (i) => PAD_L + (n <= 1 ? innerW / 2 : (i * innerW) / (n - 1));
    const yAt = (v) => PAD_T + innerH - (Math.max(0, v) / chartMax.value) * innerH;
    return arr.map((d, i) => ({
        ...d,
        x: xAt(i),
        yPresent: yAt(d.present),
        yLate:    yAt(d.late),
        yAbsent:  yAt(d.absent),
    }));
});

/* Smooth path (Catmull-Rom → cubic Bezier conversion).
 * Tension 0.5 → smooth tanpa overshoot ekstrem. */
function smoothPath(pts, key) {
    if (!pts.length) return '';
    if (pts.length === 1) return `M ${pts[0].x},${pts[0][key]}`;
    const t = 0.2; // tension factor untuk kurva lembut
    let d = `M ${pts[0].x},${pts[0][key]}`;
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i - 1] ?? pts[i];
        const p1 = pts[i];
        const p2 = pts[i + 1];
        const p3 = pts[i + 2] ?? p2;
        const cp1x = p1.x + (p2.x - p0.x) * t;
        const cp1y = p1[key] + (p2[key] - p0[key]) * t;
        const cp2x = p2.x - (p3.x - p1.x) * t;
        const cp2y = p2[key] - (p3[key] - p1[key]) * t;
        d += ` C ${cp1x.toFixed(2)},${cp1y.toFixed(2)} ${cp2x.toFixed(2)},${cp2y.toFixed(2)} ${p2.x.toFixed(2)},${p2[key].toFixed(2)}`;
    }
    return d;
}

function smoothArea(pts, key) {
    if (!pts.length) return '';
    const line = smoothPath(pts, key);
    const baseline = CH_H - PAD_B;
    const last = pts[pts.length - 1];
    const first = pts[0];
    return `${line} L ${last.x.toFixed(2)},${baseline} L ${first.x.toFixed(2)},${baseline} Z`;
}

const pathPresent      = computed(() => smoothPath(points.value, 'yPresent'));
const pathLate         = computed(() => smoothPath(points.value, 'yLate'));
const pathAbsent       = computed(() => smoothPath(points.value, 'yAbsent'));
const areaPresent      = computed(() => smoothArea(points.value, 'yPresent'));
const areaLate         = computed(() => smoothArea(points.value, 'yLate'));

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
        <!-- ===== Hierarki Judul (breadcrumb + bold title + soft subtitle) ===== -->
        <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
            <div class="min-w-0">
                <!-- Breadcrumb -->
                <nav class="flex items-center gap-1 text-xs text-slate-500 mb-2">
                    <Link :href="route('dashboard')"
                          class="font-medium text-brand-700 hover:text-brand-800 transition">
                        Projects
                    </Link>
                    <ChevronRightIcon class="size-3 text-slate-400" />
                    <span class="text-slate-600 truncate max-w-[260px]">{{ project?.name ?? 'Project' }}</span>
                </nav>

                <!-- Judul utama: bold + sedikit gradient tint utk premium feel -->
                <h1 class="text-[28px] sm:text-3xl font-extrabold text-slate-900 leading-tight tracking-tight">
                    {{ project?.name ?? 'Dashboard Proyek' }}
                </h1>

                <!-- Subjudul soft -->
                <p class="text-sm text-slate-500 mt-1.5">
                    Pantauan tim & aktivitas proyek ini.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <Link v-if="pendingApprovals > 0"
                      :href="route('requests.index', project.id) + '?status=pending'"
                      class="btn-secondary text-sm">
                    <BellAlertIcon class="size-4 text-amber-600" />
                    {{ pendingApprovals }} Pengajuan menunggu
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

        <!-- ===== KPI Row (premium cards) ===== -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard label="Total Karyawan" :value="kpi.total_members"
                      :icon="UserGroupIcon" accent="brand"
                      :sublabel="`Aktif di proyek`" />
            <StatCard label="Total Kehadiran" :value="kpi.total_attendance"
                      :icon="CheckCircleIcon" accent="success"
                      :sublabel="`Dari ${kpi.total_members} karyawan`" />
            <StatCard label="Total Jam Kerja" :value="kpi.total_work_hours" suffix="jam"
                      :icon="ClockIcon" accent="info"
                      :sublabel="periodLabel"
                      :delta="kpi.attendance_rate_delta != null ? `${kpi.attendance_rate_delta >= 0 ? '+' : ''}${kpi.attendance_rate_delta}%` : ''"
                      :delta-tone="deltaPositive ? 'success' : 'danger'" />
            <StatCard label="Tugas Selesai" :value="`${kpi.tasks_completed}/${kpi.tasks_total}`"
                      :sublabel="`${kpi.percent}% selesai`"
                      :icon="ClipboardDocumentCheckIcon" accent="warning"
                      :delta="kpi.percent >= 0 ? `+${kpi.percent}%` : ''"
                      delta-tone="warning" />
        </div>

        <!-- ===== Activity monitoring + chart ===== -->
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

            <!-- ===== Chart kehadiran (premium) ===== -->
            <div class="card overflow-hidden">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <ChartBarSquareIcon class="size-4 text-brand-700" />
                        Kehadiran Karyawan
                    </h3>
                    <span class="text-xs text-slate-500">7 hari</span>
                </div>

                <div class="px-5 pt-4 pb-5">
                    <!-- Big summary di atas chart -->
                    <div class="flex items-end justify-between gap-3 mb-2">
                        <div class="leading-none">
                            <p class="text-[44px] font-extrabold text-slate-900 leading-none tabular-nums">
                                {{ kpi.attendance_rate ?? 0 }}<span class="text-2xl font-bold text-slate-400 ml-0.5">%</span>
                            </p>
                            <p class="text-xs text-slate-500 mt-1.5 leading-snug">Kehadiran {{ periodLabel }}</p>
                        </div>
                        <span :class="['inline-flex items-center gap-1 text-[11px] font-bold px-2 py-1 rounded-full whitespace-nowrap mb-1 ring-1',
                                       deltaPositive
                                         ? 'bg-emerald-50 text-emerald-700 ring-emerald-100'
                                         : 'bg-rose-50 text-rose-700 ring-rose-100']">
                            <component :is="deltaPositive ? ArrowTrendingUpIcon : ArrowTrendingDownIcon" class="size-3" />
                            {{ deltaText }}
                        </span>
                    </div>

                    <!-- SVG chart: smooth area + line + tiny dots -->
                    <div class="relative" style="aspect-ratio: 480 / 160;">
                        <svg :viewBox="`0 0 ${CH_W} ${CH_H}`" preserveAspectRatio="none" class="w-full h-full block">
                            <!-- Gradient defs -->
                            <defs>
                                <linearGradient id="gradPresent" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0%"  stop-color="#10b981" stop-opacity="0.32" />
                                    <stop offset="60%" stop-color="#10b981" stop-opacity="0.10" />
                                    <stop offset="100%" stop-color="#10b981" stop-opacity="0" />
                                </linearGradient>
                                <linearGradient id="gradLate" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0%"  stop-color="#f59e0b" stop-opacity="0.22" />
                                    <stop offset="60%" stop-color="#f59e0b" stop-opacity="0.06" />
                                    <stop offset="100%" stop-color="#f59e0b" stop-opacity="0" />
                                </linearGradient>
                            </defs>

                            <!-- Area fills (transparent gradient) -->
                            <path :d="areaPresent" fill="url(#gradPresent)" />
                            <path :d="areaLate"    fill="url(#gradLate)" />

                            <!-- Smooth lines -->
                            <path :d="pathPresent" fill="none" stroke="#10b981" stroke-width="2.2"
                                  stroke-linecap="round" stroke-linejoin="round" />
                            <path :d="pathLate"    fill="none" stroke="#f59e0b" stroke-width="2.2"
                                  stroke-linecap="round" stroke-linejoin="round" />
                            <path :d="pathAbsent"  fill="none" stroke="#f43f5e" stroke-width="2.2"
                                  stroke-linecap="round" stroke-linejoin="round" />

                            <!-- Tiny data dots -->
                            <g>
                                <circle v-for="p in points" :key="`pp-${p.date}`"
                                        :cx="p.x" :cy="p.yPresent" r="2.5"
                                        fill="white" stroke="#10b981" stroke-width="1.6" />
                                <circle v-for="p in points" :key="`pl-${p.date}`"
                                        :cx="p.x" :cy="p.yLate" r="2.5"
                                        fill="white" stroke="#f59e0b" stroke-width="1.6" />
                                <circle v-for="p in points" :key="`pa-${p.date}`"
                                        :cx="p.x" :cy="p.yAbsent" r="2.5"
                                        fill="white" stroke="#f43f5e" stroke-width="1.6" />
                            </g>
                        </svg>
                    </div>

                    <!-- X-labels -->
                    <div class="grid grid-cols-7 text-[10px] text-slate-400 text-center mt-1">
                        <span v-for="d in chart" :key="d.date">{{ d.label }}</span>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap items-center justify-center gap-3 mt-3 text-xs text-slate-600">
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> Hadir</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Terlambat</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-rose-500"></span> Absen</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Tasks ===== -->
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
