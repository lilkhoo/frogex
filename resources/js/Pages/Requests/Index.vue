<script setup>
import { reactive, watch } from 'vue';
import { Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { PlusIcon, InboxStackIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    requests: Object,
    filters:  Object,
    role:     String,
});

const page = usePage();
const project = page.props.projectContext.current;
const isManager = ['supervisor', 'admin_proyek', 'super_admin'].includes(props.role);

const filters = reactive({ status: props.filters.status ?? '' });

let to;
watch(filters, (v) => {
    clearTimeout(to);
    to = setTimeout(() => {
        router.get(route('requests.index', project.id), v, { preserveState: true, preserveScroll: true, replace: true });
    }, 200);
}, { deep: true });

const typeLabels = {
    correction: 'Koreksi Presensi',
    sick: 'Sakit',
    leave: 'Izin / Cuti',
};

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
</script>

<template>
    <Head title="Pengajuan" />
    <AppLayout title="Pengajuan & Manual Request">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">{{ isManager ? 'Review pengajuan tim Anda.' : 'Ajukan koreksi presensi, sakit, atau izin.' }}</p>
            <Link :href="route('requests.create', project.id)" class="btn-primary text-sm">
                <PlusIcon class="size-4" /> Pengajuan Baru
            </Link>
        </div>

        <!-- Filter -->
        <div class="card p-4 flex flex-wrap items-center gap-3 mb-5">
            <div class="inline-flex bg-white rounded-xl">
                <button v-for="s in [{v:'',l:'Semua'},{v:'pending',l:'Menunggu'},{v:'approved',l:'Disetujui'},{v:'rejected',l:'Ditolak'}]"
                    :key="s.v" @click="filters.status = s.v"
                    :class="['px-3.5 py-1.5 text-sm rounded-lg font-medium transition',
                        filters.status === s.v ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-slate-50']">
                    {{ s.l }}
                </button>
            </div>
        </div>

        <div class="card">
            <EmptyState v-if="!requests.data.length" title="Belum ada pengajuan" :icon="InboxStackIcon" />

            <div v-else class="divide-y divide-slate-100">
                <Link v-for="r in requests.data" :key="r.id" :href="route('requests.show', [project.id, r.id])"
                    class="flex flex-wrap items-center gap-3 px-5 py-3.5 hover:bg-brand-50/30 transition">
                    <Avatar :name="r.user.name" :src="r.user.avatar_url ? `/storage/${r.user.avatar_path}` : null" size="sm" />
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-medium text-slate-800 text-sm">{{ r.user.name }}</p>
                            <span class="badge-info">{{ typeLabels[r.type] }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Tanggal: {{ fmtIDDate(r.target_date) }} • {{ fmtIDDate(r.created_at) }}</p>
                    </div>
                    <StatusBadge :status="r.status" type="request" />
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
