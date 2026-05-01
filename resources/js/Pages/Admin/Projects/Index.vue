<script setup>
import { reactive, watch } from 'vue';
import { Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { PlusIcon, BriefcaseIcon, MapPinIcon, MagnifyingGlassIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline';

const props = defineProps({ projects: Object, filters: Object });
const filters = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '' });

let to;
watch(filters, (v) => {
    clearTimeout(to);
    to = setTimeout(() => router.get(route('admin.projects.index'), v, { preserveState: true, preserveScroll: true, replace: true }), 250);
}, { deep: true });

function destroy(p) {
    if (!confirm(`Hapus proyek "${p.name}"?`)) return;
    router.delete(route('admin.projects.destroy', p.id), { preserveScroll: true });
}

const statusLabels = { active: 'Aktif', paused: 'Ditunda', finished: 'Selesai' };
const statusBadge = { active: 'badge-success', paused: 'badge-warning', finished: 'badge-neutral' };
</script>

<template>
    <Head title="Kelola Proyek" />
    <AppLayout title="Kelola Proyek">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">Manajemen seluruh proyek di sistem.</p>
            <Link :href="route('admin.projects.create')" class="btn-primary text-sm"><PlusIcon class="size-4" /> Proyek Baru</Link>
        </div>

        <div class="card p-4 flex flex-wrap items-center gap-3 mb-5">
            <div class="relative flex-1 max-w-md">
                <MagnifyingGlassIcon class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input v-model="filters.q" class="input pl-10" placeholder="Cari nama proyek..." />
            </div>
            <select v-model="filters.status" class="input max-w-xs">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="paused">Ditunda</option>
                <option value="finished">Selesai</option>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <EmptyState v-if="!projects.data.length" title="Belum ada proyek" class="col-span-full" :icon="BriefcaseIcon" />

            <div v-for="p in projects.data" :key="p.id" class="card p-5">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="size-12 bg-brand-50 text-brand-700 rounded-2xl grid place-items-center"><BriefcaseIcon class="size-6" /></div>
                    <span :class="statusBadge[p.status]">{{ statusLabels[p.status] }}</span>
                </div>
                <h3 class="font-semibold text-slate-800 truncate">{{ p.name }}</h3>
                <p v-if="p.address" class="text-xs text-slate-500 mt-1 line-clamp-2 flex items-start gap-1">
                    <MapPinIcon class="size-3 mt-0.5 shrink-0" /> {{ p.address }}
                </p>
                <div class="flex gap-2 mt-3 text-xs text-slate-600">
                    <span class="badge-neutral">{{ p.users_count }} anggota</span>
                    <span class="badge-neutral">{{ p.activities_count }} aktivitas</span>
                </div>
                <div class="flex gap-1 mt-4">
                    <Link :href="route('project.switch', p.id)" class="btn-secondary text-xs flex-1">Buka</Link>
                    <Link :href="route('admin.projects.edit', p.id)" class="btn-ghost text-xs"><PencilSquareIcon class="size-4" /></Link>
                    <button @click="destroy(p)" class="btn-ghost text-xs text-rose-600 hover:bg-rose-50"><TrashIcon class="size-4" /></button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
