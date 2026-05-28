<script setup>
import { computed, ref } from 'vue';
import { useForm, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Avatar from '@/Components/Avatar.vue';
import AchievementDonut from '@/Components/AchievementDonut.vue';
import {
    CheckCircleIcon, PlusIcon, TrashIcon, PencilSquareIcon, XMarkIcon,
    UserIcon, UsersIcon, ClipboardDocumentListIcon, CalendarDaysIcon, ChartBarSquareIcon,
    PaperClipIcon, DocumentArrowUpIcon, LinkIcon, ArrowTopRightOnSquareIcon, PhotoIcon, DocumentIcon,
    ArrowDownTrayIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    project: Object,
    role: String,
    isManager: Boolean,
    date: String,
    is_today: Boolean,
    tasks: Array,
    personal: Object,
    team: Object,
    member_stats: Array,
    personal_trend: Array,
    team_trend: Array,
});

const page = usePage();
const ctxProject = computed(() => page.props.projectContext.current);

function changeDate(e) {
    router.get(route('daily-tasks.index', ctxProject.value.id), { date: e.target.value }, {
        preserveScroll: true, preserveState: false,
    });
}

const fmtIDDate = (s) => s ? new Date(s).toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric' }) : '';
const fmtBytes = (b) => {
    const n = Number(b || 0);
    if (n < 1024) return n + ' B';
    if (n < 1024 * 1024) return (n / 1024).toFixed(1) + ' KB';
    return (n / 1024 / 1024).toFixed(1) + ' MB';
};

/* ===== Add task ===== */
const newTask = useForm({ title: '', date: props.date });

function addTask() {
    if (!newTask.title.trim()) return;
    newTask.post(route('daily-tasks.store', ctxProject.value.id), {
        preserveScroll: true,
        onSuccess: () => { newTask.reset('title'); },
    });
}

/* ===== Edit / toggle / delete ===== */
const editingId = ref(null);
const editingTitle = ref('');

function startEdit(t) {
    if (!props.is_today) return;
    editingId.value = t.id;
    editingTitle.value = t.title;
}

function saveEdit(t) {
    const title = editingTitle.value.trim();
    if (!title || title === t.title) {
        cancelEdit();
        return;
    }
    router.patch(route('daily-tasks.update', [ctxProject.value.id, t.id]), { title }, {
        preserveScroll: true,
        onFinish: () => { cancelEdit(); },
    });
}

function cancelEdit() {
    editingId.value = null;
    editingTitle.value = '';
}

function toggleTask(t) {
    if (!props.is_today && !t.is_done) {
        if (!confirm('Tanggal sudah lampau. Yakin ingin ubah status task ini?')) return;
    }
    router.patch(route('daily-tasks.toggle', [ctxProject.value.id, t.id]), {}, {
        preserveScroll: true,
    });
}

function deleteTask(t) {
    if (!props.is_today) return;
    if (!confirm(`Hapus task "${t.title}"?`)) return;
    router.delete(route('daily-tasks.destroy', [ctxProject.value.id, t.id]), {
        preserveScroll: true,
    });
}

/* ===== Attachment: tampilan & ekspansi panel ===== */
const expandedId = ref(null);
const fileInputs = ref({});
function setFileInputRef(taskId) {
    return (el) => { if (el) fileInputs.value[taskId] = el; };
}
function toggleExpand(t) {
    expandedId.value = expandedId.value === t.id ? null : t.id;
}

const attachMode = ref({});       // taskId -> 'file' | 'link'
function setAttachMode(taskId, mode) {
    attachMode.value = { ...attachMode.value, [taskId]: mode };
}
function modeOf(taskId) { return attachMode.value[taskId] || 'file'; }

/* File upload per task */
const uploadForms = ref({});
function getUploadForm(taskId) {
    if (!uploadForms.value[taskId]) {
        uploadForms.value[taskId] = useForm({ file: null, note: '' });
    }
    return uploadForms.value[taskId];
}
function pickFile(taskId, e) {
    const f = getUploadForm(taskId);
    f.file = e.target.files[0] ?? null;
}
function submitUpload(t, inputEl) {
    const f = getUploadForm(t.id);
    if (!f.file) return;
    f.post(route('daily-tasks.files.store', [ctxProject.value.id, t.id]), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            f.reset();
            if (inputEl) inputEl.value = '';
        },
    });
}

/* Link form per task */
const linkForms = ref({});
function getLinkForm(taskId) {
    if (!linkForms.value[taskId]) {
        linkForms.value[taskId] = useForm({ url: '', label: '', note: '' });
    }
    return linkForms.value[taskId];
}
function submitLink(t) {
    const f = getLinkForm(t.id);
    f.post(route('daily-tasks.links.store', [ctxProject.value.id, t.id]), {
        preserveScroll: true,
        onSuccess: () => { f.reset(); },
    });
}

function deleteAttachment(t, file) {
    if (!confirm('Hapus attachment ini?')) return;
    router.delete(route('daily-tasks.files.destroy', [ctxProject.value.id, t.id, file.id]), {
        preserveScroll: true,
    });
}

function attachmentIcon(file) {
    if (file.is_link) return LinkIcon;
    if ((file.mime || '').startsWith('image/')) return PhotoIcon;
    return DocumentIcon;
}

const trendMax = computed(() => {
    const vals = [...(props.personal_trend ?? []), ...(props.team_trend ?? [])].map(r => r.total || 0);
    return Math.max(1, ...vals);
});

/* Export XLS — selalu pakai bulan dari tanggal yg sedang dilihat (props.date). */
const exportUrl = computed(() => {
    const u = new URL(route('export.daily-tasks', ctxProject.value.id), window.location.origin);
    const ym = (props.date ?? '').slice(0, 7);
    if (ym) u.searchParams.set('month', ym);
    return u.toString();
});
</script>

<template>
    <Head title="Task Harian" />
    <AppLayout title="Task Harian">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <p class="text-sm text-slate-500">Task personal Anda di proyek <b>{{ project.name }}</b></p>
                <p class="text-xs text-slate-400">{{ fmtIDDate(date) }} · {{ is_today ? 'Hari ini' : 'Riwayat' }}</p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs text-slate-500">Tanggal</label>
                <input type="date" :value="date" @change="changeDate" class="input text-sm w-44" />
                <a :href="exportUrl" class="btn-secondary text-sm"
                   :title="isManager ? 'Unduh tasklist seluruh tim untuk bulan ini' : 'Unduh tasklist Anda untuk bulan ini'">
                    <ArrowDownTrayIcon class="size-4" />
                    Export XLS
                </a>
            </div>
        </div>

        <!-- 2 donut + trends -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="card overflow-hidden">
                <p class="px-4 py-2 bg-header-blue text-white text-xs uppercase tracking-wider font-semibold flex items-center justify-center gap-1.5">
                    <UserIcon class="size-3.5" /> Task Pribadi
                </p>
                <div class="p-4 text-center">
                    <AchievementDonut :percent="personal.percent" :size="120" />
                    <p class="text-xs text-slate-600 mt-2"><b>{{ personal.done }}</b> / {{ personal.total }} selesai</p>
                </div>
            </div>

            <div class="card overflow-hidden">
                <p class="px-4 py-2 bg-header-purple text-white text-xs uppercase tracking-wider font-semibold flex items-center justify-center gap-1.5">
                    <UsersIcon class="size-3.5" /> Task Tim
                </p>
                <div class="p-4 text-center">
                    <AchievementDonut :percent="team.percent" :size="120" />
                    <p class="text-xs text-slate-600 mt-2"><b>{{ team.done }}</b> / {{ team.total }} selesai</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">{{ team.contributors }} dari {{ team.team_size }} karyawan input task</p>
                </div>
            </div>

            <div class="card p-4">
                <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold mb-2 flex items-center gap-1.5">
                    <CalendarDaysIcon class="size-3.5" /> Tren Pribadi 7 Hari
                </p>
                <div class="flex items-end gap-1 h-20">
                    <div v-for="d in personal_trend" :key="d.date" class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-slate-100 rounded-t overflow-hidden h-16 flex items-end">
                            <div :class="d.percent >= 100 && d.total > 0 ? 'bg-emerald-500' : 'bg-brand-600'"
                                 class="w-full" :style="`height:${(d.total/trendMax)*100}%`"
                                 :title="`${d.label}: ${d.done}/${d.total} (${d.percent}%)`"></div>
                        </div>
                        <p class="text-[9px] text-slate-500">{{ d.label }}</p>
                    </div>
                </div>
            </div>

            <div class="card p-4">
                <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold mb-2 flex items-center gap-1.5">
                    <ChartBarSquareIcon class="size-3.5" /> Tren Tim 7 Hari
                </p>
                <div class="flex items-end gap-1 h-20">
                    <div v-for="d in team_trend" :key="d.date" class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-slate-100 rounded-t overflow-hidden h-16 flex items-end">
                            <div :class="d.percent >= 100 && d.total > 0 ? 'bg-emerald-500' : 'bg-brand-600'"
                                 class="w-full" :style="`height:${(d.total/trendMax)*100}%`"
                                 :title="`${d.label}: ${d.done}/${d.total} (${d.percent}%)`"></div>
                        </div>
                        <p class="text-[9px] text-slate-500">{{ d.label }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- LEFT: list task pribadi -->
            <div class="lg:col-span-2 space-y-3">
                <div v-if="is_today" class="card p-4">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mb-2">Tambah Task</p>
                    <form @submit.prevent="addTask" class="flex flex-col sm:flex-row gap-2">
                        <input v-model="newTask.title" type="text" class="input flex-1" placeholder="Apa yang akan dikerjakan hari ini?" maxlength="200" />
                        <button :disabled="newTask.processing || !newTask.title.trim()" class="btn-primary">
                            <PlusIcon class="size-4" /> Tambah
                        </button>
                    </form>
                    <InputError :message="newTask.errors.title" />
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                            <ClipboardDocumentListIcon class="size-4 text-brand-700" />
                            Task Anda — {{ fmtIDDate(date) }}
                        </h3>
                        <span class="text-xs text-slate-500">{{ personal.done }}/{{ personal.total }} done</span>
                    </div>
                    <EmptyState v-if="!tasks?.length"
                        :title="is_today ? 'Mulai isi task hari ini' : 'Tidak ada task'"
                        :description="is_today ? 'Tambahkan task pertama menggunakan form di atas. Task akan ter-renew (kosong) tiap hari.' : 'Anda tidak punya task tercatat pada tanggal ini.'" />

                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="t in tasks" :key="t.id" class="px-5 py-3">
                            <div class="flex items-center gap-3 group">
                                <button @click="toggleTask(t)"
                                    :class="['size-6 rounded-md border-2 grid place-items-center shrink-0 transition',
                                        t.is_done ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300 hover:border-emerald-400']">
                                    <CheckCircleIcon v-if="t.is_done" class="size-4" />
                                </button>

                                <div class="flex-1 min-w-0">
                                    <template v-if="editingId === t.id">
                                        <input v-model="editingTitle" type="text" class="input text-sm"
                                               @keydown.enter="saveEdit(t)" @keydown.escape="cancelEdit"
                                               maxlength="200" autofocus />
                                    </template>
                                    <template v-else>
                                        <p :class="['text-sm truncate', t.is_done ? 'line-through text-slate-400' : 'text-slate-800']">{{ t.title }}</p>
                                        <p class="text-[10px] text-slate-400 flex items-center gap-2 mt-0.5">
                                            <span v-if="t.is_done && t.done_at">Selesai {{ new Date(t.done_at).toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'}) }}</span>
                                            <button type="button" @click="toggleExpand(t)"
                                                    class="inline-flex items-center gap-1 text-slate-500 hover:text-brand-700">
                                                <PaperClipIcon class="size-3" />
                                                {{ t.files?.length ?? 0 }} attachment
                                            </button>
                                        </p>
                                    </template>
                                </div>

                                <div v-if="is_today" class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition">
                                    <template v-if="editingId === t.id">
                                        <button @click="saveEdit(t)" class="btn-ghost text-xs text-emerald-700" title="Simpan">
                                            <CheckCircleIcon class="size-4" />
                                        </button>
                                        <button @click="cancelEdit" class="btn-ghost text-xs text-slate-500" title="Batal">
                                            <XMarkIcon class="size-4" />
                                        </button>
                                    </template>
                                    <template v-else>
                                        <button @click="toggleExpand(t)" class="btn-ghost text-xs text-slate-500" title="Attachment">
                                            <PaperClipIcon class="size-4" />
                                        </button>
                                        <button @click="startEdit(t)" class="btn-ghost text-xs text-slate-500" title="Edit judul">
                                            <PencilSquareIcon class="size-4" />
                                        </button>
                                        <button @click="deleteTask(t)" class="btn-ghost text-xs text-rose-600" title="Hapus task">
                                            <TrashIcon class="size-4" />
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Attachment panel (collapsible) -->
                            <div v-if="expandedId === t.id" class="mt-3 ml-9 space-y-3">
                                <!-- Daftar attachment -->
                                <ul v-if="t.files?.length" class="space-y-1.5">
                                    <li v-for="f in t.files" :key="f.id"
                                        class="flex items-center gap-2 bg-slate-50 rounded-lg px-3 py-2 text-sm">
                                        <component :is="attachmentIcon(f)" class="size-4 text-slate-500 shrink-0" />
                                        <a :href="f.url" target="_blank" rel="noopener"
                                           class="flex-1 min-w-0 text-slate-800 hover:text-brand-700 truncate">
                                            {{ f.display_name }}
                                            <span v-if="!f.is_link && f.size_bytes" class="text-[10px] text-slate-400 ml-1">({{ fmtBytes(f.size_bytes) }})</span>
                                            <ArrowTopRightOnSquareIcon class="inline size-3 ml-0.5 text-slate-400" />
                                        </a>
                                        <span v-if="f.note" class="text-[10px] text-slate-500 italic truncate max-w-[160px]">{{ f.note }}</span>
                                        <button v-if="is_today" @click="deleteAttachment(t, f)" class="btn-ghost text-xs text-rose-600" title="Hapus attachment">
                                            <XMarkIcon class="size-3.5" />
                                        </button>
                                    </li>
                                </ul>
                                <p v-else class="text-xs text-slate-400 italic">Belum ada attachment.</p>

                                <!-- Form add attachment (hanya hari ini) -->
                                <div v-if="is_today" class="bg-slate-50 rounded-xl p-3">
                                    <div class="inline-flex bg-white border border-slate-200 rounded-lg p-0.5 mb-2">
                                        <button @click="setAttachMode(t.id, 'file')" type="button"
                                            :class="['px-3 py-1 text-xs rounded font-medium flex items-center gap-1',
                                                modeOf(t.id) === 'file' ? 'bg-brand-700 text-white' : 'text-slate-600']">
                                            <DocumentArrowUpIcon class="size-3.5" /> File
                                        </button>
                                        <button @click="setAttachMode(t.id, 'link')" type="button"
                                            :class="['px-3 py-1 text-xs rounded font-medium flex items-center gap-1',
                                                modeOf(t.id) === 'link' ? 'bg-brand-700 text-white' : 'text-slate-600']">
                                            <LinkIcon class="size-3.5" /> Link
                                        </button>
                                    </div>

                                    <!-- File mode -->
                                    <div v-if="modeOf(t.id) === 'file'" class="space-y-2">
                                        <input :ref="setFileInputRef(t.id)" type="file"
                                               @change="pickFile(t.id, $event)"
                                               accept="image/*,.pdf,.doc,.docx,.xls,.xlsx"
                                               class="input text-sm" />
                                        <InputError :message="getUploadForm(t.id).errors.file" />
                                        <input v-model="getUploadForm(t.id).note" type="text" class="input text-sm" placeholder="Catatan (opsional)" maxlength="500" />
                                        <button @click="submitUpload(t, fileInputs[t.id] || null)"
                                                :disabled="!getUploadForm(t.id).file || getUploadForm(t.id).processing"
                                                class="btn-primary text-xs">
                                            <DocumentArrowUpIcon class="size-3.5" />
                                            {{ getUploadForm(t.id).processing ? 'Mengunggah...' : 'Upload File' }}
                                        </button>
                                        <p class="text-[10px] text-slate-500">Format: JPG/PNG/PDF/DOC/XLS, maks 10MB.</p>
                                    </div>

                                    <!-- Link mode -->
                                    <div v-else class="space-y-2">
                                        <input v-model="getLinkForm(t.id).url" type="url" class="input text-sm"
                                               placeholder="https://..." maxlength="2048" />
                                        <InputError :message="getLinkForm(t.id).errors.url" />
                                        <input v-model="getLinkForm(t.id).label" type="text" class="input text-sm"
                                               placeholder="Label (opsional)" maxlength="255" />
                                        <input v-model="getLinkForm(t.id).note" type="text" class="input text-sm"
                                               placeholder="Catatan (opsional)" maxlength="500" />
                                        <button @click="submitLink(t)"
                                                :disabled="!getLinkForm(t.id).url.trim() || getLinkForm(t.id).processing"
                                                class="btn-primary text-xs">
                                            <LinkIcon class="size-3.5" />
                                            {{ getLinkForm(t.id).processing ? 'Menyimpan...' : 'Tambah Link' }}
                                        </button>
                                        <p class="text-[10px] text-slate-500">URL wajib https://.</p>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- RIGHT: per-anggota tim -->
            <div class="lg:col-span-1">
                <div class="card sticky top-20">
                    <div class="card-header">
                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                            <UsersIcon class="size-4 text-brand-700" /> Per Anggota Tim
                        </h3>
                    </div>
                    <EmptyState v-if="!member_stats?.length" title="Belum ada anggota" description="Proyek ini belum punya anggota." />
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="m in member_stats" :key="m.user_id" class="px-4 py-3">
                            <div class="flex items-center gap-2 mb-1.5">
                                <Avatar :name="m.name" :src="m.avatar_url" size="sm" />
                                <p class="text-sm font-medium text-slate-800 truncate flex-1">{{ m.name }}</p>
                                <span :class="['text-xs font-bold tabular-nums',
                                    !m.has_tasks ? 'text-slate-400' : (m.percent >= 100 ? 'text-emerald-700' : 'text-brand-700')]">
                                    {{ m.has_tasks ? m.percent + '%' : '—' }}
                                </span>
                            </div>
                            <div v-if="m.has_tasks" class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div :class="m.percent >= 100 ? 'bg-emerald-500' : 'bg-brand-700'"
                                         class="h-full transition-all duration-700 ease-out" :style="`width:${Math.min(100, m.percent)}%`"></div>
                                </div>
                                <span class="text-[10px] text-slate-500 tabular-nums">{{ m.done }}/{{ m.total }}</span>
                            </div>
                            <p v-else class="text-[10px] text-slate-400">Belum input task hari ini</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
