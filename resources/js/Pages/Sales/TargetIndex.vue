<script setup>
import { computed } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { FlagIcon, PlusIcon, PencilSquareIcon, CheckCircleIcon, UsersIcon, ArrowDownTrayIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    months: Array,
    year: Number,
    team_size: Number,
});

const page = usePage();
const project = computed(() => page.props.projectContext.current);

const monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const fmtIDR = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

function changeYear(delta) {
    router.get(route('sales.target.index', project.value.id), { year: props.year + delta }, { preserveScroll: true });
}

function createForMonth(month) {
    router.get(route('sales.target.create', project.value.id), { year: props.year, month });
}

/* Lookup helper supaya 12-bulan grid bisa render — bulan yg belum ada tetap muncul */
const monthMap = computed(() => {
    const m = {};
    (props.months || []).forEach(r => { m[r.period_month] = r; });
    return m;
});

/* Export XLS — Sales history seluruh tahun (semua bulan published). */
const exportYearUrl = computed(() => {
    const u = new URL(route('export.sales', project.value.id), window.location.origin);
    u.searchParams.set('year', props.year);
    return u.toString();
});
function exportMonthUrl(month) {
    const u = new URL(route('export.sales', project.value.id), window.location.origin);
    u.searchParams.set('year', props.year);
    u.searchParams.set('month', month);
    return u.toString();
}
</script>

<template>
    <Head title="Kelola Target Sales" />
    <AppLayout title="Kelola Target Sales">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-2">
                <button @click="changeYear(-1)" class="btn-ghost text-sm" aria-label="Tahun sebelumnya">←</button>
                <h2 class="text-lg font-bold text-slate-800">Tahun {{ year }}</h2>
                <button @click="changeYear(+1)" class="btn-ghost text-sm" aria-label="Tahun berikutnya">→</button>
            </div>
            <div class="flex items-center gap-3">
                <a :href="exportYearUrl" class="btn-secondary text-sm"
                   title="Unduh riwayat sales seluruh tahun (semua bulan published)">
                    <ArrowDownTrayIcon class="size-4" />
                    Export XLS
                </a>
                <div class="text-xs text-slate-500 flex items-center gap-1.5">
                    <UsersIcon class="size-4" /> {{ team_size }} anggota proyek
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <template v-for="m in 12" :key="m">
                <div class="card p-4 flex flex-col">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <FlagIcon class="size-5 text-brand-700" />
                            <p class="font-semibold text-slate-800">{{ monthNames[m - 1] }}</p>
                        </div>
                        <template v-if="monthMap[m]">
                            <span :class="['text-[10px] uppercase tracking-wider font-bold rounded-full px-2 py-0.5',
                                monthMap[m].fully_published ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700']">
                                {{ monthMap[m].fully_published ? 'Aktif' : 'Draft' }}
                            </span>
                        </template>
                        <span v-else class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Belum diatur</span>
                    </div>

                    <template v-if="monthMap[m]">
                        <p class="text-2xl font-bold text-slate-800 tabular-nums">{{ fmtIDR(monthMap[m].team_target) }}</p>
                        <p class="text-xs text-slate-500 mt-1">
                            Target tim — {{ monthMap[m].user_count }}/{{ team_size }} karyawan ({{ monthMap[m].coverage }}%)
                        </p>
                        <p v-if="monthMap[m].draft_count > 0" class="text-xs text-amber-600 mt-1">
                            {{ monthMap[m].draft_count }} masih draft
                        </p>
                        <div class="mt-3 flex items-center gap-2">
                            <Link :href="route('sales.target.edit', { project: project.id, year: year, month: m })"
                                  class="btn-secondary text-xs flex-1">
                                <PencilSquareIcon class="size-3.5" />
                                {{ monthMap[m].fully_published ? 'Lihat' : 'Edit' }}
                            </Link>
                            <a v-if="monthMap[m].fully_published || monthMap[m].published_count > 0"
                               :href="exportMonthUrl(m)" class="btn-ghost text-xs"
                               :title="`Unduh riwayat sales ${monthNames[m - 1]} ${year}`">
                                <ArrowDownTrayIcon class="size-3.5" />
                            </a>
                            <span v-if="monthMap[m].fully_published" class="inline-flex items-center text-emerald-600">
                                <CheckCircleIcon class="size-5" />
                            </span>
                        </div>
                    </template>
                    <template v-else>
                        <p class="text-sm text-slate-400 mt-1">—</p>
                        <p class="text-xs text-slate-400 mt-1">Belum ada target karyawan di bulan ini.</p>
                        <button class="mt-3 btn-primary text-xs justify-center" @click="createForMonth(m)">
                            <PlusIcon class="size-3.5" /> Atur Target
                        </button>
                    </template>
                </div>
            </template>
        </div>

        <EmptyState v-if="!months || months.length === 0" class="mt-5"
            title="Belum ada target di tahun ini"
            description="Pilih bulan di atas untuk mulai mengatur target masing-masing karyawan." />
    </AppLayout>
</template>
