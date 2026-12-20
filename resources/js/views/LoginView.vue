<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ArrowRight, ShieldCheck } from 'lucide-vue-next';

const route = useRoute();

const googleAuthUrl = computed(() => {
    const r = route.query.redirect;
    if (typeof r === 'string' && r.startsWith('/') && !r.startsWith('//') && !r.includes('\\')) {
        return `/auth/google/redirect?redirect=${encodeURIComponent(r)}`;
    }
    return '/auth/google/redirect';
});

const slides = [
    { src: '/images/login-bg.jpg', alt: 'Shuttle Hub indoor badminton hall at night' },
    { src: '/images/login-bg-2.jpg', alt: 'Badminton shuttlecock and carbon racket on deep green court' },
    { src: '/images/login-bg-3.jpg', alt: 'Badminton net perspective inside Shuttle Hub arena' },
];

const activeSlide = ref(0);
let intervalId = null;

function startCycle() {
    stopCycle();
    if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    intervalId = setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % slides.length;
    }, 5500);
}

function stopCycle() {
    if (intervalId) {
        clearInterval(intervalId);
        intervalId = null;
    }
}

function goToSlide(idx) {
    activeSlide.value = idx;
    startCycle();
}

onMounted(startCycle);
onBeforeUnmount(stopCycle);
</script>

<template>
    <div class="relative flex min-h-screen flex-col justify-between overflow-hidden bg-deep">
        <!-- Smooth 3-Image Crossfade Background Slideshow -->
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <img
                v-for="(slide, idx) in slides"
                :key="slide.src"
                :src="slide.src"
                :alt="slide.alt"
                class="absolute inset-0 h-full w-full object-cover object-center transition-all duration-[2000ms] ease-in-out"
                :class="activeSlide === idx ? 'scale-100 opacity-100' : 'scale-105 opacity-0'"
            />
        </div>

        <!-- Deep Green Atmospheric Scrim -->
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-deep via-deep/65 to-deep/35 lg:bg-gradient-to-r lg:from-deep/90 lg:via-deep/60 lg:to-deep/35"
        />

        <!-- Top Floating Bar -->
        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-end px-4 pt-5 sm:px-6 sm:pt-7">
            <RouterLink
                to="/admin/login"
                class="inline-flex items-center gap-1.5 rounded-full border border-canvas/15 bg-deep/45 px-3.5 py-2 text-xs font-medium text-canvas/80 backdrop-blur-md transition hover:text-canvas"
            >
                <ShieldCheck class="h-3.5 w-3.5 text-lime" />
                Admin
            </RouterLink>
        </header>

        <!-- Main Content -->
        <main
            class="relative z-10 mx-auto grid w-full max-w-6xl flex-1 grid-cols-1 items-end gap-8 px-4 pb-6 pt-12 sm:px-6 sm:pb-10 lg:grid-cols-12 lg:items-center lg:py-12"
        >
            <!-- Left Editorial Copy -->
            <div class="space-y-3 text-canvas lg:col-span-6 lg:pr-8">
                <div class="inline-flex items-center gap-2 rounded-full bg-lime/15 px-3.5 py-1.5 text-xs font-semibold text-lime backdrop-blur-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-lime" />
                    15 indoor courts · 08:00 - 24:00
                </div>
                <h1 class="font-display text-3xl font-bold leading-tight tracking-tight sm:text-5xl">
                    Book your court in seconds, play with your QR pass.
                </h1>
                <p class="max-w-md text-sm leading-relaxed text-canvas/80 sm:text-base">
                    Cek jadwal kosong secara real-time, pesan hingga 4 jam berurutan, dan langsung tunjukkan struk digital saat tiba di Shuttle Hub.
                </p>

                <!-- Subtle Interactive Slide Indicators -->
                <div class="flex items-center gap-2 pt-2">
                    <button
                        v-for="(slide, idx) in slides"
                        :key="slide.src"
                        type="button"
                        class="h-1.5 rounded-full transition-all duration-500"
                        :class="activeSlide === idx ? 'w-7 bg-lime' : 'w-2 bg-canvas/35 hover:bg-canvas/60'"
                        :aria-label="`Background slide ${idx + 1}`"
                        @click="goToSlide(idx)"
                    />
                </div>
            </div>

            <!-- Right / Bottom Login Card -->
            <div class="lg:col-span-5 lg:col-start-8">
                <div class="rounded-[30px] border border-canvas/20 bg-canvas p-6 shadow-2xl sm:p-8">
                    <img src="/logos/logo-horizontal.svg" alt="Shuttle Hub" class="h-9 w-auto" />

                    <div class="mt-6 space-y-1.5">
                        <h2 class="font-display text-2xl font-bold text-deep">Sign in or register</h2>
                        <p class="text-sm leading-relaxed text-sage">
                            Gunakan akun Google Anda. Akun otomatis terdaftar saat pertama kali masuk, lalu cukup lengkapi data profil sebelum memesan lapangan.
                        </p>
                    </div>

                    <div
                        v-if="route.query.error"
                        class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-800"
                    >
                        Login dengan Google dibatalkan atau gagal. Silakan coba lagi.
                    </div>

                    <div class="mt-6">
                        <a
                            :href="googleAuthUrl"
                            class="flex h-13 w-full items-center justify-between rounded-full bg-forest px-5 text-sm font-semibold text-canvas transition hover:bg-forest-hover active:scale-[0.99]"
                        >
                            <span class="flex items-center gap-3">
                                <span class="grid h-7 w-7 place-items-center rounded-full bg-white">
                                    <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true">
                                        <path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.5 17.7 9.5 24 9.5z" />
                                        <path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z" />
                                        <path fill="#FBBC05" d="M10.5 28.7c-.5-1.4-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.4 0 20.1 0 24s.9 7.6 2.6 10.8l7.9-6.1z" />
                                        <path fill="#34A853" d="M24 48c6.3 0 11.6-2.1 15.5-5.7l-7.5-5.8c-2.1 1.4-4.8 2.3-8 2.3-6.3 0-11.6-4-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z" />
                                    </svg>
                                </span>
                                <span>Continue with Google</span>
                            </span>
                            <ArrowRight class="h-4 w-4 text-lime" />
                        </a>
                    </div>

                    <p class="mt-5 text-center text-[11px] leading-relaxed text-sage">
                        Data profil hanya digunakan untuk keperluan booking dan validasi kedatangan Anda di Shuttle Hub.
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
