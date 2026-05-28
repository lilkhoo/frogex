<script setup>
import { computed, ref } from 'vue';
import { useForm, Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import {
    ArrowLeftIcon, FlagIcon, UsersIcon, PlusIcon, XMarkIcon, BanknotesIcon,
    CalendarDaysIcon, RocketLaunchIcon, ArrowPathIcon, TrashIcon, EqualsIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    mode: String,             // 'create' | 'edit'
    project: Object,
    period_year: Number,
    period_month: Number,
    is_published: Boolean,
    working_days: { type: Number, default: 0 },
    members: Array,           // [{ id, name, email, avatar_url, role }]
    rows: Array,              // [{ target_id?, user_id, monthly_target_amount, status? }]
    kpis: Array,
    breakdown_preview: Array, // [{ date, total }]
});

const isEdit = computed(() => props.mode === 'edit');
const monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

const form = useForm({
    period_year:  props.period_year,
    period_month: props.period_month,
    targets: (props.rows || []).map(r => ({
        user_id:               r.user_id,
        monthly_target_amount: Number(r.monthly_target_amount ?? 0),
    })),
    kpis: (props.kpis || []).map(k => ({
        key:          k.key ?? '',
        name:         k.name ?? '',
        target_value: Number(k.target_value ?? 0),
        unit:         k.unit ?? '',
        weight:       Number(k.weight ?? 1),
    })),
});

const memberById = computed(() => {
    const m = {};
    (props.members || []).forEach(u => { m[u.id] = u; });
    return m;
});

function addKpi() {
    form.kpis.push({ key: '', name: '', target_value: 0, unit: '', weight: 1 });
}
function removeKpi(i) { form.kpis.splice(i, 1); }

const fmtIDR = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

const totalTeamTarget = computed(() =>
    form.targets.reduce((s, r) => s + Number(r.monthly_target_amount || 0), 0)
);

/* Estimasi hari kerja Mon-Fri di bulan terpilih — preview client-side */
const workingDaysPreview = computed(() => {
    const last = new Date(form.period_year, form.period_month, 0).getDate();
    let n = 0;
    for (let d = 1; d <= last; d++) {
        const wd = new Date(form.period_year, form.period_month - 1, d).getDay();
        if (wd !== 0 && wd !== 6) n++;
    }
    return n;
});

const dailyTeamEstimate = computed(() =>
    workingDaysPreview.value ? Math.round((totalTeamTarget.value / workingDaysPreview.value) * 100) / 100 : 0
);

function dailyPerUser(amount) {
    if (!workingDaysPreview.value) return 0;
    return Math.round((Number(amount || 0) / workingDaysPreview.value) * 100) / 100;
}

/* Distribute helper: bagi rata total ke seluruh row */
const distributeAmount = ref(0);
function distributeEvenly() {
    const n = form.targets.length;
    if (!n) return;
    const per = Math.floor(Number(distributeAmount.value || 0) / n);
    form.targets.forEach(r => { r.monthly_target_amount = per; });
}

function submit() {
    if (isEdit.value) {
        form.patch(route('sales.target.update', {
            project: props.project.id, year: form.period_year, month: form.period_month,
        }), { preserveScroll: true });
    } else {
        form.post(route('sales.target.store', props.project.id), { preserveScroll: true });
    }
}

const breakdownBusy = ref(false);
function doBreakdown() {
    if (props.is_published) return;
    breakdownBusy.value = true;
    router.post(route('sales.target.breakdown', {
        project: props.project.id, year: props.period_year, month: props.period_month,
    }), {}, {
        preserveScroll: true,
        onFinish: () => { breakdownBusy.value = false; },
    });
}

const publishBusy = ref(false);
function doPublish() {
    if (props.is_published) return;
    if (!confirm('Publikasikan target seluruh karyawan untuk bulan ini? Setelah publish tidak bisa diubah.')) return;
    publishBusy.value = true;
    router.post(route('sales.target.publish', {
        project: props.project.id, year: props.period_year, month: props.period_month,
    }), {}, {
        preserveScroll: true,
        onFinish: () => { publishBusy.value = false; },
    });
}

const deleteBusy = ref(false);
function doDelete() {
    if (props.is_published) return;
    if (!confirm('Hapus seluruh target karyawan di bulan ini?')) return;
    deleteBusy.value = true;
    router.delete(route('sales.target.destroy', {
        project: props.project.id, year: props.period_year, month: props.period_month,
    }), {
        onFinish: () => { deleteBusy.value = false; },
    });
}
</script>

<template>
    <Head :title="`Target ${monthNames[period_month - 1]} ${period_year}`" />
    <AppLayout :title="`Target ${monthNames[period_month - 1]} ${period_year}`">
        <Link :href="route('sales.target.index', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
            <ArrowLeftIcon class="size-4" /> Kembali ke daftar bulan
        </Link>

        <div v-if="is_published" class="card p-3 mb-4 bg-emerald-50 border-emerald-200 text-sm text-emerald-800 flex items-center gap-2">
            <FlagIcon class="size-4" /> Target sudah <b>dipublikasikan</b>. Field tidak dapat diubah.
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- LEFT: form -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Step 1: Periode -->
                <div class="card p-5">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="size-8 bg-brand-50 text-brand-700 rounded-lg grid place-items-center font-bold">1</div>
                        <h3 class="font-semibold text-slate-800">Periode Target</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Bulan</label>
                            <select v-model.number="form.period_month" class="input" :disabled="is_published || isEdit">
                                <option v-for="(name, i) in monthNames" :key="i" :value="i + 1">{{ name }}</option>
                            </select>
                            <InputError :message="form.errors.period_month" />
                        </div>
                        <div>
                            <label class="label">Tahun</label>
                            <input v-model.number="form.period_year" type="number" min="2020" max="2100" class="input" :disabled="is_published || isEdit" />
                            <InputError :message="form.errors.period_year" />
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mt-3">
                        Estimasi <b>{{ workingDaysPreview }} hari kerja</b> di bulan ini (Senin–Jumat).
                    </p>
                </div>

                <!-- Step 2: Target tiap karyawan -->
                <div class="card p-5">
                    <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <div class="size-8 bg-brand-50 text-brand-700 rounded-lg grid place-items-center font-bold">2</div>
                            <h3 class="font-semibold text-slate-800">Target per Karyawan</h3>
                        </div>
                        <div v-if="!is_published" class="flex items-center gap-2">
                            <input v-model.number="distributeAmount" type="number" min="0" step="1000" class="input text-sm w-32" placeholder="Total tim" />
                            <button type="button" @click="distributeEvenly" class="btn-secondary text-xs" title="Bagi rata ke semua karyawan">
                                <EqualsIcon class="size-3.5" /> Bagi Rata
                            </button>
                        </div>
                    </div>

                    <EmptyState v-if="!form.targets.length" title="Belum ada anggota proyek"
                        description="Tambahkan karyawan di halaman Anggota Proyek terlebih dulu." />

                    <div v-else class="space-y-2">
                        <div v-for="(r, i) in form.targets" :key="r.user_id"
                             class="grid grid-cols-[1fr,auto] sm:grid-cols-[1.4fr,1fr,auto] gap-2 items-center bg-slate-50 rounded-xl p-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <Avatar :name="memberById[r.user_id]?.name" :src="memberById[r.user_id]?.avatar_url" size="sm" />
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800 truncate">{{ memberById[r.user_id]?.name ?? '—' }}</p>
                                    <p class="text-[10px] text-slate-500 flex items-center gap-1">
                                        <StatusBadge :status="memberById[r.user_id]?.role ?? 'karyawan'" type="role" />
                                    </p>
                                </div>
                            </div>
                            <div class="hidden sm:flex items-center text-xs text-slate-500 tabular-nums justify-end">
                                ≈ {{ fmtIDR(dailyPerUser(r.monthly_target_amount)) }}/hari
                            </div>
                            <div class="relative">
                                <input v-model.number="r.monthly_target_amount" type="number" min="0" step="1000"
                                       class="input text-sm text-right tabular-nums pr-2" :disabled="is_published" />
                                <InputError :message="form.errors[`targets.${i}.monthly_target_amount`]" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: KPI definitions -->
                <div class="card p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="size-8 bg-brand-50 text-brand-700 rounded-lg grid place-items-center font-bold">3</div>
                            <h3 class="font-semibold text-slate-800">KPI Tambahan (opsional)</h3>
                        </div>
                        <button @click="addKpi" type="button" class="btn-secondary text-xs" :disabled="is_published">
                            <PlusIcon class="size-4" /> Tambah KPI
                        </button>
                    </div>

                    <EmptyState v-if="!form.kpis.length" title="Belum ada KPI"
                        description="KPI bersifat opsional. Pencapaian dapat dihitung hanya dari Sales." />

                    <div v-else class="space-y-2">
                        <div v-for="(k, i) in form.kpis" :key="i" class="grid grid-cols-1 sm:grid-cols-[1.4fr,1fr,0.7fr,0.7fr,auto] gap-2 items-start bg-slate-50 rounded-xl p-2">
                            <div>
                                <input v-model="k.name" type="text" class="input text-sm" placeholder="Nama KPI (mis. Jumlah Kunjungan)" :disabled="is_published" />
                                <InputError :message="form.errors[`kpis.${i}.name`]" />
                            </div>
                            <div>
                                <input v-model.number="k.target_value" type="number" step="any" min="0" class="input text-sm" placeholder="Target / hari" :disabled="is_published" />
                                <InputError :message="form.errors[`kpis.${i}.target_value`]" />
                            </div>
                            <input v-model="k.unit" type="text" class="input text-sm" placeholder="Satuan" :disabled="is_published" />
                            <input v-model.number="k.weight" type="number" step="0.1" min="0.1" class="input text-sm" placeholder="Bobot" :disabled="is_published" />
                            <button type="button" @click="removeKpi(i)" class="btn-ghost text-rose-600 text-sm" :disabled="is_published">
                                <XMarkIcon class="size-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card p-4 flex flex-wrap items-center gap-2">
                    <button v-if="!is_published" @click="submit" :disabled="form.processing" class="btn-primary">
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Draft') }}
                    </button>
                    <button v-if="isEdit && !is_published" @click="doBreakdown" :disabled="breakdownBusy" type="button" class="btn-secondary">
                        <ArrowPathIcon class="size-4" :class="breakdownBusy ? 'animate-spin' : ''" />
                        Breakdown Daily Target
                    </button>
                    <button v-if="isEdit && !is_published" @click="doDelete" :disabled="deleteBusy" type="button" class="btn-ghost text-rose-600">
                        <TrashIcon class="size-4" /> Hapus Periode
                    </button>
                    <button v-if="isEdit && !is_published" @click="doPublish" :disabled="publishBusy" type="button" class="btn-primary bg-emerald-600 hover:bg-emerald-700 ml-auto">
                        <RocketLaunchIcon class="size-4" />
                        Publish Target
                    </button>
                </div>
            </div>

            <!-- RIGHT: summary tim + breakdown -->
            <div class="lg:col-span-1 space-y-4">
                <div class="card p-5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-2 flex items-center gap-1.5">
                        <UsersIcon class="size-3.5" /> Ringkasan Tim
                    </p>
                    <p class="text-2xl font-bold text-slate-800 tabular-nums">{{ fmtIDR(totalTeamTarget) }}</p>
                    <p class="text-xs text-slate-500 mt-1">
                        Akumulasi target {{ form.targets.length }} karyawan
                    </p>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-slate-50 rounded-lg p-2.5">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Per Hari (Tim)</p>
                            <p class="font-semibold text-slate-800 tabular-nums">{{ fmtIDR(dailyTeamEstimate) }}</p>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-2.5">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Hari Kerja</p>
                            <p class="font-semibold text-slate-800">{{ workingDaysPreview }} hari</p>
                        </div>
                    </div>
                </div>

                <div class="card sticky top-20">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                            <CalendarDaysIcon class="size-4 text-brand-700" /> Daily Breakdown (Tim)
                        </h3>
                    </div>
                    <div class="p-4 max-h-[480px] overflow-auto">
                        <EmptyState v-if="!breakdown_preview?.length" title="Belum ada breakdown"
                            description="Klik 'Breakdown Daily Target' setelah simpan untuk generate." />
                        <ol v-else class="text-xs divide-y divide-slate-100">
                            <li v-for="b in breakdown_preview" :key="b.date" class="flex justify-between py-1.5">
                                <span class="text-slate-600">{{ b.date }}</span>
                                <span class="font-mono text-slate-800">{{ fmtIDR(b.total) }}</span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
