<script setup>
import { computed } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import { CalendarCheck2, Clock, LogOut, ShieldCheck, UserRound } from 'lucide-vue-next';
import { useAuth } from './stores/auth';
import UiButton from './components/ui/UiButton.vue';

const auth = useAuth();
const route = useRoute();
const router = useRouter();

const venueName = computed(() => auth.config?.venue_name ?? 'Shuttle Hub');
const isAdminRoute = computed(() => route.path.startsWith('/admin'));
const hideChrome = computed(() => Boolean(route.meta.hideChrome));
const isProfileActive = computed(() => route.path === '/profile');
const isBookingsActive = computed(() => route.path.startsWith('/bookings'));
const hasStickyBar = computed(() => /^\/courts\/\d+/.test(route.path));

async function logout() {
    await auth.logout();
    router.push('/login');
}
</script>

<template>
    <!-- Full-bleed routes such as Client Login -->
    <template v-if="hideChrome">
        <RouterView />
    </template>

    <!-- Admin shell matched to Shuttle Hub cream canvas & footer -->
    <template v-else-if="isAdminRoute">
        <div class="flex min-h-screen flex-col bg-canvas text-deep">
            <header class="sticky top-0 z-30 border-b border-forest/8 bg-canvas/90 backdrop-blur-md">
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
                    <RouterLink to="/admin" class="flex shrink-0 items-center" aria-label="Panel Admin Shuttle Hub">
                        <img src="/logos/logo-horizontal.svg" :alt="venueName" class="h-8 w-auto sm:h-9" />
                    </RouterLink>
                    <nav class="flex items-center gap-2 sm:gap-2.5" aria-label="Navigasi admin">
                        <RouterLink
                            to="/courts"
                            class="inline-flex h-10 items-center rounded-full border border-forest/12 bg-white px-4 text-sm font-semibold text-deep transition hover:bg-forest/5"
                        >
                            Lihat Web
                        </RouterLink>
                        <button
                            v-if="auth.isAdmin"
                            type="button"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-sage transition hover:bg-red-50 hover:text-red-700"
                            title="Keluar"
                            aria-label="Keluar"
                            @click="logout"
                        >
                            <LogOut class="h-4 w-4" />
                        </button>
                    </nav>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 pb-16 pt-5 sm:px-6 sm:pt-7">
                <RouterView />
            </main>

            <footer class="border-t border-forest/10 bg-canvas/70">
                <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <RouterLink to="/admin" class="inline-flex items-center" aria-label="Shuttle Hub">
                            <img src="/logos/logo-horizontal.svg" :alt="venueName" class="-ml-1 h-7 w-auto" />
                        </RouterLink>

                        <div class="inline-flex items-center gap-2 text-xs font-medium text-deep sm:text-sm">
                            <span class="inline-flex w-5 shrink-0 items-center justify-center">
                                <Clock class="h-4 w-4 text-forest" />
                            </span>
                            <span>Open Daily, 08:00 - 24:00</span>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-forest/8 pt-4 text-center text-xs text-sage sm:text-left">
                        © 2026 Shuttle Hub · Developed by Al Ridho Zikri
                    </div>
                </div>
            </footer>
        </div>
    </template>

    <!-- Client / Customer shell (Mobile-First -> Tablet -> Desktop) -->
    <template v-else>
        <div class="flex min-h-screen flex-col bg-canvas text-deep">
            <header class="sticky top-0 z-30 border-b border-forest/8 bg-canvas/90 backdrop-blur-md">
                <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
                    <RouterLink to="/courts" class="flex shrink-0 items-center" aria-label="Shuttle Hub Home">
                        <img src="/logos/logo-horizontal.svg" :alt="venueName" class="h-8 w-auto sm:h-9" />
                    </RouterLink>

                    <nav class="flex items-center gap-2 sm:gap-2.5" aria-label="Main navigation">
                        <template v-if="auth.user && !auth.isAdmin">
                            <RouterLink
                                to="/courts"
                                class="hidden rounded-full px-3.5 py-2 text-sm font-medium text-sage transition hover:bg-forest/6 hover:text-deep md:inline-flex"
                                exact-active-class="!bg-forest/10 !font-semibold !text-deep"
                            >
                                Courts
                            </RouterLink>

                            <RouterLink
                                to="/bookings"
                                class="inline-flex h-10 w-10 items-center justify-center gap-2 rounded-full border text-sm font-semibold transition sm:w-auto sm:px-4"
                                :class="
                                    isBookingsActive
                                        ? 'border-forest bg-forest text-canvas'
                                        : 'border-forest/12 bg-white text-deep hover:bg-forest/5'
                                "
                                aria-label="My bookings"
                            >
                                <CalendarCheck2 class="h-4 w-4 shrink-0" />
                                <span class="hidden sm:inline">My bookings</span>
                            </RouterLink>

                            <RouterLink
                                to="/profile"
                                class="relative inline-flex h-10 w-10 items-center justify-center gap-2 rounded-full border text-sm font-medium transition lg:w-auto lg:px-3.5"
                                :class="
                                    isProfileActive
                                        ? 'border-forest bg-forest text-canvas'
                                        : 'border-forest/12 bg-white text-deep hover:bg-forest/5'
                                "
                                aria-label="Profile"
                            >
                                <UserRound
                                    class="h-4 w-4 shrink-0"
                                    :class="isProfileActive ? 'text-canvas' : 'text-forest'"
                                />
                                <span class="hidden max-w-[120px] truncate lg:inline">{{ auth.user.name }}</span>
                                <span
                                    v-if="!auth.isProfileComplete && !isProfileActive"
                                    class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-lime ring-2 ring-white"
                                    title="Lengkapi profil Anda"
                                />
                            </RouterLink>

                            <button
                                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-sage transition hover:bg-red-50 hover:text-red-700"
                                title="Sign out"
                                aria-label="Sign out"
                                @click="logout"
                            >
                                <LogOut class="h-4 w-4" />
                            </button>
                        </template>

                        <template v-else-if="auth.isAdmin">
                            <RouterLink to="/admin">
                                <UiButton size="sm" variant="primary">
                                    <ShieldCheck class="h-4 w-4" />
                                    Admin panel
                                </UiButton>
                            </RouterLink>
                            <button
                                class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-forest/12 bg-white text-sage hover:text-red-700"
                                title="Sign out"
                                aria-label="Sign out"
                                @click="logout"
                            >
                                <LogOut class="h-4 w-4" />
                            </button>
                        </template>

                        <template v-else>
                            <RouterLink
                                to="/bookings"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5 sm:hidden"
                                aria-label="My bookings"
                            >
                                <CalendarCheck2 class="h-4 w-4" />
                            </RouterLink>
                            <RouterLink to="/login">
                                <UiButton size="sm" variant="primary" class="sm:h-10 sm:px-5 sm:text-sm">
                                    Sign in
                                </UiButton>
                            </RouterLink>
                        </template>
                    </nav>
                </div>
            </header>

            <main
                class="mx-auto w-full max-w-6xl flex-1 px-4 pt-5 sm:px-6 sm:pt-8"
                :class="hasStickyBar ? 'pb-8' : 'pb-16'"
            >
                <RouterView />
            </main>

            <footer
                class="border-t border-forest/10 bg-canvas/70"
                :class="hasStickyBar ? 'pb-28 lg:pb-0' : ''"
            >
                <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <RouterLink to="/courts" class="inline-flex items-center" aria-label="Shuttle Hub">
                            <img src="/logos/logo-horizontal.svg" :alt="venueName" class="-ml-1 h-7 w-auto" />
                        </RouterLink>

                        <div class="inline-flex items-center gap-2 text-xs font-medium text-deep sm:text-sm">
                            <span class="inline-flex w-5 shrink-0 items-center justify-center">
                                <Clock class="h-4 w-4 text-forest" />
                            </span>
                            <span>Open Daily, 08:00 - 24:00</span>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-forest/8 pt-4 text-center text-xs text-sage sm:text-left">
                        © 2026 Shuttle Hub · Developed by Al Ridho Zikri
                    </div>
                </div>
            </footer>
        </div>
    </template>
</template>
