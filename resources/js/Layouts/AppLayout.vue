<template>
    <div class="app-shell">
        <aside class="sidebar" :class="{ open: sidebarOpen }">
            <div class="brand">
                <div class="brand-mark"><img src="/img/logo.png" alt="NPIC logo" /></div>
                <div class="brand-text">
                    <strong>NPIC</strong>
                    <span>Attendance System</span>
                </div>
            </div>
            <nav class="nav">
                <Link
                    v-for="item in navItems"
                    :key="item.key"
                    class="nav-item"
                    :class="{ active: isActive(item) }"
                    :href="item.href"
                >
                    <span class="nav-icon" v-html="item.icon"></span>
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
            <div class="sidebar-foot">
                <span class="role-chip" :class="'role-' + String(role || '').toLowerCase()">{{ role }}</span>
            </div>
        </aside>
        <div class="main">
            <header class="topbar">
                <button class="icon-btn menu-btn" type="button" aria-label="Toggle menu" @click="sidebarOpen = !sidebarOpen">&#9776;</button>
                <h1 class="page-title">{{ title }}</h1>
                <div class="topbar-right">
                    <div class="user-box">
                        <div class="avatar">{{ avatarLetter }}</div>
                        <div class="user-meta">
                            <strong>{{ user?.full_name || user?.username || '' }}</strong>
                            <span>{{ role }}</span>
                        </div>
                    </div>
                    <button class="btn btn-ghost" type="button" @click="logout">Log out</button>
                </div>
            </header>
            <main class="view">
                <slot />
            </main>
            <footer class="app-credit">
                Built by <strong>Mr. Non Savan</strong>
            </footer>
        </div>
        <ToastHost />
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ToastHost from '../Components/ToastHost.vue';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);
const role = computed(() => user.value?.role || '');
const url = computed(() => page.url.split('?')[0]);
const sidebarOpen = ref(false);

const ICONS = {
    grid: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    check: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
    list: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></svg>',
    settings: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    user: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    calendar: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    note: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>',
    lock: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
};

const ROUTES = [
    { key: 'dashboard', title: 'Dashboard', icon: 'grid', href: '/dashboard', roles: ['Admin', 'Lecturer'] },
    { key: 'my-classes', title: 'My Classes', icon: 'grid', href: '/my-classes', roles: ['Lecturer'] },
    { key: 'attendance', title: 'Mark Attendance', icon: 'check', href: '/attendance', roles: ['Admin', 'Lecturer'] },
    { key: 'make-up-classes', title: 'Make-up Classes', icon: 'calendar', href: '/make-up-classes', roles: ['Admin', 'Lecturer'] },
    { key: 'teaching-notes', title: 'Teaching Notes', icon: 'note', href: '/teaching-notes', roles: ['Lecturer'] },
    { key: 'history', title: 'History & Reports', icon: 'list', href: '/history', roles: ['Admin', 'Lecturer'] },
    { key: 'admin', title: 'Administration', icon: 'settings', href: '/admin', roles: ['Admin'] },
    { key: 'my-attendance', title: 'My Attendance', icon: 'user', href: '/my-attendance', roles: ['Student'] },
    { key: 'checkin', title: 'Check In', icon: 'check', href: '/checkin', roles: ['Student'] },
    { key: 'profile', title: 'My Profile', icon: 'lock', href: '/profile', roles: ['Admin', 'Lecturer', 'Student'] },
];

const navItems = computed(() =>
    ROUTES.filter((r) => r.roles.includes(role.value)).map((r) => ({ ...r, icon: ICONS[r.icon] }))
);

function isActive(item) {
    if (item.key === 'checkin') return url.value.startsWith('/checkin');
    return url.value === item.href;
}

const avatarLetter = computed(() => {
    const name = user.value?.full_name || user.value?.username || '?';
    return String(name).charAt(0).toUpperCase();
});

function logout() {
    if (!window.confirm('Are you sure you want to log out? You will need to log in again.')) return;
    router.post('/logout');
}

watch(url, () => {
    sidebarOpen.value = false;
});

onMounted(() => {
    document.body.className = 'app-body';
    document.title = 'NPIC — Attendance System';
});
</script>
