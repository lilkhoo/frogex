<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import InputError from '@/Components/InputError.vue';
import EmptyState from '@/Components/EmptyState.vue';
import {
    ArrowLeftIcon, CalendarDaysIcon, UserIcon, DocumentArrowUpIcon, TrashIcon,
    DocumentIcon, PhotoIcon, ClockIcon, ArrowPathIcon, LinkIcon, ArrowTopRightOnSquareIcon,
    CheckCircleIcon, PlusIcon, PencilSquareIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    activity: Object,
    members: Array,
});

const page = usePage();
const project = computed(() => page.props.projectContext.current);
const me = computed(() => page.props.auth.user);
const role = computed(() => page.props.projectContext.effectiveRole);

const isCompleted = computed(() => props.activity.status === 'completed');
const canEdit = computed(() => !isCompleted.value && (
    props.activity.created_by === me.value.id ||
    props.activity.assigned_to === me.value.id ||
    ['supervisor', 'admin_proyek', 'super_admin'].includes(role.value)
));

/* === Subtask checklist (pengganti slider progress) === */
const tasks = computed(() => props.activity.tasks ?? []);
const totalTasks = computed(() => tasks.value.length);
const doneTasks  = computed(() => tasks.value.filter(t => t.is_done).length);
const hasAttachment = computed(() => (props.activity.files ?? []).length > 0);

/* Subtask ini, kalau dicentang, akan membuat aktivitas 100% selesai?
 * Dipakai untuk gating attachment-required. */
function wouldCompleteOnCheck(task) {
    if (task.is_done) return false;
    return doneTasks.value === totalTasks.value - 1;
}
function isBlockedByAttachmentRule(task) {
    return wouldCompleteOnCheck(task) && !hasAttachment.value;
}

const newTaskForm = useForm({ title: '' });
function addTask() {
    if (!newTaskForm.title.trim()) return;
    newTaskForm.post(route('activities.tasks.store', [project.value.id, props.activity.id]), {
        preserveScroll: true,
        onSuccess: () => { newTaskForm.reset(); },
    });
}

const togglingTaskId = ref(null);
function toggleTask(task) {
    // Guard client-side: subtask terakhir butuh attachment dulu
    if (isBlockedByAttachmentRule(task)) {
        alert('Aktivitas hanya bisa diselesaikan setelah ada minimal 1 attachment dokumentasi.\n\nUnggah file atau paste link dokumentasi dulu, baru centang subtask terakhir.');
        return;
    }
    if (isCompleted.value && task.is_done) {
        if (!confirm('Aktivitas akan terbuka kembali jika subtask ini dibuka. Lanjutkan?')) return;
    }
    togglingTaskId.value = task.id;
    router.patch(route('activities.tasks.toggle', [project.value.id, props.activity.id, task.id]), {}, {
        preserveScroll: true,
        onFinish: () => { togglingTaskId.value = null; },
    });
}

function deleteTask(task) {
    if (!confirm(`Hapus subtask "${task.title}"?`)) return;
    router.delete(route('activities.tasks.destroy', [project.value.id, props.activity.id, task.id]), {
        preserveScroll: true,
    });
}

const editingTaskId = ref(null);
const editTaskTitle = ref('');
function startEditTask(task) {
    editingTaskId.value = task.id;
    editTaskTitle.value = task.title;
}
function cancelEditTask() { editingTaskId.value = null; }
function saveEditTask(task) {
    const title = editTaskTitle.value.trim();
    if (!title || title === task.title) { editingTaskId.value = null; return; }
    router.patch(route('activities.tasks.update', [project.value.id, props.activity.id, task.id]),
        { title },
        { preserveScroll: true, onSuccess: () => { editingTaskId.value = null; } }
    );
}

/* Upload form */
const uploadForm = useForm({ file: null, note: '' });
const fileInput = ref(null);

function pickFile(e) { uploadForm.file = e.target.files[0] ?? null; }

function submitUpload() {
    uploadForm.post(route('activities.files.store', [project.value.id, props.activity.id]), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            uploadForm.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

/* BRD FR-004: Link attachment */
const features = computed(() => page.props.features || {});
const attachTab = ref('file');  // 'file' | 'link'
const linkForm = useForm({ url: '', label: '', note: '' });
function submitLink() {
    linkForm.post(route('activities.links.store', [project.value.id, props.activity.id]), {
        preserveScroll: true,
        onSuccess: () => { linkForm.reset(); },
    });
}

function deleteFile(file) {
    const name = file.display_name || file.original_name || 'attachment';
    if (!confirm(`Hapus "${name}"?`)) return;
    router.delete(route('activities.files.destroy', [project.value.id, props.activity.id, file.id]), {
        preserveScroll: true,
    });
}

/* Edit form */
const editing = ref(false);
const editForm = useForm({
    title: props.activity.title,
    description: props.activity.description ?? '',
    target_date: props.activity.target_date,
    assigned_to: props.activity.assigned_to ?? '',
});

function saveEdit() {
    editForm.patch(route('activities.update', [project.value.id, props.activity.id]), {
        preserveScroll: true,
        onSuccess: () => editing.value = false,
    });
}

const isImage = (mime) => mime?.startsWith('image/');
const fmtIDDateTime = (s) => s ? new Date(s).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
const fmtSize = (b) => b < 1024 ? `${b} B` : b < 1048576 ? `${(b/1024).toFixed(1)} KB` : `${(b/1048576).toFixed(1)} MB`;

const actionLabel = (action) => ({
    created: 'Aktivitas dibuat',
    updated: 'Diperbarui',
    status_changed: 'Status berubah',
    progress_updated: 'Progres diperbarui',
    attachment_added: 'Dokumen ditambahkan',
    attachment_removed: 'Dokumen dihapus',
    completed: 'Diselesaikan',
    delayed_flag: 'Ditandai terlambat',
    task_added: 'Subtask ditambahkan',
    task_renamed: 'Subtask diubah',
    task_completed: 'Subtask diselesaikan',
    task_reopened: 'Subtask dibuka kembali',
    task_removed: 'Subtask dihapus',
}[action] ?? action);
</script>

<template>
    <Head :title="activity.title" />
    <AppLayout :title="activity.title">
        <Link :href="route('activities.index', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
            <ArrowLeftIcon class="size-4" /> Daftar aktivitas
        </Link>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Main col -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Header card -->
                <div class="card p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <StatusBadge :status="activity.status" type="activity" />
                            <h1 v-if="!editing" class="text-xl sm:text-2xl font-bold text-slate-800 mt-2">{{ activity.title }}</h1>
                            <input v-else v-model="editForm.title" class="input mt-2" />
                            <InputError v-if="editing" :message="editForm.errors.title" />
                        </div>
                        <button v-if="canEdit && !editing" @click="editing = true" class="btn-secondary text-xs">Edit</button>
                    </div>

                    <p v-if="!editing && activity.description" class="text-sm text-slate-600 mt-3 whitespace-pre-line">{{ activity.description }}</p>
                    <div v-else-if="editing" class="mt-3">
                        <textarea v-model="editForm.description" rows="4" class="input" placeholder="Deskripsi..."></textarea>
                    </div>

                    <div v-if="editing" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Tenggat</label>
                            <input v-model="editForm.target_date" type="date" class="input" />
                        </div>
                        <div>
                            <label class="label">Penanggung jawab</label>
                            <select v-model="editForm.assigned_to" class="input">
                                <option value="">— Tidak ditugaskan —</option>
                                <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="editing" class="mt-3 flex gap-2">
                        <button @click="saveEdit" :disabled="editForm.processing" class="btn-primary text-sm">Simpan</button>
                        <button @click="editing = false" class="btn-ghost text-sm">Batal</button>
                    </div>

                    <div v-if="!editing" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-5 text-sm">
                        <div class="flex items-center gap-2 text-slate-600">
                            <CalendarDaysIcon class="size-4 text-brand-700" />
                            Tenggat: <b class="text-slate-800">{{ fmtIDDate(activity.target_date) }}</b>
                        </div>
                        <div class="flex items-center gap-2 text-slate-600">
                            <UserIcon class="size-4 text-brand-700" />
                            <span>PJ:</span>
                            <span v-if="activity.assignee" class="flex items-center gap-1.5 font-medium text-slate-800">
                                <Avatar :name="activity.assignee.name" :src="activity.assignee.avatar_url" size="sm" /> {{ activity.assignee.name }}
                            </span>
                            <span v-else class="text-slate-400">Tidak ditugaskan</span>
                        </div>
                    </div>
                </div>

                <!-- Progress berbasis Subtask Checklist -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800">Progres Pekerjaan</h3>
                        <span class="text-xs text-slate-500">
                            <b>{{ activity.progress }}%</b>
                            <span v-if="totalTasks > 0"> · {{ doneTasks }}/{{ totalTasks }} subtask</span>
                            <span v-else class="text-amber-600"> · belum ada subtask</span>
                        </span>
                    </div>
                    <div class="card-body space-y-4">
                        <!-- Progress bar (derivasi otomatis) -->
                        <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full transition-all"
                                :class="isCompleted ? 'bg-emerald-500' : activity.status === 'delayed' ? 'bg-rose-500' : 'bg-brand-600'"
                                :style="`width:${activity.progress}%`"></div>
                        </div>

                        <!-- Empty state: belum ada subtask -->
                        <div v-if="totalTasks === 0" class="text-center bg-slate-50 rounded-xl p-4">
                            <p class="text-sm font-medium text-slate-800">Belum ada subtask</p>
                            <p class="text-xs text-slate-500 mt-1">Tambahkan subtask agar progres aktivitas terhitung otomatis dari checklist.</p>
                        </div>

                        <!-- Checklist subtask -->
                        <ul v-else class="space-y-1.5">
                            <li v-for="t in tasks" :key="t.id"
                                class="group flex items-start gap-2 rounded-xl px-2.5 py-2 hover:bg-slate-50 transition">
                                <button type="button"
                                    @click="canEdit && toggleTask(t)"
                                    :disabled="!canEdit || togglingTaskId === t.id"
                                    :title="isBlockedByAttachmentRule(t) ? 'Upload attachment dulu untuk bisa centang subtask terakhir' : ''"
                                    :class="['mt-0.5 size-5 rounded-md border-2 grid place-items-center shrink-0 transition',
                                        t.is_done
                                            ? 'bg-emerald-500 border-emerald-500 text-white'
                                            : (isBlockedByAttachmentRule(t)
                                                ? 'bg-amber-50 border-amber-300'
                                                : 'bg-white border-slate-300 hover:border-brand-500'),
                                        canEdit ? 'cursor-pointer' : 'cursor-not-allowed opacity-60']">
                                    <CheckCircleIcon v-if="t.is_done" class="size-4" />
                                    <ArrowPathIcon v-else-if="togglingTaskId === t.id" class="size-3 animate-spin text-slate-400" />
                                    <span v-else-if="isBlockedByAttachmentRule(t)" class="text-amber-600 text-[10px]">🔒</span>
                                </button>

                                <!-- View mode -->
                                <div v-if="editingTaskId !== t.id" class="flex-1 min-w-0">
                                    <p :class="['text-sm', t.is_done ? 'line-through text-slate-400' : 'text-slate-800']">
                                        {{ t.title }}
                                    </p>
                                    <p v-if="t.is_done && t.completer" class="text-[10px] text-emerald-700 mt-0.5">
                                        ✓ {{ t.completer.name }} · {{ fmtIDDateTime(t.done_at) }}
                                    </p>
                                </div>

                                <!-- Edit mode -->
                                <div v-else class="flex-1 flex items-center gap-1.5">
                                    <input v-model="editTaskTitle" class="input text-sm py-1"
                                           @keyup.enter="saveEditTask(t)" @keyup.esc="cancelEditTask"
                                           autofocus />
                                    <button @click="saveEditTask(t)" type="button" class="btn-primary text-xs px-2 py-1">Simpan</button>
                                    <button @click="cancelEditTask" type="button" class="btn-ghost text-xs px-2 py-1">Batal</button>
                                </div>

                                <!-- Action buttons (only when editable) -->
                                <div v-if="canEdit && editingTaskId !== t.id" class="opacity-0 group-hover:opacity-100 transition flex items-center gap-0.5">
                                    <button @click="startEditTask(t)" type="button" class="size-7 grid place-items-center rounded-lg text-slate-500 hover:text-brand-700 hover:bg-white">
                                        <PencilSquareIcon class="size-3.5" />
                                    </button>
                                    <button @click="deleteTask(t)" type="button" class="size-7 grid place-items-center rounded-lg text-slate-500 hover:text-rose-600 hover:bg-white">
                                        <TrashIcon class="size-3.5" />
                                    </button>
                                </div>
                            </li>
                        </ul>

                        <!-- Add new task -->
                        <form v-if="canEdit && !isCompleted" @submit.prevent="addTask" class="flex gap-2 pt-1">
                            <input v-model="newTaskForm.title" type="text" class="input text-sm flex-1"
                                   placeholder="Tambah subtask baru, mis. 'Review desain awal'"
                                   maxlength="200" />
                            <button type="submit" :disabled="!newTaskForm.title.trim() || newTaskForm.processing"
                                    class="btn-primary text-sm whitespace-nowrap">
                                <PlusIcon class="size-4" />
                                {{ newTaskForm.processing ? 'Menambah...' : 'Tambah' }}
                            </button>
                        </form>
                        <InputError :message="newTaskForm.errors.title" />

                        <!-- Warning: butuh attachment untuk completion -->
                        <p v-if="totalTasks > 0 && doneTasks === totalTasks - 1 && !hasAttachment && !isCompleted"
                           class="text-xs text-amber-700 flex items-start gap-1.5 bg-amber-50 border border-amber-200 rounded-xl p-2.5">
                            <DocumentArrowUpIcon class="size-4 shrink-0 mt-0.5" />
                            Upload minimal 1 dokumentasi sebelum mencentang subtask terakhir untuk menyelesaikan aktivitas.
                        </p>

                        <div v-if="isCompleted" class="text-center text-sm text-emerald-700 bg-emerald-50 rounded-xl p-3 font-medium">
                            ✓ Aktivitas sudah selesai pada {{ fmtIDDateTime(activity.completed_at) }}
                        </div>
                    </div>
                </div>

                <!-- Attachments -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800">Dokumentasi ({{ activity.files?.length ?? 0 }})</h3>
                    </div>

                    <div v-if="!isCompleted" class="px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                        <!-- BRD FR-004: Tab File / Link -->
                        <div v-if="features.link_attachment" class="inline-flex bg-white border border-slate-200 rounded-xl p-1 mb-3">
                            <button @click="attachTab = 'file'" type="button"
                                :class="['px-3.5 py-1.5 text-xs rounded-lg font-medium flex items-center gap-1.5',
                                    attachTab === 'file' ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600']">
                                <DocumentArrowUpIcon class="size-3.5" /> Upload File
                            </button>
                            <button @click="attachTab = 'link'" type="button"
                                :class="['px-3.5 py-1.5 text-xs rounded-lg font-medium flex items-center gap-1.5',
                                    attachTab === 'link' ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600']">
                                <LinkIcon class="size-3.5" /> Paste Link
                            </button>
                        </div>

                        <div v-if="attachTab === 'file'">
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input ref="fileInput" type="file" @change="pickFile" accept=".jpg,.jpeg,.png,.pdf"
                                    class="text-sm flex-1 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-brand-700 file:text-white file:font-medium hover:file:bg-brand-800" />
                                <input v-model="uploadForm.note" type="text" class="input flex-1 text-sm" placeholder="Catatan (opsional)" />
                                <button @click="submitUpload" :disabled="!uploadForm.file || uploadForm.processing" class="btn-primary text-sm whitespace-nowrap">
                                    <DocumentArrowUpIcon class="size-4" />
                                    {{ uploadForm.processing ? 'Mengunggah...' : 'Unggah' }}
                                </button>
                            </div>
                            <InputError :message="uploadForm.errors.file" />
                            <p class="text-xs text-slate-500 mt-2">Format: JPG, PNG, PDF. Maks 10MB.</p>
                        </div>

                        <div v-else-if="attachTab === 'link' && features.link_attachment">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input v-model="linkForm.url" type="url" class="input text-sm" placeholder="https://drive.google.com/..." />
                                <input v-model="linkForm.label" type="text" class="input text-sm" placeholder="Label (opsional)" />
                            </div>
                            <input v-model="linkForm.note" type="text" class="input text-sm mt-2" placeholder="Catatan (opsional)" />
                            <InputError :message="linkForm.errors.url" />
                            <div class="mt-2 flex items-center gap-2">
                                <button @click="submitLink" :disabled="!linkForm.url || linkForm.processing" class="btn-primary text-sm">
                                    <LinkIcon class="size-4" />
                                    {{ linkForm.processing ? 'Menyimpan...' : 'Simpan Link' }}
                                </button>
                                <p class="text-xs text-slate-500">Wajib https://. Link akan dibuka di tab baru.</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="!activity.files?.length" class="py-6">
                        <EmptyState title="Belum ada dokumentasi" description="Unggah foto/PDF atau paste link cloud storage." />
                    </div>
                    <div v-else class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-4">
                        <div v-for="f in activity.files" :key="f.id" class="relative group">
                            <a :href="f.url" target="_blank" rel="noopener noreferrer" class="block aspect-square rounded-xl overflow-hidden bg-slate-100 border border-slate-200 hover:shadow-card transition">
                                <!-- Link tile -->
                                <div v-if="f.is_link" class="w-full h-full grid place-items-center text-sky-600 bg-sky-50">
                                    <div class="text-center p-2">
                                        <ArrowTopRightOnSquareIcon class="size-10 mx-auto" />
                                        <span class="text-[10px] uppercase font-medium block mt-1">Link</span>
                                    </div>
                                </div>
                                <!-- Image tile -->
                                <img v-else-if="isImage(f.mime)" :src="f.url" alt="" class="w-full h-full object-cover" />
                                <!-- PDF tile -->
                                <div v-else class="w-full h-full grid place-items-center text-rose-600 bg-rose-50">
                                    <div class="text-center"><DocumentIcon class="size-10 mx-auto" /><span class="text-xs uppercase font-medium block mt-1">PDF</span></div>
                                </div>
                            </a>
                            <button v-if="f.uploaded_by === me.id || ['supervisor','admin_proyek','super_admin'].includes(role)"
                                @click="deleteFile(f)"
                                class="absolute top-1.5 right-1.5 size-7 bg-white/90 backdrop-blur rounded-full grid place-items-center text-rose-600 opacity-0 group-hover:opacity-100 transition shadow">
                                <TrashIcon class="size-3.5" />
                            </button>
                            <p class="text-[11px] text-slate-600 mt-1 truncate">{{ f.display_name }}</p>
                            <p class="text-[10px] text-slate-400">
                                <span v-if="f.is_link">External link</span>
                                <span v-else-if="f.size_bytes">{{ fmtSize(f.size_bytes) }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Side col: timeline -->
            <div class="lg:col-span-1">
                <div class="card">
                    <div class="card-header"><h3 class="font-semibold text-slate-800 flex items-center gap-2"><ClockIcon class="size-4 text-brand-700" /> Audit Log</h3></div>
                    <div class="p-5">
                        <ol class="relative border-l border-slate-200 ml-2 space-y-4">
                            <li v-for="log in activity.logs" :key="log.id" class="ml-4">
                                <div class="absolute -left-1.5 size-3 rounded-full bg-brand-600 ring-2 ring-white"></div>
                                <p class="text-xs text-slate-400">{{ fmtIDDateTime(log.created_at) }}</p>
                                <p class="text-sm font-medium text-slate-800">{{ actionLabel(log.action) }}</p>
                                <p v-if="log.from_value || log.to_value" class="text-xs text-slate-600 mt-0.5">
                                    <span v-if="log.from_value">{{ log.from_value }} → </span>
                                    <b>{{ log.to_value }}</b>
                                </p>
                                <p v-if="log.note" class="text-xs text-slate-500 italic">"{{ log.note }}"</p>
                                <p v-if="log.user" class="text-xs text-slate-500 mt-0.5">oleh {{ log.user.name }}</p>
                            </li>
                            <li v-if="!activity.logs?.length" class="ml-4 text-sm text-slate-400">Belum ada riwayat.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
