<script setup>
import { computed, ref } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import {
    CheckCircleIcon, ClockIcon, ExclamationTriangleIcon, MapPinIcon, CameraIcon,
    DocumentArrowUpIcon, ChartPieIcon, CalendarDaysIcon, ArrowRightIcon,
    PauseCircleIcon, PlayCircleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    period: String,
    today: String,
    todayAttendance: Object,
    summary: Object,
    myActivities: Array,
    activityStats: Object,
    projectProgress: Object,
    recentAttendances: Array,
    latestRequest: Object,
});

const page = usePage();
const project = computed(() => page.props.projectContext?.current);
const features = computed(() => page.props.features || {});

const checkedIn = computed(() => !!props.todayAttendance?.check_in_at);
const checkedOut = computed(() => !!props.todayAttendance?.check_out_at);
const onBreak = computed(() => props.todayAttendance?.status === 'on_break');

/* === BRD FR-003 Break attendance =========================================== */
const breakBusy = ref(false);

async function getCoordsForBreak() {
    if (!navigator.geolocation) {
        alert('Geolocation tidak didukung browser ini.');
        return null;
    }
    try {
        const pos = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 12000 });
        });
        return {
            latitude:  pos.coords.latitude,
            longitude: pos.coords.longitude,
            accuracy:  Math.round(pos.coords.accuracy),
        };
    } catch (e) {
        alert('Gagal mendapatkan lokasi GPS: ' + (e.message || 'unknown'));
        return null;
    }
}

async function doBreakIn() {
    if (breakBusy.value) return;
    const c = await getCoordsForBreak();
    if (!c) return;
    breakBusy.value = true;
    router.post(route('attendance.breakin', project.value.id), c, {
        preserveScroll: true,
        onFinish: () => { breakBusy.value = false; },
    });
}

async function doBreakOut() {
    if (breakBusy.value) return;
    const c = await getCoordsForBreak();
    if (!c) return;
    breakBusy.value = true;
    router.post(route('attendance.breakout', project.value.id), c, {
        preserveScroll: true,
        onFinish: () => { breakBusy.value = false; },
    });
}

const hours = computed(() => {
    const min = props.summary?.work_minutes || 0;
    return Math.floor(min / 60);
});

function setPeriod(p) {
    router.get(route('project.dashboard', project.value.id), { period: p }, { preserveScroll: true });
}

const periods = [
    { val: 'day', label: 'Hari' },
    { val: 'week', label: 'Minggu' },
    { val: 'month', label: 'Bulan' },
];

/* Donut math for activity progress (percent) */
const dasharray = computed(() => {
    const r = 28;
    const c = 2 * Math.PI * r;
    const filled = ((props.activityStats?.percent || 0) / 100) * c;
    return `${filled} ${c - filled}`;
});

function fmtTime(t) { return t || '--:--'; }
function fmtIDDate(s) { if (!s) return ''; return new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }); }
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :title="`Selamat datang, ${page.props.auth.user.name.split(' ')[0]}`">
        <!-- Period filter -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">Ringkasan presensi & aktivitas Anda</p>
            <div class="inline-flex bg-white border border-slate-200 rounded-xl p-1 shadow-card">
                <button v-for="p in periods" :key="p.val"
                    @click="setPeriod(p.val)"
                    :class="['px-3.5 py-1.5 text-sm rounded-lg font-medium transition',
                        period === p.val ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-slate-50']">
                    {{ p.label }}
                </button>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Kehadiran — solid royal blue (sesuai card "Hi" di mockup) -->
            <div class="card p-5 bg-brand-800 text-white border-0 relative overflow-hidden">
                <div class="absolute -top-12 -right-12 size-32 bg-white/5 rounded-full blur-2xl"></div>
                <div class="relative">
                    <p class="text-[11px] uppercase tracking-wider text-brand-200 font-semibold">Kehadiran</p>
                    <p class="text-2xl font-bold mt-2">{{ fmtTime(todayAttendance?.check_in_at) }} <span class="text-brand-300 mx-1">—</span> {{ fmtTime(todayAttendance?.check_out_at) }}</p>
                    <div class="flex gap-4 mt-3 text-xs">
                        <span><b class="text-base">{{ summary.present }}</b> Hadir</span>
                        <span><b class="text-base text-amber-200">{{ summary.late }}</b> Terlambat</span>
                        <span><b class="text-base text-accent-300">{{ summary.absent }}</b> Absen</span>
                    </div>
                </div>
            </div>

            <!-- Jam Kerja -->
            <div class="card p-5">
                <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Jam Kerja</p>
                <p class="text-3xl font-bold text-slate-800 mt-2">
                    {{ hours }} <span class="text-base font-medium text-slate-400">jam / {{ period === 'day' ? 'hari' : period === 'month' ? 'bulan' : 'minggu' }}</span>
                </p>
                <div class="mt-3 flex gap-1">
                    <span v-for="i in 8" :key="i"
                        :class="['h-2 flex-1 rounded',
                            i <= Math.min(8, Math.ceil(hours / 5)) ? 'bg-brand-600' : 'bg-slate-200']"></span>
                </div>
            </div>

            <!-- Total Tugas (donut) -->
            <div class="card p-5 flex items-center gap-4">
                <div class="relative size-20 shrink-0">
                    <svg viewBox="0 0 64 64" class="size-20 -rotate-90">
                        <circle cx="32" cy="32" r="28" fill="none" stroke="#e2e8f0" stroke-width="6" />
                        <circle cx="32" cy="32" r="28" fill="none" stroke="#10b981" stroke-width="6" stroke-linecap="round" :stroke-dasharray="dasharray" />
                    </svg>
                    <div class="absolute inset-0 grid place-items-center">
                        <span class="text-sm font-bold text-emerald-600">{{ activityStats.percent }}%</span>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Total Tugas</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ activityStats.total }} <span class="text-sm font-medium text-slate-400">tugas</span></p>
                    <div class="text-xs text-slate-500 mt-1.5 flex flex-wrap gap-x-3 gap-y-0.5">
                        <span><b class="text-emerald-600">{{ activityStats.completed }}</b> Selesai</span>
                        <span><b class="text-amber-600">{{ activityStats.in_progress }}</b> Dikerjakan</span>
                        <span v-if="activityStats.delayed > 0"><b class="text-rose-600">{{ activityStats.delayed }}</b> Telat</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-5">
            <!-- Check-in Card -->
            <div class="card overflow-hidden">
                <div class="p-5 bg-brand-50">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="size-12 bg-brand-700 rounded-2xl shadow-soft grid place-items-center text-white">
                            <CameraIcon class="size-6" />
                        </div>
                        <div class="flex-1">
                            <p class="text-xs uppercase tracking-wider text-brand-700 font-semibold">{{ checkedIn ? (checkedOut ? 'Kerja selesai' : 'Sedang bekerja') : 'Belum check-in' }}</p>
                            <p class="text-sm font-medium text-slate-700 truncate">{{ project?.name }}</p>
                        </div>
                    </div>
                    <p v-if="project?.address" class="text-xs text-slate-600 flex items-center gap-1.5 mb-3 line-clamp-2">
                        <MapPinIcon class="size-3.5 shrink-0 text-brand-700" />
                        {{ project.address }}
                    </p>
                    <Link v-if="!checkedIn" :href="route('attendance.checkin.form', project.id)" class="btn-primary w-full">
                        <CameraIcon class="size-4" />
                        Check-in sekarang
                    </Link>
                    <template v-else-if="!checkedOut">
                        <div class="space-y-2">
                            <Link :href="route('attendance.checkout.form', project.id)" class="btn-primary w-full bg-emerald-600 hover:bg-emerald-700"
                                  :class="onBreak ? 'opacity-50 pointer-events-none' : ''">
                                <CameraIcon class="size-4" />
                                Check-out
                            </Link>
                            <!-- BRD FR-003: Break controls -->
                            <button v-if="features.break_attendance && !onBreak && !todayAttendance?.break_out_at"
                                    @click="doBreakIn" :disabled="breakBusy"
                                    class="btn-secondary w-full text-amber-700 border-amber-200 bg-amber-50 hover:bg-amber-100">
                                <PauseCircleIcon class="size-4" />
                                {{ breakBusy ? 'Memproses...' : 'Mulai Istirahat' }}
                            </button>
                            <button v-else-if="features.break_attendance && onBreak"
                                    @click="doBreakOut" :disabled="breakBusy"
                                    class="btn-primary w-full bg-amber-600 hover:bg-amber-700">
                                <PlayCircleIcon class="size-4" />
                                {{ breakBusy ? 'Memproses...' : 'Selesai Istirahat' }}
                            </button>
                            <p v-if="features.break_attendance && onBreak" class="text-xs text-amber-700 text-center">
                                Sedang istirahat — check-out di-nonaktifkan.
                            </p>
                            <p v-else-if="features.break_attendance && todayAttendance?.break_out_at" class="text-xs text-slate-500 text-center">
                                Istirahat sudah selesai hari ini.
                            </p>
                        </div>
                    </template>
                    <div v-else class="text-center text-sm text-emerald-700 bg-emerald-50 rounded-xl py-2.5 font-medium">
                        ✓ Sudah check-in & check-out
                    </div>
                </div>
                <div v-if="todayAttendance?.check_in_oor || todayAttendance?.check_out_oor" class="px-5 py-3 bg-amber-50 border-t border-amber-100 text-xs text-amber-800 flex items-start gap-2">
                    <ExclamationTriangleIcon class="size-4 shrink-0 mt-0.5" />
                    <span>Ada presensi di luar radius proyek (menunggu review supervisor).</span>
                </div>
            </div>

            <!-- Riwayat Kehadiran — solid blue icon block -->
            <div class="card lg:col-span-1">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <span class="size-7 bg-brand-700 rounded-lg grid place-items-center text-white shadow-soft">
                            <CalendarDaysIcon class="size-4" />
                        </span>
                        Riwayat Kehadiran
                    </h3>
                    <Link :href="route('attendance.index', project?.id)" class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                        Lihat semua <ArrowRightIcon class="size-3" />
                    </Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-if="!recentAttendances?.length">
                        <EmptyState title="Belum ada riwayat" description="Mulai dengan check-in pertama Anda." />
                    </div>
                    <div v-for="a in recentAttendances" :key="a.id" class="px-5 py-3 flex items-center gap-3 text-sm">
                        <div class="size-10 bg-brand-700 rounded-xl grid place-items-center text-white text-xs font-bold shrink-0 shadow-soft">
                            {{ new Date(a.date).getDate() }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-800">{{ fmtIDDate(a.date) }}</p>
                            <p class="text-xs text-slate-500">{{ fmtTime(a.check_in) }} — {{ fmtTime(a.check_out) }}</p>
                        </div>
                        <StatusBadge :status="a.status" type="attendance" />
                    </div>
                </div>
            </div>

            <!-- Daftar Tugas — accent red icon (alternasi vs blue di card lain) -->
            <div class="card lg:col-span-1">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <span class="size-7 bg-accent-600 rounded-lg grid place-items-center text-white shadow-soft">
                            <ChartPieIcon class="size-4" />
                        </span>
                        Daftar Tugas
                    </h3>
                    <Link :href="route('activities.index', project?.id)" class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                        Lihat semua <ArrowRightIcon class="size-3" />
                    </Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <EmptyState v-if="!myActivities?.length" title="Belum ada tugas" description="Aktivitas yang ditugaskan akan tampil di sini." />
                    <Link v-for="t in myActivities" :key="t.id" :href="route('activities.show', [project.id, t.id])"
                        class="block px-5 py-3 hover:bg-brand-50/40 transition">
                        <div class="flex items-center gap-3">
                            <div class="size-9 rounded-xl grid place-items-center shrink-0"
                                :class="t.status === 'completed' ? 'bg-emerald-50 text-emerald-600' : t.status === 'delayed' ? 'bg-rose-50 text-rose-600' : t.status === 'in_progress' ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500'">
                                <CheckCircleIcon v-if="t.status === 'completed'" class="size-5" />
                                <ExclamationTriangleIcon v-else-if="t.status === 'delayed'" class="size-5" />
                                <ClockIcon v-else class="size-5" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-slate-800 text-sm truncate">{{ t.title }}</p>
                                <p class="text-xs text-slate-500">{{ fmtIDDate(t.target_date) }} • {{ t.progress }}%</p>
                            </div>
                            <StatusBadge :status="t.status" type="activity" />
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <!-- BRD FR-001: Project-wide progress -->
        <div v-if="features.project_progress && projectProgress" class="card mt-5 p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Progress Proyek</p>
                    <p class="text-sm text-slate-600">{{ project?.name }}</p>
                </div>
                <p class="text-3xl font-bold text-brand-700 tabular-nums">{{ projectProgress.percent }}%</p>
            </div>
            <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-brand-500 to-emerald-500 transition-all"
                     :style="`width:${projectProgress.percent}%`"></div>
            </div>
            <p class="text-xs text-slate-500 mt-2">
                {{ projectProgress.completed }} dari {{ projectProgress.total }} task selesai
                <span v-if="projectProgress.total === 0">(belum ada task aktif)</span>
            </p>
        </div>

        <!-- Latest request (if any) -->
        <div v-if="latestRequest" class="card mt-5 p-4 flex flex-wrap items-center gap-3">
            <div class="size-10 bg-sky-50 text-sky-700 rounded-xl grid place-items-center"><DocumentArrowUpIcon class="size-5" /></div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-slate-800 capitalize">Pengajuan {{ latestRequest.type }}</p>
                <p class="text-xs text-slate-500">{{ fmtIDDate(latestRequest.target_date) }}</p>
            </div>
            <StatusBadge :status="latestRequest.status" type="request" />
            <Link :href="route('requests.show', [project.id, latestRequest.id])" class="btn-secondary text-xs">Detail</Link>
        </div>
    </AppLayout>
</template>
