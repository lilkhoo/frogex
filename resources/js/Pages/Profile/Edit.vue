<script setup>
import { ref } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { CameraIcon, KeyIcon, UserCircleIcon, ArrowLeftOnRectangleIcon } from '@heroicons/vue/24/outline';
import { router } from '@inertiajs/vue3';

function logout() {
    if (!confirm('Yakin ingin keluar?')) return;
    router.post(route('logout'));
}

const props = defineProps({ user: Object });

const profile = useForm({
    name:         props.user.name,
    email:        props.user.email,
    phone:        props.user.phone ?? '',
    nik:          props.user.nik ?? '',
    notify_email: props.user.notify_email ?? false,
    avatar:       null,
});

const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const avatarPreview = ref(props.user.avatar_url);

function pickAvatar(e) {
    const f = e.target.files[0];
    if (!f) return;
    profile.avatar = f;
    avatarPreview.value = URL.createObjectURL(f);
}

function saveProfile() {
    // Method spoofing — Laravel butuh `_method` di body POST. Pass via transform()
    // bukan via opsi visit (opsi visit tidak punya `_method`).
    profile
        .transform((data) => ({ ...data, _method: 'patch' }))
        .post(route('profile.update'), {
            forceFormData: true,
            onSuccess: () => profile.reset('avatar'),
        });
}

function savePassword() {
    password.patch(route('profile.password'), {
        onSuccess: () => password.reset(),
    });
}
</script>

<template>
    <Head title="Profil" />
    <AppLayout title="Profil Saya">
        <div class="max-w-3xl mx-auto space-y-5">
            <!-- Hero — solid royal blue (match card "Hi" di mockup) dgn bottom strip accent merah -->
            <div class="card overflow-hidden">
                <div class="p-6 bg-brand-800 text-white relative overflow-hidden">
                    <div class="absolute -top-16 -right-12 size-48 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="relative flex items-center gap-4">
                        <Avatar :name="user.name" :src="avatarPreview" size="xl" />
                        <div class="flex-1 min-w-0">
                            <p class="text-xl font-bold truncate">{{ user.name }}</p>
                            <p class="text-sm text-brand-200 truncate">{{ user.email }}</p>
                            <span class="inline-block mt-1.5 px-2.5 py-0.5 bg-accent-600 text-white text-[10px] uppercase tracking-wider font-semibold rounded-full shadow-soft">
                                {{ user.is_super_admin ? 'Super Admin' : 'Karyawan' }}
                            </span>
                        </div>
                    </div>
                </div>
                <!-- Accent strip merah tipis — branding MovadOne -->
                <div class="h-1 bg-accent-600"></div>
            </div>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-brand-700 text-white rounded-xl grid place-items-center shadow-soft"><UserCircleIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">Informasi Profil</h2>
                        <p class="text-xs text-slate-500">Update data diri & preferensi notifikasi.</p>
                    </div>
                </div>

                <form @submit.prevent="saveProfile" class="space-y-4">
                    <div class="flex items-center gap-4">
                        <Avatar :name="user.name" :src="avatarPreview" size="xl" />
                        <label class="btn-secondary cursor-pointer text-sm">
                            <CameraIcon class="size-4" /> Ganti foto
                            <input type="file" accept="image/*" class="hidden" @change="pickAvatar" />
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Nama</label>
                            <input v-model="profile.name" class="input" />
                            <InputError :message="profile.errors.name" />
                        </div>
                        <div>
                            <label class="label">Email</label>
                            <input v-model="profile.email" type="email" class="input" />
                            <InputError :message="profile.errors.email" />
                        </div>
                        <div>
                            <label class="label">No. Telepon</label>
                            <input v-model="profile.phone" class="input" />
                            <InputError :message="profile.errors.phone" />
                        </div>
                        <div>
                            <label class="label">NIK / ID Karyawan</label>
                            <input v-model="profile.nik" class="input" />
                            <InputError :message="profile.errors.nik" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input v-model="profile.notify_email" type="checkbox" class="size-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" />
                        Kirim notifikasi via email
                    </label>

                    <button :disabled="profile.processing" class="btn-primary">
                        {{ profile.processing ? 'Menyimpan...' : 'Simpan profil' }}
                    </button>
                </form>
            </div>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-accent-600 text-white rounded-xl grid place-items-center shadow-soft"><KeyIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">Ganti Password</h2>
                        <p class="text-xs text-slate-500">Minimum 8 karakter.</p>
                    </div>
                </div>

                <form @submit.prevent="savePassword" class="space-y-4 max-w-md">
                    <div>
                        <label class="label">Password saat ini</label>
                        <PasswordInput v-model="password.current_password" autocomplete="current-password" :show-lock-icon="false" />
                        <InputError :message="password.errors.current_password" />
                    </div>
                    <div>
                        <label class="label">Password baru</label>
                        <PasswordInput v-model="password.password" autocomplete="new-password" :show-lock-icon="false" />
                        <InputError :message="password.errors.password" />
                    </div>
                    <div>
                        <label class="label">Konfirmasi password baru</label>
                        <PasswordInput v-model="password.password_confirmation" autocomplete="new-password" :show-lock-icon="false" />
                    </div>

                    <button :disabled="password.processing" class="btn-primary">
                        {{ password.processing ? 'Menyimpan...' : 'Update password' }}
                    </button>
                </form>
            </div>

            <!-- Log Out — accent red outline sesuai mockup -->
            <button @click="logout" class="btn-danger-outline w-full font-semibold">
                <ArrowLeftOnRectangleIcon class="size-5" /> Log Out
            </button>
        </div>
    </AppLayout>
</template>
