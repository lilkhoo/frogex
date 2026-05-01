<script setup>
import { Link, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import { ArrowLeftIcon, UserCircleIcon, BriefcaseIcon } from '@heroicons/vue/24/outline';

defineProps({ user: Object });
</script>

<template>
    <Head :title="user.name" />
    <AppLayout :title="user.name">
        <div class="max-w-2xl mx-auto">
            <Link :href="route('admin.users.index')" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Daftar user
            </Link>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-4 mb-5">
                    <Avatar :name="user.name" size="xl" />
                    <div class="flex-1">
                        <h2 class="font-semibold text-xl text-slate-800">{{ user.name }}</h2>
                        <p class="text-sm text-slate-500">{{ user.email }}</p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            <span v-if="user.is_super_admin" class="badge-brand">Super Admin</span>
                            <span :class="user.is_active ? 'badge-success' : 'badge-danger'">{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                    </div>
                    <Link :href="route('admin.users.edit', user.id)" class="btn-secondary text-sm">Edit</Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Telepon</p>
                        <p class="text-slate-800">{{ user.phone ?? '—' }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">NIK</p>
                        <p class="font-mono text-slate-800">{{ user.nik ?? '—' }}</p>
                    </div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2"><BriefcaseIcon class="size-4 text-brand-700" /> Tergabung di Proyek</h3>
                    <span class="text-xs text-slate-500">{{ user.projects?.length ?? 0 }} proyek</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <p v-if="!user.projects?.length" class="py-6 text-center text-sm text-slate-400">Belum tergabung di proyek manapun.</p>
                    <div v-for="p in user.projects" :key="p.id" class="px-5 py-3 text-sm flex items-center gap-3">
                        <BriefcaseIcon class="size-4 text-brand-700" />
                        <span class="font-medium text-slate-800">{{ p.name }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
