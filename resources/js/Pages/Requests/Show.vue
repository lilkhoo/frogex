<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import InputError from '@/Components/InputError.vue';
import {
    ArrowLeftIcon, CalendarDaysIcon, DocumentIcon, CheckCircleIcon,
    XCircleIcon, UserCircleIcon, ChatBubbleBottomCenterTextIcon,
    ArrowTopRightOnSquareIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    request: Object,
    role: String,
});

const page = usePage();
const project = page.props.projectContext.current;

const isManager = ['supervisor', 'admin_proyek', 'super_admin'].includes(props.role);
const canApprove = computed(() => isManager && props.request.status === 'pending');

const showRejectForm = ref(false);

const approveForm = useForm({ reviewer_note: '' });
const rejectForm  = useForm({ reviewer_note: '' });

function approve() {
    approveForm.patch(route('requests.approve', [project.id, props.request.id]), { preserveScroll: true });
}
function reject() {
    rejectForm.patch(route('requests.reject', [project.id, props.request.id]), { preserveScroll: true });
}

const typeLabels = { correction: 'Koreksi Presensi', sick: 'Sakit', leave: 'Izin / Cuti' };
const isImage = (mime) => mime?.startsWith('image/');
const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '';
const fmtIDDateTime = (s) => s ? new Date(s).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
</script>

<template>
    <Head :title="`Pengajuan ${typeLabels[request.type]}`" />
    <AppLayout :title="`Pengajuan ${typeLabels[request.type]}`">
        <div class="max-w-3xl mx-auto">
            <Link :href="route('requests.index', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Daftar pengajuan
            </Link>

            <div class="card overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-slate-100">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <Avatar :name="request.user.name" :src="request.user.avatar_path ? `/storage/${request.user.avatar_path}` : null" size="lg" />
                            <div>
                                <p class="font-semibold text-slate-800">{{ request.user.name }}</p>
                                <p class="text-xs text-slate-500">NIK: {{ request.user.nik ?? '—' }}</p>
                            </div>
                        </div>
                        <StatusBadge :status="request.status" type="request" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="p-3 bg-brand-50 rounded-xl">
                            <p class="text-[10px] uppercase tracking-wider text-brand-700 font-semibold mb-1">Tipe</p>
                            <p class="font-semibold text-slate-800">{{ typeLabels[request.type] }}</p>
                        </div>
                        <div class="p-3 bg-brand-50 rounded-xl">
                            <p class="text-[10px] uppercase tracking-wider text-brand-700 font-semibold mb-1">Tanggal</p>
                            <p class="font-semibold text-slate-800 flex items-center gap-2"><CalendarDaysIcon class="size-4" /> {{ fmtIDDate(request.target_date) }}</p>
                        </div>
                        <div v-if="request.correction_check_in" class="p-3 bg-slate-50 rounded-xl">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Koreksi Check-in</p>
                            <p class="font-mono text-slate-800">{{ request.correction_check_in }}</p>
                        </div>
                        <div v-if="request.correction_check_out" class="p-3 bg-slate-50 rounded-xl">
                            <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1">Koreksi Check-out</p>
                            <p class="font-mono text-slate-800">{{ request.correction_check_out }}</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-1.5">Alasan</p>
                        <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-xl p-3">{{ request.reason }}</p>
                    </div>

                    <div v-if="request.files?.length" class="mt-4">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-2">Dokumen pendukung</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div v-for="f in request.files" :key="f.id" class="space-y-1">
                                <a :href="f.url" target="_blank" rel="noopener noreferrer"
                                    class="block aspect-square rounded-xl overflow-hidden bg-slate-100 border border-slate-200 hover:shadow-card transition">
                                    <div v-if="f.is_link" class="w-full h-full grid place-items-center text-sky-600 bg-sky-50">
                                        <div class="text-center p-2"><ArrowTopRightOnSquareIcon class="size-10 mx-auto" /><span class="text-[10px] uppercase font-medium block mt-1">Link</span></div>
                                    </div>
                                    <img v-else-if="isImage(f.mime)" :src="f.url" alt="" class="w-full h-full object-cover" />
                                    <div v-else class="w-full h-full grid place-items-center text-rose-600 bg-rose-50">
                                        <div class="text-center"><DocumentIcon class="size-10 mx-auto" /><span class="text-xs uppercase font-medium block mt-1">PDF</span></div>
                                    </div>
                                </a>
                                <p class="text-[11px] text-slate-600 truncate">{{ f.display_name }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviewer info / actions -->
                <div v-if="request.status === 'pending' && canApprove" class="p-5 sm:p-6 bg-amber-50/40">
                    <p class="text-sm font-semibold text-slate-800 mb-3">Tindakan</p>
                    <div v-if="!showRejectForm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <button @click="approve" :disabled="approveForm.processing" class="btn-primary bg-emerald-600 hover:bg-emerald-700">
                                <CheckCircleIcon class="size-4" /> {{ approveForm.processing ? 'Menyetujui...' : 'Setujui' }}
                            </button>
                            <button @click="showRejectForm = true" class="btn-danger">
                                <XCircleIcon class="size-4" /> Tolak
                            </button>
                        </div>
                    </div>
                    <div v-else class="space-y-3">
                        <div>
                            <label class="label">Alasan penolakan (wajib)</label>
                            <textarea v-model="rejectForm.reviewer_note" rows="3" class="input" placeholder="Jelaskan alasan penolakan agar pengaju bisa memperbaiki..."></textarea>
                            <InputError :message="rejectForm.errors.reviewer_note" />
                        </div>
                        <div class="flex gap-2">
                            <button @click="reject" :disabled="rejectForm.processing" class="btn-danger">
                                {{ rejectForm.processing ? 'Memproses...' : 'Konfirmasi tolak' }}
                            </button>
                            <button @click="showRejectForm = false" class="btn-ghost">Batal</button>
                        </div>
                    </div>
                </div>

                <div v-else-if="request.status !== 'pending'" class="p-5 sm:p-6 bg-slate-50">
                    <div class="flex items-start gap-3">
                        <div :class="['size-10 rounded-xl grid place-items-center shrink-0',
                            request.status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700']">
                            <CheckCircleIcon v-if="request.status === 'approved'" class="size-5" />
                            <XCircleIcon v-else class="size-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800">{{ request.status === 'approved' ? 'Disetujui' : 'Ditolak' }} oleh {{ request.reviewer?.name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ fmtIDDateTime(request.reviewed_at) }}</p>
                            <div v-if="request.reviewer_note" class="mt-2 p-2.5 bg-white rounded-xl border border-slate-200 text-sm text-slate-700 flex items-start gap-2">
                                <ChatBubbleBottomCenterTextIcon class="size-4 text-slate-400 shrink-0 mt-0.5" />
                                <span>{{ request.reviewer_note }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
