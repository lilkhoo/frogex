<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import { ArrowLeftIcon, UserPlusIcon } from '@heroicons/vue/24/outline';

const props = defineProps({ mode: String, user: Object });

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
</script>

<template>
    <Head :title="mode === 'create' ? 'User Baru' : 'Edit User'" />
    <AppLayout :title="mode === 'create' ? 'User Baru' : 'Edit User'">
        <div class="max-w-2xl mx-auto">
            <Link :href="route('admin.users.index')" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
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
                            <input v-model="form.password" type="password" class="input" />
                            <InputError :message="form.errors.password" />
                        </div>
                        <div>
                            <label class="label">Konfirmasi password</label>
                            <input v-model="form.password_confirmation" type="password" class="input" />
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
        </div>
    </AppLayout>
</template>
