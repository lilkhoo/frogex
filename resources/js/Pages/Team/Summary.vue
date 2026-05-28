<script setup>
import { computed } from 'vue';
import { Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import {
    UserGroupIcon, CheckCircleIcon, ClockIcon, InboxStackIcon, ChartBarIcon,
    PauseCircleIcon, FunnelIcon, ArrowRightIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    rows: Array,
    totals: Object,
    projects: Array,
    filters: Object,
});

const filters = computed(() => props.filters || {});

function applyFilters(payload) {
    router.get(route('team.summary'), { ...filters.value, ...payload }, { preserveScroll: true, preserveState: true });
}

function clearFilters() {
    router.get(route('team.summary'), {}, { preserveScroll: true });
}

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
</script>

<template>
    <Head title="Tim Saya" />
    <AppLayout title="Tim Saya">
        <!-- KPI summary -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
            <div class="card p-4">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Anggota Tim</p>
                <p class="text-2xl font-bold text-slate-800 mt-1 flex items-center gap-2">
                    <UserGroupIcon class="size-5 text-brand-700" /> {{ totals.reports }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Hadir Hari Ini</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1 flex items-center gap-2">
                    <CheckCircleIcon class="size-5" /> {{ totals.present_today }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Sedang Istirahat</p>
                <p class="text-2xl font-bold text-amber-600 mt-1 flex items-center gap-2">
                    <PauseCircleIcon class="size-5" /> {{ totals.on_break_now }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Pengajuan Pending</p>
                <p class="text-2xl font-bold text-sky-700 mt-1 flex items-center gap-2">
                    <InboxStackIcon class="size-5" /> {{ totals.pending_total }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Avg Progress</p>
                <p class="text-2xl font-bold text-slate-800 mt-1 flex items-center gap-2">
                    <ChartBarIcon class="size-5 text-brand-700" /> {{ totals.avg_progress }}%
                </p>
            </div>
        </div>

        <!-- Filters -->
        <div class="card p-3 mb-5 flex flex-wrap items-center gap-2">
            <FunnelIcon class="size-4 text-slate-400" />
            <select :value="filters.project_id || ''" @change="applyFilters({ project_id: $event.target.value || null })" class="input text-sm max-w-xs">
                <option value="">Semua proyek</option>
                <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <input type="date" :value="filters.start" @change="applyFilters({ start: $event.target.value })" class="input text-sm max-w-[160px]" />
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" :value="filters.end" @change="applyFilters({ end: $event.target.value })" class="input text-sm max-w-[160px]" />
            <button @click="clearFilters" class="btn-ghost text-xs">Reset</button>
            <Link :href="route('team.requests')" class="btn-secondary text-xs ml-auto">
                <InboxStackIcon class="size-3.5" /> Pengajuan Tim
            </Link>
        </div>

        <!-- Reports table -->
        <div class="card overflow-hidden">
            <div class="card-header">
                <h3 class="font-semibold text-slate-800">Karyawan di bawah supervisi Anda</h3>
            </div>
            <EmptyState v-if="!rows.length" title="Belum ada bawahan" description="Hubungi admin untuk meng-assign karyawan ke Anda." />
            <div v-else class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">Karyawan</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Status Hari Ini</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Check-in / Out</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Progress Task</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Pengajuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in rows" :key="r.id" class="hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <Avatar :name="r.name" :src="r.avatar_url" size="sm" />
                                    <div>
                                        <p class="font-medium text-slate-800">{{ r.name }}</p>
                                        <p class="text-xs text-slate-500">NIK: {{ r.nik ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="r.today_status" type="attendance" />
                                <span v-if="r.on_break" class="ml-1.5 text-[10px] text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-1.5 py-0.5">on break</span>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-600">
                                {{ r.today_in ?? '--:--' }} → {{ r.today_out ?? '--:--' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 max-w-[160px]">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-500" :style="`width:${r.task_percent}%`"></div>
                                    </div>
                                    <span class="text-xs text-slate-700 tabular-nums">{{ r.task_percent }}%</span>
                                </div>
                                <p class="text-[10px] text-slate-400 mt-1">{{ r.tasks_done }} / {{ r.tasks_total }} task selesai</p>
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="r.pending_req > 0" class="inline-flex items-center gap-1 text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2 py-0.5 text-xs">
                                    <ClockIcon class="size-3" /> {{ r.pending_req }} pending
                                </span>
                                <span v-else class="text-xs text-slate-400">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
