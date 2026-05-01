<script setup>
import { reactive, watch } from 'vue';
import { Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { PlusIcon, MagnifyingGlassIcon, UsersIcon, PencilSquareIcon, NoSymbolIcon, CheckCircleIcon } from '@heroicons/vue/24/outline';

const props = defineProps({ users: Object, filters: Object });
const filters = reactive({ q: props.filters.q ?? '' });

let to;
watch(filters, (v) => {
    clearTimeout(to);
    to = setTimeout(() => router.get(route('admin.users.index'), v, { preserveState: true, preserveScroll: true, replace: true }), 250);
}, { deep: true });

function toggleActive(u) {
    router.patch(route('admin.users.toggle-active', u.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Kelola User" />
    <AppLayout title="Kelola User">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">Manajemen seluruh user di sistem.</p>
            <Link :href="route('admin.users.create')" class="btn-primary text-sm"><PlusIcon class="size-4" /> User Baru</Link>
        </div>

        <div class="card p-4 mb-5">
            <div class="relative max-w-md">
                <MagnifyingGlassIcon class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input v-model="filters.q" class="input pl-10" placeholder="Cari nama / email / NIK..." />
            </div>
        </div>

        <div class="card">
            <EmptyState v-if="!users.data.length" title="Belum ada user" :icon="UsersIcon" />
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="text-left px-5 py-2.5 font-medium">Nama</th>
                            <th class="text-left px-3 py-2.5 font-medium">Email</th>
                            <th class="text-left px-3 py-2.5 font-medium">NIK</th>
                            <th class="text-left px-3 py-2.5 font-medium">Tipe</th>
                            <th class="text-left px-3 py-2.5 font-medium">Status</th>
                            <th class="text-right px-5 py-2.5 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-brand-50/30">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <Avatar :name="u.name" size="sm" />
                                    <span class="font-medium text-slate-800">{{ u.name }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-slate-700">{{ u.email }}</td>
                            <td class="px-3 py-3 text-slate-500 font-mono text-xs">{{ u.nik ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <span v-if="u.is_super_admin" class="badge-brand">Super Admin</span>
                                <span v-else class="badge-neutral">User</span>
                            </td>
                            <td class="px-3 py-3">
                                <span v-if="u.is_active" class="badge-success">Aktif</span>
                                <span v-else class="badge-danger">Nonaktif</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <Link :href="route('admin.users.edit', u.id)" class="btn-ghost text-xs"><PencilSquareIcon class="size-4" /></Link>
                                <button @click="toggleActive(u)" class="btn-ghost text-xs">
                                    <CheckCircleIcon v-if="!u.is_active" class="size-4 text-emerald-600" />
                                    <NoSymbolIcon v-else class="size-4 text-rose-600" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
