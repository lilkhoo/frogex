<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import { ArrowLeftIcon, BriefcaseIcon, MapPinIcon } from '@heroicons/vue/24/outline';

const props = defineProps({ mode: String, project: Object });

const form = useForm({
    name:        props.project?.name ?? '',
    description: props.project?.description ?? '',
    address:     props.project?.address ?? '',
    latitude:    props.project?.latitude ?? '',
    longitude:   props.project?.longitude ?? '',
    radius_m:    props.project?.radius_m ?? 150,
    work_start:  (props.project?.work_start ?? '08:00').slice(0,5),
    work_end:    (props.project?.work_end ?? '17:00').slice(0,5),
    start_date:  props.project?.start_date ?? '',
    end_date:    props.project?.end_date ?? '',
    status:      props.project?.status ?? 'active',
});

function submit() {
    if (props.mode === 'create') form.post(route('admin.projects.store'));
    else                          form.patch(route('admin.projects.update', props.project.id));
}

function pickLocation() {
    if (!navigator.geolocation) return alert('Geolocation tidak didukung browser ini.');
    navigator.geolocation.getCurrentPosition((pos) => {
        form.latitude  = pos.coords.latitude.toFixed(7);
        form.longitude = pos.coords.longitude.toFixed(7);
    }, (err) => alert('Gagal: ' + err.message));
}
</script>

<template>
    <Head :title="mode === 'create' ? 'Proyek Baru' : 'Edit Proyek'" />
    <AppLayout :title="mode === 'create' ? 'Proyek Baru' : 'Edit Proyek'">
        <div class="max-w-3xl mx-auto">
            <Link :href="route('admin.projects.index')" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Daftar proyek
            </Link>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-brand-50 text-brand-700 rounded-xl grid place-items-center"><BriefcaseIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">{{ mode === 'create' ? 'Proyek Baru' : 'Edit Proyek' }}</h2>
                        <p class="text-xs text-slate-500">Lengkapi informasi & lokasi proyek.</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="label">Nama proyek</label>
                        <input v-model="form.name" class="input" placeholder="Contoh: Renovasi Kantor Pusat" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <label class="label">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="input"></textarea>
                        <InputError :message="form.errors.description" />
                    </div>
                    <div>
                        <label class="label">Alamat lokasi</label>
                        <input v-model="form.address" class="input" />
                        <InputError :message="form.errors.address" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="label">Latitude</label>
                            <input v-model="form.latitude" class="input font-mono text-xs" placeholder="-6.1234567" />
                            <InputError :message="form.errors.latitude" />
                        </div>
                        <div>
                            <label class="label">Longitude</label>
                            <input v-model="form.longitude" class="input font-mono text-xs" placeholder="106.1234567" />
                            <InputError :message="form.errors.longitude" />
                        </div>
                        <div>
                            <label class="label">Radius (m)</label>
                            <input v-model.number="form.radius_m" type="number" min="25" max="5000" class="input" />
                            <InputError :message="form.errors.radius_m" />
                        </div>
                    </div>
                    <button type="button" @click="pickLocation" class="btn-secondary text-xs">
                        <MapPinIcon class="size-4" /> Pakai lokasi saya saat ini
                    </button>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Jam kerja mulai</label>
                            <input v-model="form.work_start" type="time" class="input" />
                            <InputError :message="form.errors.work_start" />
                        </div>
                        <div>
                            <label class="label">Jam kerja selesai</label>
                            <input v-model="form.work_end" type="time" class="input" />
                            <InputError :message="form.errors.work_end" />
                        </div>
                        <div>
                            <label class="label">Tanggal mulai</label>
                            <input v-model="form.start_date" type="date" class="input" />
                        </div>
                        <div>
                            <label class="label">Tanggal selesai</label>
                            <input v-model="form.end_date" type="date" class="input" />
                            <InputError :message="form.errors.end_date" />
                        </div>
                    </div>
                    <div>
                        <label class="label">Status</label>
                        <select v-model="form.status" class="input max-w-xs">
                            <option value="active">Aktif</option>
                            <option value="paused">Ditunda</option>
                            <option value="finished">Selesai</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" :disabled="form.processing" class="btn-primary">
                            {{ form.processing ? 'Menyimpan...' : (mode === 'create' ? 'Simpan' : 'Perbarui') }}
                        </button>
                        <Link :href="route('admin.projects.index')" class="btn-ghost">Batal</Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
