<script setup>
import { ref, computed } from 'vue';
import { useForm, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Avatar from '@/Components/Avatar.vue';
import InputError from '@/Components/InputError.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { UserPlusIcon, TrashIcon, UserGroupIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    project: Object,
    members: Array,
    invitable: Array,
});

const search = ref('');
const filteredInvitable = computed(() => {
    if (!search.value) return props.invitable.slice(0, 8);
    const q = search.value.toLowerCase();
    return props.invitable.filter(u =>
        u.name.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q) ||
        (u.nik?.toLowerCase().includes(q))
    ).slice(0, 8);
});

const addForm = useForm({ user_id: '', role: 'karyawan' });

function add(userId) {
    addForm.user_id = userId;
    addForm.post(route('project.members.store', props.project.id), {
        preserveScroll: true,
        onSuccess: () => { addForm.reset(); search.value = ''; },
    });
}

function changeRole(member, role) {
    router.patch(route('project.members.update', [props.project.id, member.id]), { role }, { preserveScroll: true });
}

function removeMember(member) {
    if (!confirm(`Keluarkan ${member.name} dari proyek?`)) return;
    router.delete(route('project.members.destroy', [props.project.id, member.id]), { preserveScroll: true });
}

const roleOptions = [
    { v: 'karyawan',     l: 'Karyawan' },
    { v: 'supervisor',   l: 'Supervisor' },
    { v: 'admin_proyek', l: 'Admin Proyek' },
];
</script>

<template>
    <Head title="Anggota Proyek" />
    <AppLayout title="Anggota Proyek">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Members -->
            <div class="lg:col-span-2 card">
                <div class="card-header">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2"><UserGroupIcon class="size-4 text-brand-700" /> Anggota Aktif</h3>
                    <span class="text-xs text-slate-500">{{ members.length }} anggota</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <EmptyState v-if="!members.length" title="Belum ada anggota" />
                    <div v-for="m in members" :key="m.id" class="px-5 py-3 flex flex-wrap items-center gap-3">
                        <Avatar :name="m.name" :src="m.avatar_url" size="md" />
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-800 truncate">{{ m.name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ m.email }} {{ m.nik ? '· ' + m.nik : '' }}</p>
                        </div>
                        <select :value="m.role" @change="changeRole(m, $event.target.value)"
                            class="input !py-1.5 !px-2.5 text-xs !w-auto">
                            <option v-for="r in roleOptions" :key="r.v" :value="r.v">{{ r.l }}</option>
                        </select>
                        <button @click="removeMember(m)" class="p-2 rounded-lg text-rose-600 hover:bg-rose-50">
                            <TrashIcon class="size-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Invite -->
            <div class="card">
                <div class="card-header"><h3 class="font-semibold text-slate-800 flex items-center gap-2"><UserPlusIcon class="size-4 text-brand-700" /> Tambah Anggota</h3></div>
                <div class="card-body space-y-3">
                    <input v-model="search" type="search" class="input" placeholder="Cari nama / email / NIK..." />
                    <div>
                        <label class="label">Sebagai peran</label>
                        <select v-model="addForm.role" class="input">
                            <option v-for="r in roleOptions" :key="r.v" :value="r.v">{{ r.l }}</option>
                        </select>
                    </div>
                    <InputError :message="addForm.errors.user_id" />
                    <InputError :message="addForm.errors.role" />

                    <div class="space-y-1">
                        <p v-if="!filteredInvitable.length" class="text-xs text-slate-500 text-center py-3">Tidak ada user tersedia.</p>
                        <button v-for="u in filteredInvitable" :key="u.id" @click="add(u.id)" :disabled="addForm.processing"
                            class="w-full flex items-center gap-2 p-2 rounded-xl hover:bg-brand-50 text-left transition">
                            <Avatar :name="u.name" size="sm" />
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800 truncate">{{ u.name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ u.email }}</p>
                            </div>
                            <UserPlusIcon class="size-4 text-brand-700" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
