<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { ArrowRight } from 'lucide-vue-next';
import api, { errMsg } from '../../api';
import { useAuth } from '../../stores/auth';

const auth = useAuth();
const route = useRoute();
const router = useRouter();

const f = reactive({ email: '', password: '' });
const error = ref('');
const busy = ref(false);

const slides = [
    { src: '/images/login-bg.jpg', alt: 'Suasana lapangan Shuttle Hub malam hari' },
    { src: '/images/login-bg-2.jpg', alt: 'Kok dan raket badminton di lapangan Shuttle Hub' },
    { src: '/images/login-bg-3.jpg', alt: 'Perspektif net dan lapangan indoor Shuttle Hub' },
];

const activeSlide = ref(0);
let intervalId = null;

onMounted(() => {
    if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    intervalId = setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % slides.length;
    }, 5500);
});

onBeforeUnmount(() => {
    if (intervalId) clearInterval(intervalId);
});

async function login() {
    error.value = '';
    busy.value = true;
    try {
        auth.user = (await api.post('/admin/login', f)).data;
        router.push('/admin');
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-deep px-4 py-8">
        <!-- Automatic Smooth 3-Image Crossfade Background -->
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

        <!-- Deep Green Atmospheric Overlay -->
        <div class="pointer-events-none absolute inset-0 bg-deep/65 backdrop-blur-[1px]" />

        <!-- Centered Admin Login Card -->
        <div class="relative z-10 w-full max-w-md rounded-[30px] border border-canvas/20 bg-canvas p-6 shadow-2xl sm:p-8">
            <div class="flex flex-col items-center text-center">
                <img src="/logos/logo-horizontal.svg" alt="Shuttle Hub" class="h-9 w-auto" />
                <h1 class="mt-5 font-display text-2xl font-bold text-deep">Login Admin</h1>
                <p class="mt-1 text-sm text-sage">Masuk dengan akun pengelola Shuttle Hub.</p>
            </div>

            <p
                v-if="route.query.error === 'use_password'"
                class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-center text-xs font-medium text-amber-900"
            >
                Akun admin hanya dapat masuk memakai email dan password di halaman ini.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="login">
                <div>
                    <label for="admin-email" class="mb-1.5 block text-xs font-semibold text-deep">Email</label>
                    <input
                        id="admin-email"
                        v-model="f.email"
                        type="email"
                        class="input"
                        placeholder="admin@shuttlehub.com"
                        autocomplete="username"
                        required
                    />
                </div>

                <div>
                    <label for="admin-password" class="mb-1.5 block text-xs font-semibold text-deep">Password</label>
                    <input
                        id="admin-password"
                        v-model="f.password"
                        type="password"
                        class="input"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    />
                </div>

                <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-800">
                    {{ error }}
                </p>

                <button
                    type="submit"
                    :disabled="busy"
                    class="flex h-12 w-full items-center justify-between rounded-full bg-forest px-6 text-sm font-semibold text-canvas transition hover:bg-forest-hover active:scale-[0.99] disabled:opacity-50"
                >
                    <span>{{ busy ? 'Memproses...' : 'Masuk' }}</span>
                    <ArrowRight class="h-4 w-4 text-lime" />
                </button>
            </form>

            <div class="mt-5 text-center">
                <RouterLink to="/login" class="text-xs font-semibold text-sage underline underline-offset-4 transition hover:text-deep">
                    Kembali ke login user
                </RouterLink>
            </div>
        </div>
    </div>
</template>
