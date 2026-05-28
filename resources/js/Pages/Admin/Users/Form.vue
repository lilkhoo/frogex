<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, Head, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import {
    ArrowLeftIcon, UserPlusIcon, ShieldCheckIcon, NoSymbolIcon,
    CheckCircleIcon, ExclamationTriangleIcon, XMarkIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    mode:            String,
    user:            Object,
    inactiveReasons: { type: Array, default: () => [] },
});

const page = usePage();
const isSelf = computed(() => page.props.auth?.user?.id === props.user?.id);

const form = useForm({
    name:                  props.user?.name ?? '',
    email:                 props.user?.email ?? '',
    phone:                 props.user?.phone ?? '',
    nik:                   props.user?.nik ?? '',
    is_super_admin:        props.user?.is_super_admin ?? false,
    password:              '',
    password_confirmation: '',
});

function submit() {
    if (props.mode === 'create') form.post(route('admin.users.store'));
    else                          form.patch(route('admin.users.update', props.user.id));
}

/* ===== Status karyawan (hanya di mode edit) ===== */
const showModal = ref(false);
const deactivateForm = useForm({ reason: '' });

function startDeactivate() {
    deactivateForm.reset();
    deactivateForm.clearErrors();
    showModal.value = true;
}

function confirmDeactivate() {
    deactivateForm.patch(route('admin.users.toggle-active', props.user.id), {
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
    <Head :title="mode === 'create' ? 'User Baru' : 'Edit User'" />
    <AppLayout :title="mode === 'create' ? 'User Baru' : 'Edit User'">
        <div class="max-w-2xl mx-auto space-y-4">
            <Link :href="route('admin.users.index')" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700">
                <ArrowLeftIcon class="size-4" /> Daftar user
            </Link>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-brand-50 text-brand-700 rounded-xl grid place-items-center"><UserPlusIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">{{ mode === 'create' ? 'User Baru' : 'Edit User' }}</h2>
                        <p class="text-xs text-slate-500">{{ mode === 'edit' ? 'Kosongkan password jika tidak ingin mengubah.' : 'Lengkapi data user baru.' }}</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Nama lengkap</label>
                            <input v-model="form.name" class="input" />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div>
                            <label class="label">Email</label>
                            <input v-model="form.email" type="email" class="input" />
                            <InputError :message="form.errors.email" />
                        </div>
                        <div>
                            <label class="label">No. Telepon</label>
                            <input v-model="form.phone" class="input" />
                            <InputError :message="form.errors.phone" />
                        </div>
                        <div>
                            <label class="label">NIK / ID Karyawan</label>
                            <input v-model="form.nik" class="input" />
                            <InputError :message="form.errors.nik" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input v-model="form.is_super_admin" type="checkbox" class="size-4 rounded border-slate-300 text-brand-700" />
                        <span>Jadikan Super Admin (akses lintas proyek)</span>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                        <div>
                            <label class="label">{{ mode === 'edit' ? 'Password baru' : 'Password' }}</label>
                            <PasswordInput v-model="form.password" autocomplete="new-password" :show-lock-icon="false" />
                            <InputError :message="form.errors.password" />
                        </div>
                        <div>
                            <label class="label">Konfirmasi password</label>
                            <PasswordInput v-model="form.password_confirmation" autocomplete="new-password" :show-lock-icon="false" />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" :disabled="form.processing" class="btn-primary">
                            {{ form.processing ? 'Menyimpan...' : (mode === 'create' ? 'Simpan' : 'Perbarui') }}
                        </button>
                        <Link :href="route('admin.users.index')" class="btn-ghost">Batal</Link>
                    </div>
                </form>
            </div>

            <!-- Section status karyawan (hanya di edit) -->
            <div v-if="mode === 'edit'" class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-4">
                    <div :class="[
                        'size-10 rounded-xl grid place-items-center',
                        user.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600',
                    ]">
                        <ShieldCheckIcon v-if="user.is_active" class="size-5" />
                        <NoSymbolIcon v-else class="size-5" />
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                            Status Karyawan
                            <span :class="user.is_active ? 'badge-success' : 'badge-danger'">
                                {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            {{ user.is_active
                                ? 'User aktif dapat login dan ditugaskan ke aktivitas.'
                                : 'User nonaktif tidak bisa login. Data historis tetap utuh.' }}
                        </p>
                    </div>
                    <button
                        v-if="user.is_active && !user.is_super_admin && !isSelf"
                        type="button"
                        @click="startDeactivate"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-sm font-medium px-3 py-1.5"
                    >
                        <NoSymbolIcon class="size-4" /> Nonaktifkan
                    </button>
                    <button
                        v-else-if="!user.is_active"
                        type="button"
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
        </div>

        <!-- Modal -->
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
                                Akun <span class="font-medium text-slate-700">{{ user?.name }}</span> akan kehilangan akses login. Data historis tetap tersimpan.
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
                            <button type="button" @click="showModal = false" class="btn-ghost">Batal</button>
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
