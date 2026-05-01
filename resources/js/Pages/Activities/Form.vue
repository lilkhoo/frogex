<script setup>
import { useForm, Link, Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import { ArrowLeftIcon, ClipboardDocumentListIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    mode: String,
    activity: Object,
    members: Array,
});

const page = usePage();
const project = page.props.projectContext.current;

const form = useForm({
    title:       props.activity?.title ?? '',
    description: props.activity?.description ?? '',
    target_date: props.activity?.target_date ?? new Date().toISOString().slice(0, 10),
    assigned_to: props.activity?.assigned_to ?? '',
});

function submit() {
    if (props.mode === 'create') {
        form.post(route('activities.store', project.id));
    } else {
        form.patch(route('activities.update', [project.id, props.activity.id]));
    }
}
</script>

<template>
    <Head :title="mode === 'create' ? 'Aktivitas Baru' : 'Edit Aktivitas'" />
    <AppLayout :title="mode === 'create' ? 'Aktivitas Baru' : 'Edit Aktivitas'">
        <div class="max-w-2xl mx-auto">
            <Link :href="route('activities.index', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Kembali ke daftar
            </Link>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-brand-50 text-brand-700 rounded-xl grid place-items-center"><ClipboardDocumentListIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">{{ mode === 'create' ? 'Aktivitas Baru' : 'Edit Aktivitas' }}</h2>
                        <p class="text-xs text-slate-500">Isi informasi aktivitas yang akan dikerjakan.</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="label">Judul aktivitas</label>
                        <input v-model="form.title" class="input" placeholder="Contoh: Membuat laporan harian" />
                        <InputError :message="form.errors.title" />
                    </div>
                    <div>
                        <label class="label">Deskripsi (opsional)</label>
                        <textarea v-model="form.description" rows="4" class="input" placeholder="Detail pekerjaan yang harus dilakukan..."></textarea>
                        <InputError :message="form.errors.description" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Tenggat (target tanggal)</label>
                            <input v-model="form.target_date" type="date" class="input" />
                            <InputError :message="form.errors.target_date" />
                        </div>
                        <div>
                            <label class="label">Penanggung jawab</label>
                            <select v-model="form.assigned_to" class="input">
                                <option value="">— Tidak ditugaskan —</option>
                                <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                            </select>
                            <InputError :message="form.errors.assigned_to" />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" :disabled="form.processing" class="btn-primary">
                            {{ form.processing ? 'Menyimpan...' : (mode === 'create' ? 'Simpan Aktivitas' : 'Perbarui') }}
                        </button>
                        <Link :href="route('activities.index', project.id)" class="btn-ghost">Batal</Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
