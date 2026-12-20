<script setup>
import { RouterLink, RouterView } from 'vue-router';

const tabs = [
    ['/admin', 'Pembayaran & Validasi'],
    ['/admin/bookings', 'Booking'],
    ['/admin/settings', 'Lapangan, Tarif & Libur'],
    ['/admin/reports', 'Laporan'],
];
</script>

<template>
    <div class="space-y-5">
        <nav
            class="no-scrollbar -mx-4 flex items-center gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 sm:pb-0"
            aria-label="Menu admin"
        >
            <RouterLink
                v-for="[to, label] in tabs"
                :key="to"
                :to="to"
                class="inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-full border border-forest/15 bg-white px-4 py-2 text-sm font-semibold text-deep transition hover:bg-forest/5"
                exact-active-class="!border-forest !bg-forest !text-canvas"
            >
                {{ label }}
            </RouterLink>
        </nav>
        <RouterView />
    </div>
</template>
