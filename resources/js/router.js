import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from './stores/auth';

const routes = [
    { path: '/', name: 'root', component: () => import('./views/LoginView.vue'), meta: { hideChrome: true } },
    { path: '/login', component: () => import('./views/LoginView.vue'), meta: { hideChrome: true } },
    { path: '/courts', component: () => import('./views/HomeView.vue'), meta: { auth: true } },
    { path: '/courts/:id', component: () => import('./views/CourtScheduleView.vue'), meta: { auth: true } },
    { path: '/profile', component: () => import('./views/ProfileView.vue'), meta: { auth: true } },
    { path: '/bookings', component: () => import('./views/MyBookingsView.vue'), meta: { auth: true } },
    { path: '/bookings/:id', component: () => import('./views/BookingDetailView.vue'), meta: { auth: true } },
    { path: '/admin/login', component: () => import('./views/admin/AdminLogin.vue'), meta: { hideChrome: true } },
    {
        path: '/admin',
        component: () => import('./views/admin/AdminLayout.vue'),
        meta: { auth: true, admin: true },
        children: [
            { path: '', component: () => import('./views/admin/AdminPayments.vue') },
            { path: 'bookings', component: () => import('./views/admin/AdminBookings.vue') },
            { path: 'settings', component: () => import('./views/admin/AdminSettings.vue') },
            { path: 'reports', component: () => import('./views/admin/AdminReports.vue') },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    const auth = useAuth();
    if (!auth.loaded) await auth.init();

    // Entry root (/): belum login -> /login, admin -> /admin, pelanggan -> /courts
    if (to.path === '/') {
        if (!auth.user) return '/login';
        return auth.isAdmin ? '/admin' : '/courts';
    }

    if (to.path === '/login' && auth.user) {
        return auth.isAdmin ? '/admin' : '/courts';
    }
    if (to.path === '/admin/login' && auth.isAdmin) {
        return '/admin';
    }

    if (to.meta.admin && !auth.isAdmin) {
        return '/admin/login';
    }
    if (to.meta.auth && !auth.user) {
        return { path: '/login', query: { redirect: to.fullPath } };
    }

    // Admin tetap boleh melihat jadwal (/courts & /courts/:id) lewat tombol "Lihat Web",
    // tetapi rute khusus pelanggan (/profile, /bookings) diarahkan ke /admin.
    if (auth.isAdmin && !to.path.startsWith('/admin') && !to.path.startsWith('/courts')) {
        return '/admin';
    }
});

export default router;
