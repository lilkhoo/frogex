<script setup>
import { reactive, watch } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Avatar from '@/Components/Avatar.vue';
import { PlusIcon, MagnifyingGlassIcon, ClipboardDocumentListIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    activities: Object,
    filters:    Object,
    members:    Array,
    role:       String,
});

const page = usePage();
const project = page.props.projectContext.current;

const filters = reactive({
    status:   props.filters.status ?? '',
    assignee: props.filters.assignee ?? '',
});

let to;
watch(filters, (v) => {
    clearTimeout(to);
    to = setTimeout(() => {
        router.get(route('activities.index', project.id), v, { preserveState: true, preserveScroll: true, replace: true });
    }, 300);
}, { deep: true });

const statusOptions = [
    { value: '',            label: 'Semua status' },
    { value: 'planned',     label: 'Direncanakan' },
    { value: 'in_progress', label: 'Dikerjakan' },
    { value: 'completed',   label: 'Selesai' },
    { value: 'delayed',     label: 'Terlambat' },
];

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
</script>

<template>
    <Head title="Aktivitas" />
    <AppLayout title="Aktivitas Harian">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">Kelola & pantau aktivitas pekerjaan proyek ini.</p>
            <Link :href="route('activities.create', project.id)" class="btn-primary text-sm">
                <PlusIcon class="size-4" /> Aktivitas Baru
            </Link>
        </div>

        <!-- Filters -->
        <div class="card p-4 flex flex-wrap items-center gap-3 mb-5">
            <select v-model="filters.status" class="input max-w-xs">
                <option v-for="o in statusOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <select v-model="filters.assignee" class="input max-w-xs">
                <option value="">Semua penanggung jawab</option>
                <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>
        </div>

        <!-- List -->
        <div class="card">
            <div v-if="!activities.data.length">
                <EmptyState title="Belum ada aktivitas" description="Buat aktivitas baru untuk mulai memantau progres pekerjaan." :icon="ClipboardDocumentListIcon">
                    <Link :href="route('activities.create', project.id)" class="btn-primary mt-4">
                        <PlusIcon class="size-4" /> Tambah Aktivitas
                    </Link>
                </EmptyState>
            </div>

            <div v-else class="divide-y divide-slate-100">
                <Link v-for="a in activities.data" :key="a.id" :href="route('activities.show', [project.id, a.id])"
                    class="block px-5 py-4 hover:bg-brand-50/30 transition">
                    <div class="flex items-start gap-3">
                        <Avatar v-if="a.assignee" :name="a.assignee.name" :src="a.assignee.avatar_url" size="sm" />
                        <div v-else class="size-10 bg-slate-100 text-slate-400 rounded-full grid place-items-center text-xs">—</div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-medium text-slate-800 truncate">{{ a.title }}</p>
                                <StatusBadge :status="a.status" type="activity" />
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ a.assignee?.name ?? 'Belum ditugaskan' }} • Tenggat {{ fmtIDDate(a.target_date) }}
                            </p>
                            <div class="mt-2 flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all"
                                        :class="a.status === 'completed' ? 'bg-emerald-500' : a.status === 'delayed' ? 'bg-rose-500' : 'bg-brand-600'"
                                        :style="`width:${a.progress}%`"></div>
                                </div>
                                <span class="text-xs text-slate-600 w-9 text-right">{{ a.progress }}%</span>
                            </div>
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Pagination -->
            <div v-if="activities.data.length && activities.last_page > 1" class="px-5 py-3 border-t border-slate-100 flex items-center justify-between text-sm">
                <p class="text-slate-500">{{ activities.from }}-{{ activities.to }} dari {{ activities.total }}</p>
                <div class="flex gap-1">
                    <Link v-for="link in activities.links" :key="link.label" :href="link.url ?? ''"
                        v-html="link.label"
                        :class="['px-3 py-1.5 rounded-lg text-xs',
                            link.active ? 'bg-brand-700 text-white' : link.url ? 'bg-white border border-slate-200 hover:bg-slate-50' : 'text-slate-400 cursor-not-allowed']"
                        :preserve-scroll="true"
                        :preserve-state="true" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
