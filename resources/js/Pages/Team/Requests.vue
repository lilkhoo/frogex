<script setup>
import { ref } from 'vue';
import { useForm, Link, Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import {
    InboxStackIcon, CheckCircleIcon, XCircleIcon, CalendarDaysIcon,
    DocumentIcon, ArrowTopRightOnSquareIcon, FunnelIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    requests: Object, // paginator
    filters: Object,
});

const statuses = ['pending', 'approved', 'rejected', 'all'];
const typeLabels = { correction: 'Koreksi Presensi', sick: 'Sakit', leave: 'Izin / Cuti' };

const rejectingId = ref(null);
const noteForms = ref({});

function setStatus(s) {
    router.get(route('team.requests'), { status: s }, { preserveScroll: true });
}

function getForm(id) {
    if (!noteForms.value[id]) noteForms.value[id] = useForm({ reviewer_note: '' });
    return noteForms.value[id];
}

function approve(req) {
    const f = getForm(req.id);
    f.patch(route('team.requests.approve', req.id), { preserveScroll: true });
}
function startReject(id) { rejectingId.value = id; }
function cancelReject() { rejectingId.value = null; }
function doReject(req) {
    const f = getForm(req.id);
    f.patch(route('team.requests.reject', req.id), {
        preserveScroll: true,
        onSuccess: () => { rejectingId.value = null; },
    });
}

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
const fmtIDDateTime = (s) => s ? new Date(s).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
const isImage = (mime) => mime?.startsWith('image/');
</script>

<template>
    <Head title="Pengajuan Tim" />
    <AppLayout title="Pengajuan Tim">
        <!-- Filter chips -->
        <div class="card p-3 mb-5 flex flex-wrap items-center gap-2">
            <FunnelIcon class="size-4 text-slate-400" />
            <button v-for="s in statuses" :key="s" @click="setStatus(s)"
                :class="['px-3 py-1.5 rounded-full text-xs font-medium capitalize border',
                    filters.status === s ? 'bg-brand-700 text-white border-brand-700' : 'bg-white border-slate-200 text-slate-600 hover:border-brand-300']">
                {{ s === 'all' ? 'Semua' : s }}
            </button>
            <Link :href="route('team.summary')" class="btn-ghost text-xs ml-auto">← Kembali ke Tim Saya</Link>
        </div>

        <EmptyState v-if="!requests.data?.length" title="Tidak ada pengajuan" :description="`Status: ${filters.status}`" />

        <div v-else class="space-y-3">
            <div v-for="req in requests.data" :key="req.id" class="card p-5">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex items-center gap-3 min-w-[200px]">
                        <Avatar :name="req.user.name" :src="req.user.avatar_path ? `/storage/${req.user.avatar_path}` : null" size="md" />
                        <div>
                            <p class="font-semibold text-slate-800">{{ req.user.name }}</p>
                            <p class="text-xs text-slate-500">NIK: {{ req.user.nik ?? '—' }}</p>
                            <p class="text-xs text-slate-400 mt-0.5">{{ req.project?.name }}</p>
                        </div>
                    </div>

                    <div class="flex-1 min-w-[260px]">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <StatusBadge :status="req.status" type="request" />
                            <span class="text-sm font-medium text-slate-800 capitalize">{{ typeLabels[req.type] }}</span>
                            <span class="text-xs text-slate-500 flex items-center gap-1"><CalendarDaysIcon class="size-3" /> {{ fmtIDDate(req.target_date) }}</span>
                        </div>
                        <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-xl p-3">{{ req.reason }}</p>

                        <div v-if="req.files?.length" class="mt-2 flex flex-wrap gap-2">
                            <a v-for="f in req.files" :key="f.id" :href="f.url" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs hover:bg-brand-50">
                                <ArrowTopRightOnSquareIcon v-if="f.is_link" class="size-3.5 text-sky-600" />
                                <DocumentIcon v-else class="size-3.5 text-rose-600" />
                                {{ f.display_name }}
                            </a>
                        </div>

                        <p v-if="req.status !== 'pending' && req.reviewer" class="text-xs text-slate-500 mt-2">
                            <span v-if="req.status === 'approved'">Disetujui</span><span v-else>Ditolak</span>
                            oleh {{ req.reviewer.name }} pada {{ fmtIDDateTime(req.reviewed_at) }}
                            <br v-if="req.reviewer_note" /><i v-if="req.reviewer_note">"{{ req.reviewer_note }}"</i>
                        </p>
                    </div>

                    <div v-if="req.status === 'pending'" class="min-w-[200px]">
                        <div v-if="rejectingId !== req.id" class="space-y-2">
                            <button @click="approve(req)" class="btn-primary bg-emerald-600 hover:bg-emerald-700 w-full text-sm">
                                <CheckCircleIcon class="size-4" /> Setujui
                            </button>
                            <button @click="startReject(req.id)" class="btn-danger w-full text-sm">
                                <XCircleIcon class="size-4" /> Tolak
                            </button>
                        </div>
                        <div v-else class="space-y-2">
                            <textarea v-model="getForm(req.id).reviewer_note" rows="2" class="input text-sm" placeholder="Alasan penolakan (wajib)"></textarea>
                            <InputError :message="getForm(req.id).errors.reviewer_note" />
                            <div class="flex gap-1.5">
                                <button @click="doReject(req)" :disabled="getForm(req.id).processing" class="btn-danger text-xs flex-1">
                                    Konfirmasi tolak
                                </button>
                                <button @click="cancelReject" class="btn-ghost text-xs">Batal</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination links -->
            <div v-if="requests.links?.length > 3" class="flex flex-wrap gap-1 justify-center mt-4">
                <Link v-for="(l, i) in requests.links" :key="i" :href="l.url ?? '#'"
                    :class="['px-3 py-1.5 rounded-lg text-xs border',
                        l.active ? 'bg-brand-700 text-white border-brand-700' : (l.url ? 'bg-white border-slate-200 text-slate-600 hover:border-brand-300' : 'bg-slate-50 border-slate-100 text-slate-300 pointer-events-none')]"
                    v-html="l.label" />
            </div>
        </div>
    </AppLayout>
</template>
