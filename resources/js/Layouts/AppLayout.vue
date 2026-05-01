<script setup>
import { computed, ref, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, MenuButton, MenuItems, MenuItem } from '@headlessui/vue';
import {
    HomeIcon, ClipboardDocumentListIcon, CalendarDaysIcon, MapPinIcon, UserGroupIcon,
    InboxStackIcon, BellIcon, Cog6ToothIcon, BriefcaseIcon, UsersIcon, ChevronDownIcon,
    Bars3Icon, XMarkIcon, ArrowLeftOnRectangleIcon, UserCircleIcon, BuildingOffice2Icon,
} from '@heroicons/vue/24/outline';
import Avatar from '@/Components/Avatar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const auth = computed(() => page.props.auth);
const ctx  = computed(() => page.props.projectContext);
const role = computed(() => ctx.value?.effectiveRole ?? 'guest');
const flash = computed(() => page.props.flash || {});
const unreadCount = computed(() => page.props.unreadNotificationCount || 0);
const project = computed(() => ctx.value?.current);

const sidebarOpen = ref(false);

const baseMenu = computed(() => {
    if (!project.value) return [];
    const p = project.value.id;
    const items = [
        { label: 'Dashboard',  href: route('project.dashboard', p), icon: HomeIcon, exact: true },
        { label: 'Presensi',   href: route('attendance.index', p), icon: CalendarDaysIcon },
        { label: 'Aktivitas',  href: route('activities.index', p), icon: ClipboardDocumentListIcon },
        { label: 'Pengajuan',  href: route('requests.index', p),  icon: InboxStackIcon },
    ];
    if (role.value === 'admin_proyek' || role.value === 'super_admin') {
        items.push({ label: 'Anggota Proyek', href: route('project.members.index', p), icon: UserGroupIcon });
    }
    return items;
});

const adminMenu = computed(() => {
    if (!auth.value?.user?.is_super_admin) return [];
    return [
        { label: 'Admin Dashboard', href: route('admin.dashboard'), icon: BuildingOffice2Icon, divider: true },
        { label: 'Kelola Proyek',   href: route('admin.projects.index'), icon: BriefcaseIcon },
        { label: 'Kelola User',     href: route('admin.users.index'),    icon: UsersIcon },
    ];
});

const isCurrent = (href) => {
    const u = new URL(href, window.location.origin);
    return window.location.pathname === u.pathname;
};

function switchProject(id) {
    router.get(route('project.switch', id));
}

function logout() {
    router.post(route('logout'));
}

function flashMessage() {
    return flash.value?.success || flash.value?.error || flash.value?.info;
}

const showFlash = ref(false);
const flashType = ref('');
const flashText = ref('');

function popFlash() {
    if (flash.value?.success) { flashType.value = 'success'; flashText.value = flash.value.success; showFlash.value = true; }
    else if (flash.value?.error)   { flashType.value = 'error'; flashText.value = flash.value.error; showFlash.value = true; }
    else if (flash.value?.info)    { flashType.value = 'info'; flashText.value = flash.value.info; showFlash.value = true; }
    if (showFlash.value) setTimeout(() => (showFlash.value = false), 4500);
}

onMounted(popFlash);
router.on('finish', popFlash);
</script>

<template>
    <div class="min-h-screen bg-surface">
        <!-- Mobile overlay -->
        <div v-if="sidebarOpen" class="fixed inset-0 bg-slate-900/40 z-30 lg:hidden" @click="sidebarOpen = false"></div>

        <!-- Sidebar -->
        <aside :class="['fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-100 transform transition-transform lg:translate-x-0', sidebarOpen ? 'translate-x-0' : '-translate-x-full']">
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-100">
                <Link :href="route('dashboard')" class="flex items-center gap-2">
                    <div class="size-8 bg-brand-700 rounded-xl grid place-items-center text-white font-bold">M</div>
                    <span class="font-bold text-slate-800 text-lg">MKNFroge</span>
                </Link>
                <button class="lg:hidden text-slate-500" @click="sidebarOpen = false"><XMarkIcon class="size-6" /></button>
            </div>

            <!-- Project switcher -->
            <div v-if="ctx?.memberships?.length" class="p-3 border-b border-slate-100">
                <Menu as="div" class="relative">
                    <MenuButton class="w-full flex items-center justify-between gap-2 p-2.5 rounded-xl bg-brand-50 hover:bg-brand-100 transition">
                        <div class="text-left min-w-0">
                            <p class="text-[10px] uppercase tracking-wider text-brand-600 font-semibold">Proyek aktif</p>
                            <p class="text-sm font-semibold text-slate-800 truncate">{{ project?.name ?? 'Pilih proyek' }}</p>
                        </div>
                        <ChevronDownIcon class="size-4 text-brand-700" />
                    </MenuButton>
                    <MenuItems class="absolute z-20 mt-1 w-full origin-top-left bg-white rounded-xl shadow-soft border border-slate-100 py-1 max-h-72 overflow-auto">
                        <MenuItem v-for="m in ctx.memberships" :key="m.id" v-slot="{ active }">
                            <button :class="['w-full text-left px-3 py-2 flex items-center gap-2', active ? 'bg-brand-50' : '']" @click="switchProject(m.id)">
                                <span class="flex-1 truncate">
                                    <span class="font-medium text-slate-800">{{ m.name }}</span>
                                </span>
                                <StatusBadge :status="m.role" type="role" />
                            </button>
                        </MenuItem>
                    </MenuItems>
                </Menu>
            </div>

            <!-- Menu -->
            <nav class="p-3 space-y-0.5 overflow-y-auto" style="max-height: calc(100vh - 8rem);">
                <Link v-for="item in baseMenu" :key="item.href" :href="item.href"
                    :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition',
                        isCurrent(item.href) ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700']">
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.label }}</span>
                </Link>

                <div v-if="adminMenu.length" class="pt-3 mt-3 border-t border-slate-100">
                    <p class="px-3 text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Super Admin</p>
                    <Link v-for="item in adminMenu" :key="item.href" :href="item.href"
                        :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition',
                            isCurrent(item.href) ? 'bg-brand-700 text-white shadow-soft' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700']">
                        <component :is="item.icon" class="size-5" />
                        <span>{{ item.label }}</span>
                    </Link>
                </div>
            </nav>
        </aside>

        <!-- Main -->
        <div class="lg:pl-64">
            <!-- Topbar -->
            <header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b border-slate-100">
                <div class="h-16 px-4 sm:px-6 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button class="lg:hidden text-slate-600" @click="sidebarOpen = true"><Bars3Icon class="size-6" /></button>
                        <h1 class="text-base sm:text-lg font-semibold text-slate-800 truncate">{{ title }}</h1>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="route('notifications.index')" class="relative p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                            <BellIcon class="size-5" />
                            <span v-if="unreadCount > 0" class="absolute top-1 right-1 size-4 bg-rose-500 text-white text-[10px] font-bold rounded-full grid place-items-center">{{ unreadCount > 9 ? '9+' : unreadCount }}</span>
                        </Link>
                        <Menu as="div" class="relative">
                            <MenuButton class="flex items-center gap-2 hover:bg-slate-100 rounded-xl p-1.5 transition">
                                <Avatar :name="auth?.user?.name" :src="auth?.user?.avatar_url" size="sm" />
                                <div class="hidden sm:block text-left min-w-0">
                                    <p class="text-sm font-medium text-slate-800 leading-tight truncate max-w-[140px]">{{ auth?.user?.name }}</p>
                                    <p class="text-xs text-slate-500 leading-tight truncate max-w-[140px]">{{ auth?.user?.email }}</p>
                                </div>
                                <ChevronDownIcon class="hidden sm:block size-4 text-slate-400" />
                            </MenuButton>
                            <MenuItems class="absolute right-0 z-20 mt-2 w-52 origin-top-right bg-white rounded-xl shadow-soft border border-slate-100 py-1">
                                <MenuItem v-slot="{ active }">
                                    <Link :href="route('profile.edit')" :class="['flex items-center gap-2 px-3 py-2 text-sm', active ? 'bg-brand-50 text-brand-700' : 'text-slate-700']">
                                        <UserCircleIcon class="size-4" /> Profil saya
                                    </Link>
                                </MenuItem>
                                <MenuItem v-slot="{ active }">
                                    <button @click="logout" :class="['w-full text-left flex items-center gap-2 px-3 py-2 text-sm', active ? 'bg-rose-50 text-rose-700' : 'text-slate-700']">
                                        <ArrowLeftOnRectangleIcon class="size-4" /> Keluar
                                    </button>
                                </MenuItem>
                            </MenuItems>
                        </Menu>
                    </div>
                </div>
            </header>

            <!-- Flash message -->
            <transition enter-active-class="transition" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100" leave-active-class="transition" leave-to-class="opacity-0 -translate-y-2">
                <div v-if="showFlash" class="fixed top-20 right-4 sm:right-6 z-50 max-w-sm">
                    <div :class="[
                        'rounded-xl p-3.5 shadow-soft border text-sm flex items-start gap-3 bg-white',
                        flashType === 'success' ? 'border-emerald-200' : flashType === 'error' ? 'border-rose-200' : 'border-sky-200',
                    ]">
                        <div :class="[
                            'size-7 grid place-items-center rounded-full text-white shrink-0',
                            flashType === 'success' ? 'bg-emerald-500' : flashType === 'error' ? 'bg-rose-500' : 'bg-sky-500',
                        ]">
                            <svg v-if="flashType === 'success'" class="size-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                            <svg v-else-if="flashType === 'error'" class="size-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.7 7.3a1 1 0 011.3-.1l.1.1L10 7.6 9.3 8.3l-.6-.7a1 1 0 010-1.3z" clip-rule="evenodd"/></svg>
                            <svg v-else class="size-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2h-.01V10a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                        </div>
                        <p class="text-slate-700 leading-relaxed flex-1">{{ flashText }}</p>
                    </div>
                </div>
            </transition>

            <!-- Content -->
            <main class="px-4 sm:px-6 lg:px-8 py-6">
                <slot />
            </main>
        </div>
    </div>
</template>
