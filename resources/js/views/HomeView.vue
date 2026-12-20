<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowRight, ArrowUpRight, CalendarDays, Clock } from 'lucide-vue-next';
import api, { errMsg } from '../api';
import { useAuth } from '../stores/auth';
import { addDays, courtCode, dateShortEn, hh, localDate, rupiah } from '../format';
import UiButton from '../components/ui/UiButton.vue';
import UiBadge from '../components/ui/UiBadge.vue';

const auth = useAuth();
const router = useRouter();

const today = computed(() => auth.config?.today ?? localDate());
const maxDate = computed(() => addDays(today.value, auth.config?.max_days_ahead ?? 30));
const date = ref(today.value);
const onlyAvailable = ref(false);
const grid = ref(null);
const loading = ref(true);
const error = ref('');

// 6 curated venue facilities (clean 3x2 grid on mobile)
const facilities = ['Indoor', 'LED Lights', 'Pro Carpet', 'Free Parking', 'Shower', 'Canteen'];

async function load() {
    loading.value = true;
    error.value = '';
    try {
        grid.value = (await api.get('/courts/availability', { params: { date: date.value } })).data;
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(date, load);

const courtsWithMeta = computed(() => {
    if (!grid.value) return [];
    return grid.value.courts.map((c, idx) => {
        const available = c.slots.filter((s) => s.status === 'available');
        const minPrice = available.length
            ? Math.min(...available.map((s) => s.price))
            : Math.min(...c.slots.map((s) => s.price));
        return {
            ...c,
            label: courtCode(c.name, idx),
            available,
            minPrice,
        };
    });
});

const visibleCourts = computed(() =>
    onlyAvailable.value ? courtsWithMeta.value.filter((c) => c.available.length > 0) : courtsWithMeta.value,
);

const availableCourtCount = computed(() => courtsWithMeta.value.filter((c) => c.available.length > 0).length);
const startingPrice = computed(() => {
    if (!courtsWithMeta.value.length) return 50000;
    return Math.min(...courtsWithMeta.value.map((c) => c.minPrice));
});

const firstAvailableCourt = computed(() => courtsWithMeta.value.find((c) => c.available.length > 0) ?? courtsWithMeta.value[0]);

const tariffBannerText = computed(() => {
    if (grid.value?.day_type === 'weekend') {
        return 'Waktunya gasss di akhir pekan atau tanggal merah! Semua jam main berlaku tarif Rp 70.000/jam seharian penuh. Langsung amankan lapangan favoritmu!';
    }
    return 'Lagi hari kerja nih! Main jam 08.00 sampai 15.00 cukup Rp 50.000/jam, lanjut sore sampai tengah malam Rp 60.000/jam. Yuk gas booking sebelum kehabisan!';
});

function openCourt(courtId) {
    router.push({ path: `/courts/${courtId}`, query: { date: date.value } });
}

function scrollToCourts() {
    const el = document.getElementById('daftar-lapangan');
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function handleHeroCta() {
    if (firstAvailableCourt.value && typeof window !== 'undefined' && window.innerWidth >= 1024) {
        openCourt(firstAvailableCourt.value.id);
    } else {
        scrollToCourts();
    }
}
</script>

<template>
    <div class="space-y-8">
        <!-- Top Page Header -->
        <div class="flex items-baseline justify-between gap-4">
            <h1 class="font-display text-3xl font-bold tracking-tight text-deep sm:text-4xl">Find a court</h1>
            <span class="text-sm font-medium text-sage">Shuttle Hub Arena</span>
        </div>

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
            <!-- Left Column: Signature Hero Venue Card -->
            <section class="space-y-4 lg:sticky lg:top-24 lg:col-span-5">
                <div class="group relative aspect-[4/3] overflow-hidden rounded-[28px] bg-deep sm:aspect-[16/10] lg:aspect-[4/4]">
                    <img
                        src="/images/hero-court.jpg"
                        alt="Shuttle Hub indoor badminton court"
                        class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]"
                    />
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-deep/35 via-transparent to-deep/15" />

                    <!-- Top-left Availability Pill -->
                    <div class="absolute left-4 top-4">
                        <UiBadge variant="lime" class="px-3.5 py-1.5 text-xs shadow-sm">
                            <span class="h-1.5 w-1.5 rounded-full bg-deep" />
                            <template v-if="loading">Loading schedule...</template>
                            <template v-else-if="availableCourtCount > 0">Available · {{ availableCourtCount }} courts</template>
                            <template v-else>Fully booked today</template>
                        </UiBadge>
                    </div>

                    <!-- Bottom-right Quick Jump Circular Lime Button -->
                    <button
                        v-if="firstAvailableCourt"
                        type="button"
                        class="absolute bottom-4 right-4 inline-flex h-12 w-12 items-center justify-center rounded-full bg-lime text-deep shadow-md transition hover:scale-105 hover:bg-lime-hover"
                        :aria-label="`Book ${firstAvailableCourt.label}`"
                        @click="openCourt(firstAvailableCourt.id)"
                    >
                        <ArrowUpRight class="h-5 w-5 stroke-[2.25]" />
                    </button>
                </div>

                <!-- Venue Title & Tariff Row (Clean title alone on row 1; price + rate label beneath) -->
                <div class="space-y-4 px-0.5">
                    <div class="space-y-1">
                        <h2 class="font-display text-2xl font-bold text-deep">Shuttle Hub</h2>
                        <div class="flex items-baseline justify-between gap-3">
                            <span class="whitespace-nowrap font-display text-base font-bold text-forest">
                                {{ grid?.day_type === 'weekend' ? `${rupiah(startingPrice)}/hr` : `From ${rupiah(startingPrice)}/hr` }}
                            </span>
                            <span class="text-right text-xs font-medium text-sage">
                                {{ grid?.day_type === 'weekend' ? 'Weekend & holiday rate' : 'Weekday rate' }}
                            </span>
                        </div>
                    </div>

                    <!-- 6 Facilities (3 top + 3 bottom clean grid on mobile) -->
                    <div class="grid grid-cols-3 gap-2">
                        <span
                            v-for="tag in facilities"
                            :key="tag"
                            class="flex items-center justify-center rounded-full border border-forest/10 bg-white px-2.5 py-2 text-center text-xs font-medium text-deep"
                        >
                            {{ tag }}
                        </span>
                    </div>

                    <!-- Primary Forest Green CTA -->
                    <UiButton size="lg" variant="primary" class="w-full justify-between px-6" @click="handleHeroCta">
                        <span>See available times</span>
                        <ArrowRight class="h-4 w-4" />
                    </UiButton>
                </div>
            </section>

            <!-- Right Column: Live 15 Courts Directory -->
            <section id="daftar-lapangan" class="scroll-mt-20 space-y-4 lg:col-span-7">
                <!-- Filter & Date Bar -->
                <div class="flex flex-col gap-3 rounded-2xl border border-forest/10 bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <CalendarDays class="h-4 w-4 shrink-0 text-forest" />
                        <label for="home-date" class="sr-only">Choose date</label>
                        <input
                            id="home-date"
                            v-model="date"
                            type="date"
                            :min="today"
                            :max="maxDate"
                            class="rounded-xl border border-forest/12 bg-canvas px-3 py-1.5 text-sm font-semibold text-deep focus:border-forest focus:outline-none"
                        />
                        <span class="hidden text-xs font-medium text-sage sm:inline">{{ dateShortEn(date) }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 rounded-full bg-canvas p-1">
                        <button
                            type="button"
                            class="flex-1 rounded-full px-3.5 py-1.5 text-xs font-semibold transition sm:flex-none sm:py-1"
                            :class="!onlyAvailable ? 'bg-forest text-canvas' : 'text-sage hover:text-deep'"
                            @click="onlyAvailable = false"
                        >
                            All ({{ courtsWithMeta.length || 15 }})
                        </button>
                        <button
                            type="button"
                            class="flex-1 rounded-full px-3.5 py-1.5 text-xs font-semibold transition sm:flex-none sm:py-1"
                            :class="onlyAvailable ? 'bg-forest text-canvas' : 'text-sage hover:text-deep'"
                            @click="onlyAvailable = true"
                        >
                            Available ({{ availableCourtCount }})
                        </button>
                    </div>
                </div>

                <!-- Interactive Indonesian Tariff Info Banner with Shuttle Hub Icon -->
                <div
                    v-if="grid"
                    class="flex items-start gap-3 rounded-2xl border border-forest/12 bg-lime/25 px-4 py-3 text-xs leading-relaxed font-medium text-deep"
                >
                    <img
                        src="/logos/logo-icon.svg"
                        alt="Shuttle Hub"
                        class="mt-0.5 h-6 w-6 shrink-0"
                    />
                    <span>{{ tariffBannerText }}</span>
                </div>

                <div v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ error }}
                </div>

                <!-- Skeleton Loading -->
                <div v-if="loading" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div
                        v-for="n in 6"
                        :key="n"
                        class="h-36 animate-pulse rounded-2xl border border-forest/8 bg-white/75 p-4"
                    />
                </div>

                <!-- Empty state -->
                <div
                    v-else-if="!visibleCourts.length"
                    class="rounded-3xl border border-forest/10 bg-white p-8 text-center"
                >
                    <p class="font-display text-lg font-bold text-deep">All courts are booked</p>
                    <p class="mt-1 text-sm text-sage">Semua lapangan sudah penuh pada tanggal ini. Coba cek tanggal berikutnya.</p>
                    <div class="mt-4 flex justify-center gap-2">
                        <UiButton size="sm" variant="surface" @click="onlyAvailable = false">Show all</UiButton>
                        <UiButton size="sm" variant="primary" @click="date = addDays(date, 1)">Check tomorrow</UiButton>
                    </div>
                </div>

                <!-- 15 Court Cards Grid -->
                <div v-else class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <button
                        v-for="court in visibleCourts"
                        :key="court.id"
                        type="button"
                        class="group flex flex-col justify-between rounded-2xl border border-forest/10 bg-white p-4 text-left transition hover:border-forest/40 focus-visible:border-forest"
                        @click="openCourt(court.id)"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-display text-lg font-bold text-deep">{{ court.label }}</span>
                                <UiBadge :variant="court.available.length ? 'lime' : 'muted'">
                                    {{ court.available.length ? `${court.available.length} hrs open` : 'Full' }}
                                </UiBadge>
                            </div>

                            <div v-if="court.available.length" class="mt-3 flex flex-wrap gap-1.5">
                                <span
                                    v-for="slot in court.available.slice(0, 4)"
                                    :key="slot.hour"
                                    class="rounded-lg bg-canvas px-2 py-1 text-xs font-semibold text-deep"
                                >
                                    {{ hh(slot.hour) }}
                                </span>
                                <span
                                    v-if="court.available.length > 4"
                                    class="rounded-lg px-1.5 py-1 text-xs font-medium text-sage"
                                >
                                    +{{ court.available.length - 4 }} more
                                </span>
                            </div>
                            <p v-else class="mt-3 flex items-center gap-1.5 text-xs text-sage">
                                <Clock class="h-3.5 w-3.5" />
                                No open slots left on {{ dateShortEn(date) }}
                            </p>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-forest/8 pt-3 text-xs">
                            <span class="font-semibold text-forest">From {{ rupiah(court.minPrice) }}/hr</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-deep transition group-hover:translate-x-0.5">
                                Pick time
                                <ArrowRight class="h-3.5 w-3.5" />
                            </span>
                        </div>
                    </button>
                </div>
            </section>
        </div>
    </div>
</template>
