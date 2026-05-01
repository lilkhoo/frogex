<script setup>
import { computed } from 'vue';
import { useForm, Link, Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import { ArrowLeftIcon, InboxStackIcon, DocumentArrowUpIcon } from '@heroicons/vue/24/outline';

const page = usePage();
const project = page.props.projectContext.current;

const form = useForm({
    type: 'correction',
    target_date: new Date().toISOString().slice(0, 10),
    correction_check_in: '',
    correction_check_out: '',
    reason: '',
    files: [],
});

const isCorrection = computed(() => form.type === 'correction');
const isSick       = computed(() => form.type === 'sick');

function pickFiles(e) { form.files = Array.from(e.target.files); }

function submit() {
    form.post(route('requests.store', project.id), { forceFormData: true });
}

const types = [
    { v: 'correction', l: 'Koreksi Presensi', desc: 'Lupa check-in/out atau perlu koreksi jam' },
    { v: 'sick', l: 'Sakit', desc: 'Tidak masuk karena sakit (wajib surat dokter)' },
    { v: 'leave', l: 'Izin / Cuti', desc: 'Acara keluarga, urusan pribadi, dll' },
];
</script>

<template>
    <Head title="Pengajuan Baru" />
    <AppLayout title="Pengajuan Baru">
        <div class="max-w-2xl mx-auto">
            <Link :href="route('requests.index', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Daftar pengajuan
            </Link>

            <div class="card p-5 sm:p-7">
                <div class="flex items-center gap-3 mb-5">
                    <div class="size-10 bg-brand-50 text-brand-700 rounded-xl grid place-items-center"><InboxStackIcon class="size-5" /></div>
                    <div>
                        <h2 class="font-semibold text-slate-800">Pengajuan Baru</h2>
                        <p class="text-xs text-slate-500">Pilih tipe & isi detail pengajuan.</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Type selector -->
                    <div>
                        <label class="label">Tipe pengajuan</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <button v-for="t in types" :key="t.v" type="button" @click="form.type = t.v"
                                :class="['p-3 rounded-xl border text-left transition',
                                    form.type === t.v ? 'border-brand-700 bg-brand-50' : 'border-slate-200 hover:border-brand-300']">
                                <p class="text-sm font-semibold text-slate-800">{{ t.l }}</p>
                                <p class="text-xs text-slate-500 mt-1">{{ t.desc }}</p>
                            </button>
                        </div>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div>
                        <label class="label">Tanggal yang dikoreksi / izinkan</label>
                        <input v-model="form.target_date" type="date" class="input" />
                        <p class="text-xs text-slate-500 mt-1">Maksimal 7 hari ke belakang dan 30 hari ke depan.</p>
                        <InputError :message="form.errors.target_date" />
                    </div>

                    <!-- Correction-specific -->
                    <div v-if="isCorrection" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Jam check-in (koreksi)</label>
                            <input v-model="form.correction_check_in" type="time" class="input" />
                            <InputError :message="form.errors.correction_check_in" />
                        </div>
                        <div>
                            <label class="label">Jam check-out (opsional)</label>
                            <input v-model="form.correction_check_out" type="time" class="input" />
                            <InputError :message="form.errors.correction_check_out" />
                        </div>
                    </div>

                    <div>
                        <label class="label">Alasan</label>
                        <textarea v-model="form.reason" rows="3" class="input" placeholder="Jelaskan alasan pengajuan..."></textarea>
                        <InputError :message="form.errors.reason" />
                    </div>

                    <div>
                        <label class="label">
                            Dokumen pendukung
                            <span v-if="isSick" class="text-rose-600 font-semibold ml-1">(WAJIB)</span>
                            <span v-else class="text-slate-400 ml-1">(opsional)</span>
                        </label>
                        <div class="rounded-xl border-2 border-dashed border-slate-200 p-4 hover:border-brand-300 transition">
                            <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf" @change="pickFiles"
                                class="text-sm w-full file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-brand-700 file:text-white file:font-medium hover:file:bg-brand-800" />
                            <p class="text-xs text-slate-500 mt-2 flex items-center gap-1.5">
                                <DocumentArrowUpIcon class="size-3.5" />
                                JPG/PNG/PDF maks 10MB, hingga 5 file.
                            </p>
                        </div>
                        <p v-if="form.files?.length" class="text-xs text-slate-600 mt-2">{{ form.files.length }} file siap diunggah.</p>
                        <InputError :message="form.errors.files" />
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" :disabled="form.processing" class="btn-primary">
                            {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan' }}
                        </button>
                        <Link :href="route('requests.index', project.id)" class="btn-ghost">Batal</Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
