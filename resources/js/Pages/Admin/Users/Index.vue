<script setup>
import { reactive, ref, watch, computed } from 'vue';
import { Link, Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import {
    PlusIcon, MagnifyingGlassIcon, UsersIcon, PencilSquareIcon,
    NoSymbolIcon, CheckCircleIcon, XMarkIcon, ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    users:           Object,
    filters:         Object,
    counts:          Object,
    inactiveReasons: Array,
});

const filters = reactive({
    q:      props.filters.q ?? '',
    status: props.filters.status ?? '',
});

let to;
watch(filters, (v) => {
    clearTimeout(to);
    to = setTimeout(() => router.get(route('admin.users.index'), v, {
        preserveState: true, preserveScroll: true, replace: true,
    }), 250);
}, { deep: true });

function setStatus(value) {
    filters.status = value;
}

/* ===== Modal nonaktifkan: pilih alasan ===== */
const target = ref(null); // user yg akan dinonaktifkan
const deactivateForm = useForm({ reason: '' });

function startDeactivate(u) {
    target.value = u;
    deactivateForm.reset();
    deactivateForm.clearErrors();
}

function closeModal() {
    target.value = null;
}

function confirmDeactivate() {
    if (!target.value) return;
    deactivateForm.patch(route('admin.users.toggle-active', target.value.id), {
        preserveScroll: true,
        onSuccess: () => { target.value = null; },
    });
}

function reactivate(u) {
    router.patch(route('admin.users.toggle-active', u.id), {}, { preserveScroll: true });
}

function reasonLabel(value) {
    return props.inactiveReasons.find(r => r.value === value)?.label ?? value;
}

const pills = computed(() => ([
    { value: '',         label: 'Semua',    count: props.counts.all },
    { value: 'active',   label: 'Aktif',    count: props.counts.active },
    { value: 'inactive', label: 'Nonaktif', count: props.counts.inactive },
]));
</script>

<template>
    <Head title="Kelola User" />
    <AppLayout title="Kelola User">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm text-slate-500">Manajemen seluruh user di sistem.</p>
            <Link :href="route('admin.users.create')" class="btn-primary text-sm"><PlusIcon class="size-4" /> User Baru</Link>
        </div>

        <div class="card p-4 mb-5 space-y-3">
            <div class="relative max-w-md">
                <MagnifyingGlassIcon class="size-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input v-model="filters.q" class="input pl-10" placeholder="Cari nama / email / NIK..." />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="p in pills" :key="p.value"
                    type="button"
                    @click="setStatus(p.value)"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition',
                        filters.status === p.value
                            ? 'bg-brand-700 text-white'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200',
                    ]"
                >
                    {{ p.label }}
                    <span :class="[
                        'rounded-full px-1.5 py-0.5 text-[10px]',
                        filters.status === p.value ? 'bg-white/20' : 'bg-white text-slate-500',
                    ]">{{ p.count }}</span>
                </button>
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
                                <div class="flex flex-col gap-1 items-start">
                                    <span v-if="u.is_active" class="badge-success">Aktif</span>
                                    <template v-else>
                                        <span class="badge-danger">Nonaktif</span>
                                        <span v-if="u.inactive_reason" class="text-[10px] text-slate-500">
                                            {{ reasonLabel(u.inactive_reason) }}
                                            <span v-if="u.deactivated_at" class="text-slate-400"> · {{ new Date(u.deactivated_at).toLocaleDateString('id-ID') }}</span>
                                        </span>
                                    </template>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <Link :href="route('admin.users.edit', u.id)" class="btn-ghost text-xs" title="Edit">
                                    <PencilSquareIcon class="size-4" />
                                </Link>
                                <button
                                    v-if="!u.is_active"
                                    @click="reactivate(u)"
                                    class="btn-ghost text-xs"
                                    title="Aktifkan kembali"
                                >
                                    <CheckCircleIcon class="size-4 text-emerald-600" />
                                </button>
                                <button
                                    v-else-if="!u.is_super_admin"
                                    @click="startDeactivate(u)"
                                    class="btn-ghost text-xs"
                                    title="Nonaktifkan"
                                >
                                    <NoSymbolIcon class="size-4 text-rose-600" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="users.links?.length > 3" class="flex flex-wrap items-center gap-1 p-3 border-t border-slate-100">
                <template v-for="(l, i) in users.links" :key="i">
                    <Link
                        v-if="l.url"
                        :href="l.url"
                        v-html="l.label"
                        :class="[
                            'inline-flex items-center justify-center rounded-md px-2.5 py-1 text-xs',
                            l.active ? 'bg-brand-700 text-white' : 'text-slate-600 hover:bg-slate-100',
                        ]"
                        preserve-scroll
                    />
                    <span v-else v-html="l.label" class="inline-flex items-center justify-center rounded-md px-2.5 py-1 text-xs text-slate-300" />
                </template>
            </div>
        </div>

        <!-- Modal: pilih alasan nonaktif -->
        <Teleport to="body">
            <div v-if="target" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/50" @click="closeModal"></div>
                <div class="relative w-full max-w-md card p-5 sm:p-6">
                    <button type="button" @click="closeModal" class="absolute top-3 right-3 text-slate-400 hover:text-slate-700">
                        <XMarkIcon class="size-5" />
                    </button>

                    <div class="flex items-start gap-3 mb-4">
                        <div class="size-10 bg-rose-50 text-rose-600 rounded-xl grid place-items-center shrink-0">
                            <ExclamationTriangleIcon class="size-5" />
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Nonaktifkan user</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Akun <span class="font-medium text-slate-700">{{ target.name }}</span> akan kehilangan akses login. Data historis tetap tersimpan.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="confirmDeactivate" class="space-y-3">
                        <div>
                            <label class="label">Alasan</label>
                            <select v-model="deactivateForm.reason" class="input">
                                <option value="" disabled>— Pilih alasan —</option>
                                <option v-for="r in inactiveReasons" :key="r.value" :value="r.value">{{ r.label }}</option>
                            </select>
                            <InputError :message="deactivateForm.errors.reason" />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="closeModal" class="btn-ghost">Batal</button>
                            <button type="submit" :disabled="!deactivateForm.reason || deactivateForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium px-4 py-2">
                                {{ deactivateForm.processing ? 'Memproses...' : 'Nonaktifkan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
