<script setup>
import { computed } from 'vue';
import { useForm, Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AchievementDonut from '@/Components/AchievementDonut.vue';
import {
    BanknotesIcon, CalendarDaysIcon, ChartBarSquareIcon, ArrowRightIcon,
    UserIcon, UsersIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    date: String,
    target: Object,
    existing: Object,
    todayAchievement: Object,
    monthAchievement: Object,
    teamToday: Object,
    teamMonth: Object,
    recent: Array,
});

const page = usePage();
const project = computed(() => page.props.projectContext.current);

const kpiDefs = computed(() => props.target?.kpi_definitions ?? []);

const form = useForm({
    date:   props.date,
    amount: Number(props.existing?.amount ?? 0),
    notes:  props.existing?.notes ?? '',
    kpis:   kpiDefs.value.map(d => ({
        key: d.key,
        actual_value: Number(props.existing?.kpis?.[d.key] ?? 0),
    })),
});

function submit() {
    form.post(route('sales.daily.store', project.value.id), { preserveScroll: true });
}

function changeDate(e) {
    router.get(route('sales.daily.index', project.value.id), { date: e.target.value }, { preserveScroll: true, preserveState: false });
}

const fmtIDR = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';

const salesDayPersonal = computed(() => props.todayAchievement?.sales ?? { percent: 0, target: 0, actual: 0 });
const salesDayTeam     = computed(() => props.teamToday?.sales ?? { percent: 0, target: 0, actual: 0 });
const combinedMo       = computed(() => props.monthAchievement?.combined ?? { percent: 0 });
const combinedMoTeam   = computed(() => props.teamMonth?.combined ?? { percent: 0 });
const kpisMonth        = computed(() => props.monthAchievement?.kpis ?? []);
const kpisMonthTeam    = computed(() => props.teamMonth?.kpis ?? []);
</script>

<template>
    <Head title="Input Pencapaian Harian" />
    <AppLayout title="Pencapaian Harian">
        <!-- Banner if no published target -->
        <div v-if="!target" class="card p-4 mb-4 bg-amber-50 border-amber-200 text-sm text-amber-800">
            Anda belum punya target ter-publish untuk periode {{ fmtIDDate(date) }}. Hubungi admin proyek/supervisor.
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- LEFT: input form -->
            <div class="lg:col-span-2 space-y-5">
                <div class="card p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <BanknotesIcon class="size-5 text-brand-700" />
                        <h3 class="font-semibold text-slate-800">Input Daily Sales & KPI</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-[1fr,2fr] gap-3 mb-3">
                        <div>
                            <label class="label">Tanggal</label>
                            <input type="date" :value="date" @change="changeDate" class="input" />
                            <p class="text-[10px] text-slate-500 mt-1">Maks. 7 hari ke belakang.</p>
                        </div>
                        <div>
                            <label class="label">Sales (IDR)</label>
                            <input v-model.number="form.amount" type="number" min="0" step="1000" class="input" :disabled="!target" />
                            <InputError :message="form.errors.amount" />
                        </div>
                    </div>

                    <div>
                        <label class="label">Catatan (opsional)</label>
                        <textarea v-model="form.notes" rows="2" class="input" placeholder="Catatan singkat..." :disabled="!target"></textarea>
                    </div>

                    <div v-if="kpiDefs.length" class="mt-4">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-2">Task KPI</p>
                        <div class="space-y-2">
                            <div v-for="(d, i) in kpiDefs" :key="d.key" class="grid grid-cols-[1.4fr,1fr,auto] gap-2 items-center bg-slate-50 rounded-xl p-2">
                                <div>
                                    <p class="text-sm font-medium text-slate-800">{{ d.name }}</p>
                                    <p class="text-[10px] text-slate-500">Target {{ d.target_value }} {{ d.unit }} /hari</p>
                                </div>
                                <input v-model.number="form.kpis[i].actual_value" type="number" min="0" step="any" class="input text-sm" :disabled="!target" placeholder="Actual" />
                                <span class="text-xs text-slate-500 w-12 text-right">{{ d.unit }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button @click="submit" :disabled="!target || form.processing" class="btn-primary">
                            {{ form.processing ? 'Menyimpan...' : (existing ? 'Update Pencapaian' : 'Simpan Pencapaian') }}
                        </button>
                    </div>
                </div>

                <!-- Recent -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                            <CalendarDaysIcon class="size-4 text-brand-700" /> Riwayat 10 Hari Terakhir
                        </h3>
                        <Link :href="route('sales.dashboard', project.id)" class="text-xs text-brand-700 font-medium hover:underline flex items-center gap-1">
                            Dashboard <ArrowRightIcon class="size-3" />
                        </Link>
                    </div>
                    <EmptyState v-if="!recent?.length" title="Belum ada input" description="Pencapaian harian akan tampil di sini." />
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="r in recent" :key="r.id" class="px-5 py-2.5 flex items-center gap-3 text-sm">
                            <div class="size-9 bg-brand-50 rounded-xl grid place-items-center text-brand-700 text-xs font-bold shrink-0">
                                {{ new Date(r.date).getDate() }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-slate-800">{{ fmtIDDate(r.date) }}</p>
                                <p v-if="r.notes" class="text-xs text-slate-500 truncate">{{ r.notes }}</p>
                            </div>
                            <span class="font-mono text-slate-800">{{ fmtIDR(r.amount) }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- RIGHT: achievement panel — pribadi + tim -->
            <div class="lg:col-span-1 space-y-4">
                <!-- Hari ini: pribadi vs tim -->
                <div class="card p-4">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-3">Achievement Hari Ini</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="text-center">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1 flex items-center justify-center gap-1">
                                <UserIcon class="size-3" /> Pribadi
                            </p>
                            <AchievementDonut :percent="salesDayPersonal.percent" :size="110" />
                        </div>
                        <div class="text-center">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1 flex items-center justify-center gap-1">
                                <UsersIcon class="size-3" /> Tim
                            </p>
                            <AchievementDonut :percent="salesDayTeam.percent" :size="110" />
                        </div>
                    </div>
                    <div class="mt-3 text-[11px] text-slate-600 space-y-0.5">
                        <p>Pribadi: <b class="tabular-nums">{{ fmtIDR(salesDayPersonal.actual) }}</b> / {{ fmtIDR(salesDayPersonal.target) }}</p>
                        <p>Tim: <b class="tabular-nums">{{ fmtIDR(salesDayTeam.actual) }}</b> / {{ fmtIDR(salesDayTeam.target) }}</p>
                    </div>
                </div>

                <!-- Bulan ini -->
                <div class="card p-5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-3 flex items-center gap-1.5">
                        <ChartBarSquareIcon class="size-3.5" /> Bulanan
                    </p>
                    <div class="grid grid-cols-2 gap-3 mb-3 text-center">
                        <div>
                            <p class="text-[10px] uppercase text-slate-500 mb-1">Pribadi</p>
                            <p :class="combinedMo.percent >= 100 ? 'text-emerald-700' : 'text-brand-700'" class="text-xl font-bold tabular-nums">
                                {{ combinedMo.percent }}%
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase text-slate-500 mb-1">Tim</p>
                            <p :class="combinedMoTeam.percent >= 100 ? 'text-emerald-700' : 'text-brand-700'" class="text-xl font-bold tabular-nums">
                                {{ combinedMoTeam.percent }}%
                            </p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600">Sales (Pribadi)</span>
                                <span :class="monthAchievement?.sales?.percent >= 100 ? 'text-emerald-700 font-semibold' : 'text-brand-700 font-semibold'">
                                    {{ monthAchievement?.sales?.percent ?? 0 }}%
                                </span>
                            </div>
                            <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div :class="monthAchievement?.sales?.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                     class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, monthAchievement?.sales?.percent ?? 0)}%`"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600">Sales (Tim)</span>
                                <span :class="teamMonth?.sales?.percent >= 100 ? 'text-emerald-700 font-semibold' : 'text-brand-700 font-semibold'">
                                    {{ teamMonth?.sales?.percent ?? 0 }}%
                                </span>
                            </div>
                            <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div :class="teamMonth?.sales?.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                     class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, teamMonth?.sales?.percent ?? 0)}%`"></div>
                            </div>
                        </div>
                        <div v-for="k in kpisMonth" :key="k.key">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-600 truncate">{{ k.name }} (Pribadi)</span>
                                <span :class="k.percent >= 100 ? 'text-emerald-700 font-semibold' : 'text-brand-700 font-semibold'">{{ k.percent }}%</span>
                            </div>
                            <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div :class="k.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                     class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, k.percent)}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
