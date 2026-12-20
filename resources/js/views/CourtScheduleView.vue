<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, ArrowRight, CalendarDays, ChevronDown, Clock } from 'lucide-vue-next';
import api, { errMsg } from '../api';
import { useAuth } from '../stores/auth';
import {
    addDays,
    courtCode,
    dateFullEn,
    hh,
    localDate,
    monthYearEn,
    range,
    rupiah,
    tanggalAngka,
    weekdayShortEn,
} from '../format';
import UiButton from '../components/ui/UiButton.vue';
import UiBadge from '../components/ui/UiBadge.vue';
import UiSheetDialog from '../components/ui/UiSheetDialog.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuth();

const today = computed(() => auth.config?.today ?? localDate());
const maxDays = computed(() => auth.config?.max_days_ahead ?? 30);
const maxHours = computed(() => auth.config?.max_hours ?? 4);
const maxDate = computed(() => addDays(today.value, maxDays.value));

const courtId = computed(() => Number(route.params.id));
const date = ref(
    typeof route.query.date === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(route.query.date)
        ? route.query.date
        : today.value,
);

const grid = ref(null);
const loading = ref(true);
const error = ref('');
const selectedHours = ref([]);
const busy = ref(false);
const showCourtPicker = ref(false);
const showDatePicker = ref(false);
const showPastSlots = ref(false);
const dateStripRef = ref(null);

function scrollStrip(dir) {
    dateStripRef.value?.scrollBy({ left: dir * 240, behavior: 'smooth' });
}

const dateStrip = computed(() => {
    const days = [];
    for (let i = 0; i <= maxDays.value; i++) {
        const ymd = addDays(today.value, i);
        days.push({
            ymd,
            dayName: i === 0 ? 'Today' : weekdayShortEn(ymd),
            dayNum: tanggalAngka(ymd),
        });
    }
    return days;
});

async function load() {
    loading.value = true;
    error.value = '';
    selectedHours.value = [];
    try {
        grid.value = (await api.get('/courts/availability', { params: { date: date.value } })).data;
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        loading.value = false;
    }
}

onMounted(load);
watch(date, (d) => {
    router.replace({ path: `/courts/${courtId.value}`, query: { date: d } });
    load();
});
watch(courtId, () => {
    selectedHours.value = [];
    error.value = '';
});

const courtIndex = computed(() => grid.value?.courts.findIndex((c) => c.id === courtId.value) ?? -1);
const court = computed(() => (courtIndex.value >= 0 ? grid.value.courts[courtIndex.value] : null));
const courtLabel = computed(() => (court.value ? courtCode(court.value.name, courtIndex.value) : courtCode('', courtId.value - 1)));
const pastSlotCount = computed(() => court.value?.slots.filter((s) => s.status === 'past').length ?? 0);
const visibleSlots = computed(() => {
    if (!court.value) return [];
    if (showPastSlots.value || pastSlotCount.value === court.value.slots.length) return court.value.slots;
    return court.value.slots.filter((s) => s.status !== 'past');
});

const startHour = computed(() => (selectedHours.value.length ? Math.min(...selectedHours.value) : null));
const endHour = computed(() => (selectedHours.value.length ? Math.max(...selectedHours.value) + 1 : null));
const totalMinutes = computed(() => selectedHours.value.length * 60);

const totalPrice = computed(() => {
    if (!court.value || !selectedHours.value.length) return 0;
    return court.value.slots
        .filter((s) => selectedHours.value.includes(s.hour))
        .reduce((sum, s) => sum + s.price, 0);
});

const needsProfile = computed(() => Boolean(auth.user && !auth.isAdmin && !auth.isProfileComplete));

const tariffBannerText = computed(() => {
    if (grid.value?.day_type === 'weekend') {
        return 'Waktunya gasss di akhir pekan atau tanggal merah! Semua jam main berlaku tarif Rp 70.000/jam seharian penuh.';
    }
    return 'Lagi hari kerja nih! Main jam 08.00 sampai 15.00 cukup Rp 50.000/jam, lanjut sore sampai tengah malam Rp 60.000/jam.';
});

const ctaLabel = computed(() => {
    if (!selectedHours.value.length) return 'Select a time slot';
    if (busy.value) return 'Creating booking...';
    if (!auth.user) return `Sign in to book · ${rupiah(totalPrice.value)}`;
    if (needsProfile.value) return 'Complete profile to book';
    return `Book for ${rupiah(totalPrice.value)}`;
});

function toggleSlot(slot) {
    if (slot.status !== 'available') return;
    error.value = '';
    const h = slot.hour;
    const cur = selectedHours.value;

    if (!cur.length) {
        selectedHours.value = [h];
        return;
    }
    const min = Math.min(...cur);
    const max = Math.max(...cur);

    if (cur.includes(h)) {
        selectedHours.value = h === min || h === max ? cur.filter((x) => x !== h) : [h];
        return;
    }

    if (h === max + 1 || h === min - 1) {
        if (cur.length >= maxHours.value) {
            error.value = `Maksimal ${maxHours.value} jam berurutan dalam satu booking.`;
            return;
        }
        selectedHours.value = [...cur, h].sort((a, b) => a - b);
    } else {
        selectedHours.value = [h];
    }
}

function switchCourt(id) {
    showCourtPicker.value = false;
    router.push({ path: `/courts/${id}`, query: { date: date.value } });
}

async function submitBooking() {
    if (!selectedHours.value.length || !court.value) return;
    if (!auth.user) {
        router.push({ path: '/login', query: { redirect: route.fullPath } });
        return;
    }
    if (!auth.isProfileComplete) {
        router.push({ path: '/profile', query: { welcome: '1', redirect: route.fullPath } });
        return;
    }

    busy.value = true;
    error.value = '';
    try {
        const { data } = await api.post('/bookings', {
            court_id: court.value.id,
            date: date.value,
            start_hour: startHour.value,
            hours: selectedHours.value.length,
        });
        router.push(`/bookings/${data.data.id}`);
    } catch (e) {
        error.value = errMsg(e);
        if (e.response?.status === 409) load();
    } finally {
        busy.value = false;
    }
}

function statusMeta(status) {
    return {
        booked: 'Booked',
        blocked: 'Closed',
        past: 'Past',
    }[status] ?? '';
}
</script>

<template>
    <div class="mx-auto max-w-xl pb-2 lg:max-w-5xl lg:pb-4">
        <!-- Top Action Bar -->
        <div class="mb-5 flex items-center justify-between gap-3">
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5"
                aria-label="Back to courts"
                @click="router.push('/courts')"
            >
                <ArrowLeft class="h-4 w-4" />
            </button>

            <h1 class="font-display text-lg font-bold text-deep sm:text-xl">Choose a time</h1>

            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5"
                aria-label="Pick another date"
                @click="showDatePicker = true"
            >
                <CalendarDays class="h-4 w-4" />
            </button>
        </div>

        <div class="grid grid-cols-1 gap-7 lg:grid-cols-12 lg:items-start">
            <!-- Left Column: Court Banner + Info + Desktop Summary -->
            <div class="space-y-4 lg:sticky lg:top-24 lg:col-span-5">
                <div class="relative aspect-[16/9] overflow-hidden rounded-[24px] bg-deep">
                    <img src="/images/court-banner.jpg" :alt="courtLabel" class="h-full w-full object-cover" />
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-deep/45 via-transparent to-transparent" />
                    <button
                        type="button"
                        class="absolute bottom-3.5 left-3.5 inline-flex items-center gap-1.5 rounded-full bg-lime px-4 py-1.5 text-xs font-bold text-deep shadow-sm transition hover:bg-lime-hover"
                        @click="showCourtPicker = true"
                    >
                        <span>{{ courtLabel }}</span>
                        <ChevronDown class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- Venue Name & Month Row -->
                <div class="flex items-baseline justify-between gap-2 px-0.5">
                    <div>
                        <h2 class="font-display text-2xl font-bold text-deep">Shuttle Hub</h2>
                        <button
                            type="button"
                            class="mt-0.5 text-xs font-semibold text-forest underline underline-offset-4 hover:text-deep"
                            @click="showCourtPicker = true"
                        >
                            Switch court (1-15)
                        </button>
                    </div>
                    <span class="text-sm font-medium text-sage">{{ monthYearEn(date) }}</span>
                </div>

                <!-- Indonesian Tariff Banner with Shuttle Hub Icon -->
                <div class="flex items-start gap-3 rounded-2xl border border-forest/12 bg-lime/25 p-3.5 text-xs leading-relaxed font-medium text-deep">
                    <img src="/logos/logo-icon.svg" alt="Shuttle Hub" class="mt-0.5 h-6 w-6 shrink-0" />
                    <span>{{ tariffBannerText }}</span>
                </div>

                <!-- Profile Incomplete Warning (Indonesian info) -->
                <div
                    v-if="needsProfile"
                    class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-950"
                >
                    Profil Anda belum lengkap. Lengkapi nama lengkap, tanggal lahir, jenis kelamin, dan nomor WhatsApp dulu supaya bisa booking lapangan.
                </div>

                <!-- Desktop Booking Summary Card -->
                <div class="hidden rounded-3xl border border-forest/12 bg-white p-5 lg:block">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-sage">Court</span>
                        <span class="font-semibold text-deep">{{ courtLabel }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span class="text-sage">Date</span>
                        <span class="font-semibold text-deep">{{ dateFullEn(date) }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span class="text-sage">Time</span>
                        <span class="font-semibold text-deep">
                            {{ selectedHours.length ? `${range(startHour, endHour)} (${selectedHours.length} hr)` : 'Not selected' }}
                        </span>
                    </div>

                    <div class="my-4 border-t border-dashed border-forest/15" />

                    <div class="flex items-baseline justify-between">
                        <span class="text-sm text-sage">Total</span>
                        <span class="font-display text-2xl font-bold text-forest">{{ rupiah(totalPrice) }}</span>
                    </div>

                    <UiButton
                        size="lg"
                        variant="primary"
                        class="mt-5 w-full justify-between px-6"
                        :disabled="!selectedHours.length || busy"
                        @click="submitBooking"
                    >
                        <span>{{ ctaLabel }}</span>
                        <ArrowRight class="h-4 w-4" />
                    </UiButton>
                    <p class="mt-2.5 text-center text-[11px] text-sage">
                        Batas bayar {{ auth.config?.pay_minutes ?? 15 }} menit setelah booking dibuat.
                    </p>
                </div>
            </div>

            <!-- Right Column: Horizontal Date Strip + Time Slots Grid -->
            <div class="space-y-6 lg:col-span-7">
                <!-- Horizontal Scrollable Date Strip -->
                <div class="relative flex items-center gap-2">
                    <button
                        type="button"
                        class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5 lg:inline-flex"
                        aria-label="Previous dates"
                        @click="scrollStrip(-1)"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </button>
                    <div ref="dateStripRef" class="no-scrollbar -mx-4 flex flex-1 gap-2.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                        <button
                            v-for="item in dateStrip"
                            :key="item.ymd"
                            type="button"
                            class="flex w-[64px] shrink-0 flex-col items-center justify-center rounded-2xl border py-3 transition"
                            :class="
                                date === item.ymd
                                    ? 'border-forest bg-forest text-canvas shadow-sm'
                                    : 'border-forest/10 bg-white text-deep hover:border-forest/35'
                            "
                            @click="date = item.ymd"
                        >
                            <span class="text-[11px] font-medium" :class="date === item.ymd ? 'text-lime' : 'text-sage'">
                                {{ item.dayName }}
                            </span>
                            <span class="font-display mt-1 text-xl font-bold leading-none">
                                {{ item.dayNum }}
                            </span>
                        </button>
                    </div>
                    <button
                        type="button"
                        class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5 lg:inline-flex"
                        aria-label="Next dates"
                        @click="scrollStrip(1)"
                    >
                        <ArrowRight class="h-4 w-4" />
                    </button>
                </div>

                <!-- Start Time Header -->
                <div class="flex items-baseline justify-between gap-2">
                    <h3 class="font-display text-lg font-bold text-deep">Start time</h3>
                    <span class="text-xs font-semibold" :class="selectedHours.length ? 'text-forest' : 'text-sage'">
                        <template v-if="selectedHours.length">
                            {{ totalMinutes }} min · {{ range(startHour, endHour) }}
                        </template>
                        <template v-else>
                            Up to {{ maxHours }} hrs in a row
                        </template>
                    </span>
                </div>

                <div v-if="error" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ error }}
                </div>

                <!-- Loading Slots -->
                <div v-if="loading" class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                    <div v-for="n in 12" :key="n" class="h-16 animate-pulse rounded-2xl bg-white/80" />
                </div>

                <!-- Court Not Found -->
                <div v-else-if="!court" class="rounded-3xl border border-forest/10 bg-white p-8 text-center">
                    <p class="font-display text-lg font-bold text-deep">Court not found</p>
                    <UiButton class="mt-4" size="sm" @click="router.push('/courts')">Back to home</UiButton>
                </div>

                <!-- Hourly Time Tiles -->
                <div v-else class="space-y-3">
                    <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                        <button
                            v-for="slot in visibleSlots"
                            :key="slot.hour"
                            type="button"
                            :disabled="slot.status !== 'available'"
                            class="flex flex-col items-center justify-center rounded-2xl border px-2 py-3.5 transition"
                            :class="[
                                selectedHours.includes(slot.hour)
                                    ? 'border-lime bg-lime text-deep shadow-sm'
                                    : slot.status === 'available'
                                      ? 'border-forest/10 bg-white text-deep hover:border-forest/40'
                                      : 'cursor-not-allowed border-transparent bg-sage-soft/65 text-sage/60',
                            ]"
                            @click="toggleSlot(slot)"
                        >
                            <span
                                class="font-display text-base font-bold leading-none"
                                :class="slot.status !== 'available' ? 'line-through' : ''"
                            >
                                {{ hh(slot.hour) }}
                            </span>
                            <span
                                class="mt-1.5 text-[11px] font-medium"
                                :class="selectedHours.includes(slot.hour) ? 'font-semibold text-deep/85' : 'text-sage'"
                            >
                                <template v-if="slot.status === 'available'">{{ slot.price / 1000 }}k</template>
                                <template v-else>{{ statusMeta(slot.status) }}</template>
                            </span>
                        </button>
                    </div>

                    <button
                        v-if="pastSlotCount > 0 && pastSlotCount < court.slots.length"
                        type="button"
                        class="text-xs font-medium text-sage underline underline-offset-4 hover:text-deep"
                        @click="showPastSlots = !showPastSlots"
                    >
                        {{ showPastSlots ? 'Hide past slots' : `Show ${pastSlotCount} past slots` }}
                    </button>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-4 pt-1 text-xs text-sage">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded border border-forest/20 bg-white" /> Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-lime" /> Selected
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded bg-sage-soft" /> Unavailable
                    </span>
                </div>
            </div>
        </div>

        <!-- Mobile & Tablet Sticky Bottom Booking Bar -->
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-forest/10 bg-canvas/95 px-4 py-3.5 backdrop-blur-md lg:hidden">
            <div class="mx-auto max-w-xl space-y-2">
                <div v-if="selectedHours.length" class="flex items-center justify-between px-1 text-xs">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-deep">
                        <Clock class="h-3.5 w-3.5 text-forest" />
                        {{ courtLabel }} · {{ range(startHour, endHour) }}
                    </span>
                    <span class="font-medium text-sage">{{ selectedHours.length }} hr</span>
                </div>
                <UiButton
                    size="lg"
                    variant="primary"
                    class="w-full justify-between px-6 shadow-md"
                    :disabled="!selectedHours.length || busy"
                    @click="submitBooking"
                >
                    <span>{{ ctaLabel }}</span>
                    <ArrowRight class="h-4 w-4" />
                </UiButton>
            </div>
        </div>

        <!-- Reka UI Dialog: Switch Court (1 - 15) -->
        <UiSheetDialog
            v-model:open="showCourtPicker"
            title="Switch court"
            :description="`Availability on ${dateFullEn(date)}`"
        >
            <div v-if="grid" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                <button
                    v-for="(c, idx) in grid.courts"
                    :key="c.id"
                    type="button"
                    class="flex flex-col items-start rounded-2xl border p-3 text-left transition"
                    :class="
                        c.id === courtId
                            ? 'border-forest bg-forest text-canvas'
                            : 'border-forest/10 bg-white text-deep hover:border-forest/40'
                    "
                    @click="switchCourt(c.id)"
                >
                    <span class="font-display text-sm font-bold">{{ courtCode(c.name, idx) }}</span>
                    <span class="mt-1 text-xs" :class="c.id === courtId ? 'text-lime' : 'text-sage'">
                        {{ c.slots.filter((s) => s.status === 'available').length }} hrs open
                    </span>
                </button>
            </div>
        </UiSheetDialog>

        <!-- Reka UI Dialog: Quick Date Jump -->
        <UiSheetDialog
            v-model:open="showDatePicker"
            title="Jump to date"
            :description="`Booking tersedia hingga ${maxDays} hari ke depan.`"
        >
            <div class="space-y-4">
                <input
                    v-model="date"
                    type="date"
                    :min="today"
                    :max="maxDate"
                    class="input text-base font-semibold"
                    @change="showDatePicker = false"
                />
                <div class="flex flex-wrap gap-2">
                    <UiBadge
                        v-for="(offset, label) in { Today: 0, Tomorrow: 1, '+3 days': 3, '+7 days': 7 }"
                        :key="label"
                        variant="soft"
                        class="cursor-pointer px-3.5 py-2 hover:bg-lime/40"
                        @click="date = addDays(today, offset); showDatePicker = false"
                    >
                        {{ label }}
                    </UiBadge>
                </div>
            </div>
        </UiSheetDialog>
    </div>
</template>
