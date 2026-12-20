<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, Calendar, CheckCircle2, Phone, UserRound } from 'lucide-vue-next';
import api, { errMsg } from '../api';
import { useAuth } from '../stores/auth';
import { addDays, localDate } from '../format';
import UiBadge from '../components/ui/UiBadge.vue';
import UiButton from '../components/ui/UiButton.vue';

const auth = useAuth();
const route = useRoute();
const router = useRouter();

const form = reactive({
    name: auth.user?.name ?? '',
    birth_date: auth.user?.birth_date ?? '',
    gender: auth.user?.gender ?? '',
    phone: auth.user?.phone ?? '',
});

const error = ref('');
const saved = ref(false);
const saving = ref(false);

const maxBirthDate = computed(() => addDays(auth.config?.today ?? localDate(), -1));

const canSubmit = computed(
    () => form.name.trim().length >= 2 && Boolean(form.birth_date) && ['male', 'female'].includes(form.gender) && form.phone.trim().length >= 10,
);

async function save() {
    error.value = '';
    saved.value = false;
    saving.value = true;
    try {
        auth.user = (
            await api.patch('/me', {
                name: form.name.trim(),
                birth_date: form.birth_date,
                gender: form.gender,
                phone: form.phone.trim(),
            })
        ).data;
        saved.value = true;

        if (typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')) {
            router.push(route.query.redirect);
        } else {
            router.push('/courts');
        }
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-md space-y-5">
        <div class="flex items-center justify-between">
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5"
                aria-label="Back to home"
                @click="router.push('/courts')"
            >
                <ArrowLeft class="h-4 w-4" />
            </button>
            <h1 class="font-display text-lg font-bold text-deep">Profile</h1>
            <span class="w-10" />
        </div>

        <!-- Indonesian Informational Prompt when Incomplete -->
        <div
            v-if="!auth.isProfileComplete || route.query.welcome"
            class="flex items-center gap-3 rounded-2xl border border-forest/15 bg-lime/35 px-4 py-3 text-xs leading-relaxed text-deep"
        >
            <img src="/logos/logo-icon.svg" alt="Shuttle Hub" class="h-6 w-6 shrink-0" />
            <span>Lengkapi profil Anda terlebih dahulu agar Anda bisa mulai memesan lapangan di Shuttle Hub.</span>
        </div>

        <form class="space-y-4 rounded-3xl border border-forest/10 bg-white p-6" @submit.prevent="save">
            <!-- Account Summary Header -->
            <div class="flex items-center justify-between gap-3 pb-2">
                <div class="flex min-w-0 items-center gap-3.5">
                    <div class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-forest text-lime">
                        <UserRound class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="truncate font-display text-lg font-bold text-deep">{{ auth.user.name }}</div>
                        <div class="truncate text-xs text-sage">{{ auth.user.email }}</div>
                    </div>
                </div>
                <UiBadge :variant="auth.isProfileComplete ? 'lime' : 'warning'" class="shrink-0">
                    {{ auth.isProfileComplete ? 'Complete' : 'Incomplete' }}
                </UiBadge>
            </div>

            <div class="space-y-4 border-t border-forest/8 pt-4">
                <!-- Full Name -->
                <div>
                    <label for="profile-name" class="mb-1.5 block text-xs font-semibold text-deep">Full name</label>
                    <input
                        id="profile-name"
                        v-model="form.name"
                        type="text"
                        class="input"
                        placeholder="Your full name"
                        minlength="2"
                        maxlength="100"
                        required
                    />
                </div>

                <!-- Date of Birth -->
                <div>
                    <label for="profile-dob" class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-deep">
                        <Calendar class="h-3.5 w-3.5 text-forest" />
                        Date of birth
                    </label>
                    <input
                        id="profile-dob"
                        v-model="form.birth_date"
                        type="date"
                        class="input"
                        min="1920-01-01"
                        :max="maxBirthDate"
                        required
                    />
                </div>

                <!-- Gender -->
                <div>
                    <span class="mb-1.5 block text-xs font-semibold text-deep">Gender</span>
                    <div class="grid grid-cols-2 gap-2.5" role="radiogroup" aria-label="Gender">
                        <button
                            type="button"
                            role="radio"
                            :aria-checked="form.gender === 'male'"
                            class="flex h-11 items-center justify-center rounded-xl border text-sm font-semibold transition"
                            :class="
                                form.gender === 'male'
                                    ? 'border-forest bg-forest text-canvas'
                                    : 'border-forest/15 bg-canvas/50 text-deep hover:border-forest/40'
                            "
                            @click="form.gender = 'male'"
                        >
                            Male
                        </button>
                        <button
                            type="button"
                            role="radio"
                            :aria-checked="form.gender === 'female'"
                            class="flex h-11 items-center justify-center rounded-xl border text-sm font-semibold transition"
                            :class="
                                form.gender === 'female'
                                    ? 'border-forest bg-forest text-canvas'
                                    : 'border-forest/15 bg-canvas/50 text-deep hover:border-forest/40'
                            "
                            @click="form.gender = 'female'"
                        >
                            Female
                        </button>
                    </div>
                </div>

                <!-- WhatsApp Number -->
                <div>
                    <label for="profile-phone" class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-deep">
                        <Phone class="h-3.5 w-3.5 text-forest" />
                        WhatsApp number
                    </label>
                    <input
                        id="profile-phone"
                        v-model="form.phone"
                        type="tel"
                        class="input"
                        inputmode="tel"
                        placeholder="081234567890"
                        required
                    />
                    <p class="mt-1.5 text-xs text-sage">Nomor ini akan tercantum pada struk booking dan digunakan saat validasi di lapangan.</p>
                </div>
            </div>

            <p v-if="error" class="rounded-xl bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">{{ error }}</p>
            <p v-if="saved" class="flex items-center gap-1.5 rounded-xl bg-lime/30 px-3.5 py-2.5 text-xs font-semibold text-deep">
                <CheckCircle2 class="h-4 w-4 shrink-0 text-forest" />
                Profil berhasil disimpan. Anda sudah bisa memesan lapangan sekarang.
            </p>

            <UiButton type="submit" size="lg" variant="primary" class="w-full" :disabled="saving || !canSubmit">
                {{ saving ? 'Saving...' : 'Save profile' }}
            </UiButton>
        </form>
    </div>
</template>
