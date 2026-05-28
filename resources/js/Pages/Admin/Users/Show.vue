<script setup>
import { ref, computed } from 'vue';
import { Link, Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import InputError from '@/Components/InputError.vue';
import {
    ArrowLeftIcon, BriefcaseIcon, NoSymbolIcon, CheckCircleIcon,
    ShieldCheckIcon, ExclamationTriangleIcon, XMarkIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    user:            Object,
    inactiveReasons: Array,
});

const page = usePage();
const isSelf = computed(() => page.props.auth?.user?.id === props.user.id);

const showModal = ref(false);
const form = useForm({ reason: '' });

function startDeactivate() {
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function confirmDeactivate() {
    form.patch(route('admin.users.toggle-active', props.user.id), {
        preserveScroll: true,
        onSuccess: () => { showModal.value = false; },
    });
}

function reactivate() {
    router.patch(route('admin.users.toggle-active', props.user.id), {}, { preserveScroll: true });
}

function formatDate(d) {
    if (!d) return '—';
    return new Date(d).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}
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
                            <span :class="user.is_active ? 'badge-success' : 'badge-danger'">
                                {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span v-if="!user.is_active && user.inactive_reason_label" class="badge-neutral">
                                {{ user.inactive_reason_label }}
                            </span>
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

            <!-- Status & audit -->
            <div class="card mt-4 p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-4">
                    <div :class="[
                        'size-10 rounded-xl grid place-items-center',
                        user.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600',
                    ]">
                        <ShieldCheckIcon v-if="user.is_active" class="size-5" />
                        <NoSymbolIcon v-else class="size-5" />
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800">Status Karyawan</h3>
                        <p class="text-xs text-slate-500">
                            {{ user.is_active
                                ? 'Akun aktif dan dapat login ke sistem.'
                                : 'Akun nonaktif. Tidak dapat login, tapi data historis tetap utuh.' }}
                        </p>
                    </div>

                    <button
                        v-if="user.is_active && !user.is_super_admin && !isSelf"
                        @click="startDeactivate"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-sm font-medium px-3 py-1.5"
                    >
                        <NoSymbolIcon class="size-4" /> Nonaktifkan
                    </button>
                    <button
                        v-else-if="!user.is_active"
                        @click="reactivate"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-sm font-medium px-3 py-1.5"
                    >
                        <CheckCircleIcon class="size-4" /> Aktifkan kembali
                    </button>
                </div>

                <div v-if="!user.is_active" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Alasan</p>
                        <p class="text-slate-800">{{ user.inactive_reason_label ?? '—' }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Dinonaktifkan</p>
                        <p class="text-slate-800">{{ formatDate(user.deactivated_at) }}</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Oleh</p>
                        <p class="text-slate-800">{{ user.deactivator?.name ?? '—' }}</p>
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

        <!-- Modal nonaktifkan -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/50" @click="showModal = false"></div>
                <div class="relative w-full max-w-md card p-5 sm:p-6">
                    <button type="button" @click="showModal = false" class="absolute top-3 right-3 text-slate-400 hover:text-slate-700">
                        <XMarkIcon class="size-5" />
                    </button>
                    <div class="flex items-start gap-3 mb-4">
                        <div class="size-10 bg-rose-50 text-rose-600 rounded-xl grid place-items-center shrink-0">
                            <ExclamationTriangleIcon class="size-5" />
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Nonaktifkan user</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Akun <span class="font-medium text-slate-700">{{ user.name }}</span> akan kehilangan akses login. Data historis tetap tersimpan.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="confirmDeactivate" class="space-y-3">
                        <div>
                            <label class="label">Alasan</label>
                            <select v-model="form.reason" class="input">
                                <option value="" disabled>— Pilih alasan —</option>
                                <option v-for="r in inactiveReasons" :key="r.value" :value="r.value">{{ r.label }}</option>
                            </select>
                            <InputError :message="form.errors.reason" />
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="showModal = false" class="btn-ghost">Batal</button>
                            <button type="submit" :disabled="!form.reason || form.processing"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium px-4 py-2">
                                {{ form.processing ? 'Memproses...' : 'Nonaktifkan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
