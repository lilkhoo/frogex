<script setup>
import { computed } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Avatar from '@/Components/Avatar.vue';
import AchievementDonut from '@/Components/AchievementDonut.vue';
import { useTween, useTweenArray } from '@/Composables/useTween';
import {
    BanknotesIcon, ChartBarSquareIcon, UserGroupIcon, ArrowRightIcon,
    UserIcon, UsersIcon, ClipboardDocumentListIcon, ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    period: String,
    role: String,
    isManager: Boolean,
    personal: Object,    // { sales, kpis, combined, target }
    team:     Object,    // { sales, kpis, combined, members, team_size, coverage }
    chart:    Array,     // [{ personal_actual, personal_target, team_actual, team_target, ... }]
});

const page = usePage();
const project = computed(() => page.props.projectContext.current);

const periods = [
    { val: 'day',   label: 'Hari' },
    { val: 'week',  label: 'Minggu' },
    { val: 'month', label: 'Bulan' },
];
function setPeriod(p) {
    /* preserveState: pertahankan instance Vue → reactivity ter-trigger,
     * animasi tween & CSS transition jalan. only: partial reload props yang berubah. */
    router.get(
        route('sales.dashboard', project.value.id),
        { period: p },
        {
            preserveScroll: true,
            preserveState:  true,
            only: ['personal', 'team', 'chart', 'period'],
        }
    );
}

const personalSales    = computed(() => props.personal?.sales    ?? { percent: 0, actual: 0, target: 0 });
const personalKpis     = computed(() => props.personal?.kpis     ?? []);
const personalCombined = computed(() => props.personal?.combined ?? { percent: 0 });
const personalTarget   = computed(() => props.personal?.target);

const teamSales    = computed(() => props.team?.sales    ?? { percent: 0, actual: 0, target: 0 });
const teamKpis     = computed(() => props.team?.kpis     ?? []);
const teamCombined = computed(() => props.team?.combined ?? { percent: 0 });
const teamCoverage = computed(() => props.team?.coverage ?? 0);
const teamSize     = computed(() => props.team?.team_size ?? 0);
const members      = computed(() => props.team?.members  ?? []);

/* Round-up ke "nice" angka berdasarkan magnitude — agar gridline atas selalu
 * sedikit di atas max data, dan label tidak jelek. */
const niceCeil = (n) => {
    if (!Number.isFinite(n) || n <= 0) return 1;
    const mag = Math.pow(10, Math.floor(Math.log10(n)));
    const norm = n / mag;
    let nice;
    if (norm <= 1)   nice = 1;
    else if (norm <= 2)   nice = 2;
    else if (norm <= 2.5) nice = 2.5;
    else if (norm <= 5)   nice = 5;
    else                  nice = 10;
    return nice * mag;
};

const targetMax = computed(() => {
    const vals = (props.chart ?? []).flatMap(c => [c.personal_actual, c.personal_target, c.team_actual, c.team_target]);
    return Math.max(1, ...vals);
});
/* chartMax = nice-rounded targetMax, ditween supaya skala Y smooth shift. */
const tweenedMax = useTween(() => niceCeil(targetMax.value), { duration: 800 });
const chartMax = computed(() => Math.max(1, tweenedMax.value));

/* ===== Line chart geometry ===== */
const CHART_W = 720;
const CHART_H = 240;
const PAD_L = 60;
const PAD_R = 20;
const PAD_T = 16;
const PAD_B = 32;

const innerW = CHART_W - PAD_L - PAD_R;
const innerH = CHART_H - PAD_T - PAD_B;

const xAt = (i, n) => PAD_L + (n <= 1 ? innerW / 2 : (i * innerW) / (n - 1));
const yAt = (v) => PAD_T + innerH - (Math.max(0, v) / chartMax.value) * innerH;

/* Format IDR compact dgn presisi 1 desimal saat < 10 Jt supaya label jelas. */
const fmtCompactIDR = (n) => {
    const x = Number(n || 0);
    if (x >= 1e9) {
        const v = x / 1e9;
        return 'Rp ' + (v >= 10 ? v.toFixed(0) : v.toFixed(1).replace(/\.0$/, '')) + ' M';
    }
    if (x >= 1e6) {
        const v = x / 1e6;
        return 'Rp ' + (v >= 10 ? v.toFixed(0) : v.toFixed(1).replace(/\.0$/, '')) + ' Jt';
    }
    if (x >= 1e3) {
        const v = x / 1e3;
        return 'Rp ' + (v >= 10 ? v.toFixed(0) : v.toFixed(1).replace(/\.0$/, '')) + ' Rb';
    }
    return 'Rp ' + Math.round(x);
};

/* 5 ticks evenly spaced antara 0..chartMax — semua di dalam viewport. */
const yTicks = computed(() => {
    const max = chartMax.value;
    return [0, max * 0.25, max * 0.5, max * 0.75, max].map((v) => ({
        value: v,
        y: yAt(v),
        label: fmtCompactIDR(v),
    }));
});

/* === Tweened Y values per series ===
 * Tween element-wise antara value lama → baru saat props.chart berubah.
 * SVG polyline points di-derive dari array yang sedang ditween. */
const tweenedPersonalActual = useTweenArray(
    () => (props.chart ?? []).map((c) => c.personal_actual ?? 0),
    { duration: 800 }
);
const tweenedPersonalTarget = useTweenArray(
    () => (props.chart ?? []).map((c) => c.personal_target ?? 0),
    { duration: 800 }
);
const tweenedTeamActual = useTweenArray(
    () => (props.chart ?? []).map((c) => c.team_actual ?? 0),
    { duration: 800 }
);
const tweenedTeamTarget = useTweenArray(
    () => (props.chart ?? []).map((c) => c.team_target ?? 0),
    { duration: 800 }
);

const buildLinePoints = (yArr) => {
    const n = yArr.length;
    return yArr.map((v, i) => `${xAt(i, n)},${yAt(v)}`).join(' ');
};

const linePersonalActual = computed(() => buildLinePoints(tweenedPersonalActual.value));
const linePersonalTarget = computed(() => buildLinePoints(tweenedPersonalTarget.value));
const lineTeamActual     = computed(() => buildLinePoints(tweenedTeamActual.value));
const lineTeamTarget     = computed(() => buildLinePoints(tweenedTeamTarget.value));

const chartPoints = computed(() => {
    const arr = props.chart ?? [];
    const n = arr.length;
    return arr.map((c, i) => ({
        ...c,
        x: xAt(i, n),
        personalActualY: yAt(tweenedPersonalActual.value[i] ?? 0),
        personalTargetY: yAt(tweenedPersonalTarget.value[i] ?? 0),
        teamActualY:     yAt(tweenedTeamActual.value[i] ?? 0),
        teamTargetY:     yAt(tweenedTeamTarget.value[i] ?? 0),
    }));
});

const fmtIDR = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

/* Export XLS — Sales history.
 * Default: tahun & bulan saat ini. Karena dashboard period filter (day|week|month)
 * tidak punya year/month spesifik, kita pakai today() untuk export agar konsisten
 * dgn data target/achievement yg sedang ditampilkan. */
const exportUrl = computed(() => {
    const now = new Date();
    const u = new URL(route('export.sales', project.value.id), window.location.origin);
    u.searchParams.set('year', now.getFullYear());
    u.searchParams.set('month', now.getMonth() + 1);
    return u.toString();
});
const fmtCompact = (n) => {
    const x = Number(n || 0);
    if (x >= 1e9) return (x / 1e9).toFixed(1) + 'B';
    if (x >= 1e6) return (x / 1e6).toFixed(1) + 'M';
    if (x >= 1e3) return (x / 1e3).toFixed(0) + 'K';
    return String(x);
};
</script>

<template>
    <Head title="Sales Dashboard" />
    <AppLayout title="Sales & KPI Dashboard">
        <!-- Header: period filter -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <p class="text-sm text-slate-500">
                    Achievement Pribadi vs Tim —
                    <span v-if="personalTarget">target {{ personalTarget.period_year }}-{{ String(personalTarget.period_month).padStart(2,'0') }}</span>
                    <span v-else class="text-amber-700">Anda belum punya target ter-publish</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a v-if="isManager" :href="exportUrl" class="btn-secondary text-sm"
                   title="Unduh riwayat sales (per karyawan) untuk bulan ini">
                    <ArrowDownTrayIcon class="size-4" />
                    Export XLS
                </a>
                <div class="inline-flex bg-white border border-slate-200 rounded-xl p-1 shadow-card">
                    <button v-for="p in periods" :key="p.val" @click="setPeriod(p.val)"
                        :class="['px-3.5 py-1.5 text-sm rounded-lg font-medium',
                            period === p.val ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-slate-50']">
                        {{ p.label }}
                    </button>
                </div>
            </div>
        </div>

        <!-- 4 donut: Sales Pribadi, Sales Tim, Task Pribadi (combined), Task Tim (combined) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <!-- Sales Pribadi -->
            <div class="card overflow-hidden">
                <div class="px-5 py-2.5 bg-header-blue text-white flex items-center justify-center gap-1.5 text-xs uppercase tracking-wider font-semibold">
                    <UserIcon class="size-3.5" /> Sales Pribadi
                </div>
                <div class="p-5 text-center">
                    <AchievementDonut :percent="personalSales.percent" :size="140" sub="Pribadi" />
                    <div class="text-xs text-slate-600 mt-2 space-y-0.5">
                        <p>Actual: <b class="tabular-nums">{{ fmtIDR(personalSales.actual) }}</b></p>
                        <p>Target: <b class="tabular-nums">{{ fmtIDR(personalSales.target) }}</b></p>
                    </div>
                </div>
            </div>

            <!-- Sales Tim -->
            <div class="card overflow-hidden">
                <div class="px-5 py-2.5 bg-header-purple text-white flex items-center justify-center gap-1.5 text-xs uppercase tracking-wider font-semibold">
                    <UsersIcon class="size-3.5" /> Sales Tim
                </div>
                <div class="p-5 text-center">
                    <AchievementDonut :percent="teamSales.percent" :size="140" sub="Tim" />
                    <div class="text-xs text-slate-600 mt-2 space-y-0.5">
                        <p>Actual: <b class="tabular-nums">{{ fmtIDR(teamSales.actual) }}</b></p>
                        <p>Target: <b class="tabular-nums">{{ fmtIDR(teamSales.target) }}</b></p>
                    </div>
                </div>
            </div>

            <!-- KPI Pribadi (combined) -->
            <div class="card overflow-hidden">
                <div class="px-5 py-2.5 bg-header-blue text-white flex items-center justify-center gap-1.5 text-xs uppercase tracking-wider font-semibold">
                    <ClipboardDocumentListIcon class="size-3.5" /> KPI Pribadi
                </div>
                <div class="p-5 text-center">
                    <AchievementDonut :percent="personalCombined.percent" :size="140" sub="Sales + KPI" />
                    <p class="text-[10px] text-slate-500 mt-2">Combined weighted</p>
                </div>
            </div>

            <!-- KPI Tim (combined) -->
            <div class="card overflow-hidden">
                <div class="px-5 py-2.5 bg-header-purple text-white flex items-center justify-center gap-1.5 text-xs uppercase tracking-wider font-semibold">
                    <ChartBarSquareIcon class="size-3.5" /> KPI Tim
                </div>
                <div class="p-5 text-center">
                    <AchievementDonut :percent="teamCombined.percent" :size="140" sub="Tim" />
                    <p class="text-[10px] text-slate-500 mt-2">
                        Cakupan target: {{ teamCoverage }}/{{ teamSize }} karyawan
                    </p>
                </div>
            </div>
        </div>

        <!-- Chart 7 hari — LINE chart (pribadi vs tim) -->
        <div class="card p-5 mb-5">
            <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                    <BanknotesIcon class="size-4 text-brand-700" /> Sales 7 Hari Terakhir
                </h3>
                <div class="flex flex-wrap gap-4 text-[11px] text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-5 h-0.5 bg-brand-700 rounded"></span> Pribadi (Actual)</span>
                    <span class="flex items-center gap-1.5"><span class="w-5 h-0.5 border-t-2 border-dashed border-brand-700"></span> Pribadi (Target)</span>
                    <span class="flex items-center gap-1.5"><span class="w-5 h-0.5 bg-accent-600 rounded"></span> Tim (Actual)</span>
                    <span class="flex items-center gap-1.5"><span class="w-5 h-0.5 border-t-2 border-dashed border-accent-600"></span> Tim (Target)</span>
                </div>
            </div>

            <!-- Aspect-ratio locked sesuai viewBox supaya SVG fill 100% container tanpa letterbox -->
            <div class="w-full" style="aspect-ratio: 720 / 240;">
                <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`"
                     preserveAspectRatio="xMidYMid meet"
                     class="w-full h-full block">
                    <!-- Gridlines -->
                    <g>
                        <line v-for="t in yTicks" :key="`grid-${t.value}`"
                              :x1="PAD_L" :x2="CHART_W - PAD_R"
                              :y1="t.y" :y2="t.y"
                              stroke="#e2e8f0" stroke-width="1" stroke-dasharray="2 4" />
                    </g>

                    <!-- Y-axis labels -->
                    <g>
                        <text v-for="t in yTicks" :key="`y-${t.value}`"
                              :x="PAD_L - 8" :y="t.y + 4"
                              text-anchor="end" fill="#64748b" font-size="11" font-family="Inter, sans-serif">
                            {{ t.label }}
                        </text>
                    </g>

                    <!-- Lines: Target (dashed) di bawah, Actual (solid) di atas -->
                    <polyline :points="linePersonalTarget" fill="none" stroke="#2926b3" stroke-width="2" stroke-dasharray="6 4" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline :points="lineTeamTarget"     fill="none" stroke="#7c2aed" stroke-width="2" stroke-dasharray="6 4" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline :points="linePersonalActual" fill="none" stroke="#2926b3" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline :points="lineTeamActual"     fill="none" stroke="#7c2aed" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

                    <!-- Data point dots: only actual series -->
                    <g>
                        <circle v-for="p in chartPoints" :key="`pa-${p.date}`"
                                :cx="p.x" :cy="p.personalActualY" r="4"
                                fill="white" stroke="#2926b3" stroke-width="2">
                            <title>Pribadi Actual {{ p.label }}: {{ fmtIDR(p.personal_actual) }}</title>
                        </circle>
                        <circle v-for="p in chartPoints" :key="`ta-${p.date}`"
                                :cx="p.x" :cy="p.teamActualY" r="4"
                                fill="white" stroke="#7c2aed" stroke-width="2">
                            <title>Tim Actual {{ p.label }}: {{ fmtIDR(p.team_actual) }}</title>
                        </circle>
                    </g>

                    <!-- X-axis labels -->
                    <g>
                        <text v-for="p in chartPoints" :key="`x-${p.date}`"
                              :x="p.x" :y="CHART_H - 10"
                              text-anchor="middle" fill="#64748b" font-size="11" font-family="Inter, sans-serif">
                            {{ p.label }}
                        </text>
                    </g>
                </svg>
            </div>
        </div>

        <!-- KPI breakdown (pribadi + tim side-by-side) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <UserIcon class="size-4 text-brand-700" /> KPI Pribadi
                    </h3>
                </div>
                <EmptyState v-if="!personalKpis.length" title="Belum ada KPI"
                    description="Tambahkan KPI di halaman target untuk melihat breakdown." />
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="k in personalKpis" :key="k.key" class="px-5 py-3">
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <p class="font-medium text-slate-800">{{ k.name }}</p>
                            <span :class="['text-xs font-bold', k.percent >= 100 ? 'text-emerald-700' : 'text-brand-700']">
                                {{ k.percent }}%
                            </span>
                        </div>
                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div :class="k.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                 class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, k.percent)}%`"></div>
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">
                            {{ fmtCompact(k.actual) }} {{ k.unit }} / {{ fmtCompact(k.target) }} {{ k.unit }}
                        </p>
                    </li>
                </ul>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <UsersIcon class="size-4 text-emerald-700" /> KPI Tim (Agregat)
                    </h3>
                </div>
                <EmptyState v-if="!teamKpis.length" title="Belum ada KPI tim"
                    description="Belum ada target ter-publish untuk anggota tim di periode ini." />
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="k in teamKpis" :key="k.key" class="px-5 py-3">
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <p class="font-medium text-slate-800">{{ k.name }}</p>
                            <span :class="['text-xs font-bold', k.percent >= 100 ? 'text-emerald-700' : 'text-brand-700']">
                                {{ k.percent }}%
                            </span>
                        </div>
                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div :class="k.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                 class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, k.percent)}%`"></div>
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">
                            {{ fmtCompact(k.actual) }} {{ k.unit }} / {{ fmtCompact(k.target) }} {{ k.unit }}
                        </p>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Per-member breakdown — terlihat semua user (agar ada visibility tim) -->
        <div v-if="members.length" class="card overflow-hidden">
            <div class="card-header">
                <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                    <UserGroupIcon class="size-4 text-brand-700" /> Per Karyawan
                </h3>
                <Link v-if="isManager" :href="route('sales.target.index', project.id)"
                      class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                    Kelola Target <ArrowRightIcon class="size-3" />
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">Karyawan</th>
                            <th class="text-right px-4 py-2.5 font-semibold">Actual</th>
                            <th class="text-right px-4 py-2.5 font-semibold">Target</th>
                            <th class="text-left px-4 py-2.5 font-semibold w-[200px]">Achievement</th>
                            <th class="text-center px-4 py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="m in members" :key="m.user_id" class="hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <Avatar :name="m.name" :src="m.avatar_url" size="sm" />
                                    <span class="font-medium text-slate-800">{{ m.name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-800">{{ fmtIDR(m.actual) }}</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-500">{{ fmtIDR(m.target) }}</td>
                            <td class="px-4 py-3">
                                <div v-if="m.has_target" class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div :class="m.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                             class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, m.percent)}%`"></div>
                                    </div>
                                    <span class="text-xs tabular-nums" :class="m.percent >= 100 ? 'text-emerald-700 font-bold' : 'text-brand-700 font-bold'">{{ m.percent }}%</span>
                                </div>
                                <span v-else class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Tanpa target</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span v-if="m.has_target" :class="['text-[10px] uppercase tracking-wider font-bold rounded-full px-2 py-0.5',
                                    m.status === 'achieved' ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand-700']">
                                    {{ m.status === 'achieved' ? 'Achieved' : 'Non Achieved' }}
                                </span>
                                <span v-else class="text-slate-400">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
