<script setup>
import { Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { BellIcon, CheckIcon } from '@heroicons/vue/24/outline';

const props = defineProps({ notifications: Object });

function markRead(n) {
    router.patch(route('notifications.read', n.id), {}, { preserveScroll: true });
}
function markAllRead() {
    router.patch(route('notifications.read-all'), {}, { preserveScroll: true });
}

const fmtIDDateTime = (s) => s ? new Date(s).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '';
</script>

<template>
    <Head title="Notifikasi" />
    <AppLayout title="Notifikasi">
        <div class="max-w-3xl mx-auto">
            <div class="flex items-center justify-between mb-4">
                <p class="text-sm text-slate-500">{{ notifications.total }} notifikasi</p>
                <button @click="markAllRead" class="btn-secondary text-sm">
                    <CheckIcon class="size-4" /> Tandai semua dibaca
                </button>
            </div>

            <div class="card">
                <EmptyState v-if="!notifications.data.length" title="Belum ada notifikasi" :icon="BellIcon" />
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="n in notifications.data" :key="n.id"
                        :class="['px-5 py-3.5 flex items-start gap-3', n.read_at ? 'bg-white' : 'bg-brand-50/40']">
                        <div class="size-9 bg-brand-50 text-brand-700 rounded-xl grid place-items-center shrink-0"><BellIcon class="size-4" /></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800">{{ n.title }}</p>
                            <p v-if="n.body" class="text-xs text-slate-600 mt-0.5">{{ n.body }}</p>
                            <p class="text-xs text-slate-400 mt-1">{{ fmtIDDateTime(n.created_at) }}</p>
                        </div>
                        <Link v-if="n.link" :href="n.link" @click="markRead(n)" class="text-xs text-brand-700 font-medium hover:underline shrink-0">Buka</Link>
                        <button v-else-if="!n.read_at" @click="markRead(n)" class="text-xs text-slate-500 hover:text-brand-700 shrink-0">Tandai</button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
