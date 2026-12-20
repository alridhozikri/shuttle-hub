<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { ArrowRight, CalendarDays, Clock, QrCode } from 'lucide-vue-next';
import api from '../api';
import { courtCode, dateShortEn, range, rupiah, statusLabelEn, statusVariant } from '../format';
import UiBadge from '../components/ui/UiBadge.vue';
import UiButton from '../components/ui/UiButton.vue';

const items = ref([]);
const loading = ref(true);

onMounted(async () => {
    try {
        items.value = (await api.get('/bookings')).data.data;
    } finally {
        loading.value = false;
    }
});

const activeStatuses = ['pending', 'waiting_verification', 'confirmed'];
const activeItems = computed(() => items.value.filter((b) => activeStatuses.includes(b.status)));
const historyItems = computed(() => items.value.filter((b) => !activeStatuses.includes(b.status)));

function ctaHint(status) {
    if (status === 'pending') return 'Pay now';
    if (status === 'waiting_verification') return 'Check status';
    if (status === 'confirmed') return 'View court pass';
    return 'View details';
}
</script>

<template>
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex items-baseline justify-between gap-3">
            <h1 class="font-display text-3xl font-bold tracking-tight text-deep">My bookings</h1>
            <RouterLink to="/courts" class="text-xs font-semibold text-forest underline underline-offset-4 hover:text-deep">
                Book a court
            </RouterLink>
        </div>

        <TabsRoot default-value="active" class="space-y-4">
            <TabsList class="inline-flex rounded-full border border-forest/10 bg-white p-1">
                <TabsTrigger
                    value="active"
                    class="rounded-full px-5 py-2 text-xs font-semibold text-sage transition data-[state=active]:bg-forest data-[state=active]:text-canvas"
                >
                    Active ({{ activeItems.length }})
                </TabsTrigger>
                <TabsTrigger
                    value="history"
                    class="rounded-full px-5 py-2 text-xs font-semibold text-sage transition data-[state=active]:bg-forest data-[state=active]:text-canvas"
                >
                    History ({{ historyItems.length }})
                </TabsTrigger>
            </TabsList>

            <div v-if="loading" class="space-y-3">
                <div v-for="n in 3" :key="n" class="h-28 animate-pulse rounded-2xl bg-white/80" />
            </div>

            <template v-else>
                <TabsContent value="active" class="space-y-3 focus:outline-none">
                    <div
                        v-if="!activeItems.length"
                        class="rounded-3xl border border-forest/10 bg-white p-8 text-center"
                    >
                        <p class="font-display text-lg font-bold text-deep">No active bookings yet</p>
                        <p class="mt-1 text-sm text-sage">Belum ada jadwal main yang aktif. Pilih lapangan favorit Anda dan kunci jam main sebelum penuh.</p>
                        <RouterLink to="/courts" class="mt-5 inline-block">
                            <UiButton variant="primary">
                                Find a court
                                <ArrowRight class="h-4 w-4" />
                            </UiButton>
                        </RouterLink>
                    </div>

                    <RouterLink
                        v-for="b in activeItems"
                        :key="b.id"
                        :to="`/bookings/${b.id}`"
                        class="group block rounded-3xl border border-forest/10 bg-white p-4 transition hover:border-forest/40 sm:p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display text-lg font-bold text-deep">{{ courtCode(b.court) }}</span>
                                    <UiBadge :variant="statusVariant[b.status]">{{ statusLabelEn[b.status] }}</UiBadge>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-sage">
                                    <span class="inline-flex items-center gap-1.5">
                                        <CalendarDays class="h-3.5 w-3.5 text-forest" />
                                        {{ dateShortEn(b.date) }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <Clock class="h-3.5 w-3.5 text-forest" />
                                        {{ range(b.start_hour, b.end_hour) }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-display text-base font-bold text-forest">{{ rupiah(b.total_price) }}</div>
                                <div class="mt-0.5 text-[11px] font-medium text-sage">{{ b.code }}</div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-forest/8 pt-3 text-xs font-semibold text-deep">
                            <span class="inline-flex items-center gap-1.5 text-forest">
                                <QrCode v-if="b.status === 'confirmed'" class="h-3.5 w-3.5" />
                                {{ ctaHint(b.status) }}
                            </span>
                            <ArrowRight class="h-4 w-4 text-sage transition group-hover:translate-x-0.5 group-hover:text-deep" />
                        </div>
                    </RouterLink>
                </TabsContent>

                <TabsContent value="history" class="space-y-3 focus:outline-none">
                    <div
                        v-if="!historyItems.length"
                        class="rounded-3xl border border-forest/10 bg-white p-8 text-center text-sm text-sage"
                    >
                        Belum ada riwayat booking sebelumnya.
                    </div>

                    <RouterLink
                        v-for="b in historyItems"
                        :key="b.id"
                        :to="`/bookings/${b.id}`"
                        class="group block rounded-3xl border border-forest/10 bg-white/85 p-4 transition hover:border-forest/30 sm:p-5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display text-base font-bold text-deep">{{ courtCode(b.court) }}</span>
                                    <UiBadge :variant="statusVariant[b.status]">{{ statusLabelEn[b.status] }}</UiBadge>
                                </div>
                                <div class="mt-1.5 text-xs text-sage">
                                    {{ dateShortEn(b.date) }} · {{ range(b.start_hour, b.end_hour) }} · {{ b.code }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-display text-sm font-bold text-deep">{{ rupiah(b.total_price) }}</div>
                                <div v-if="b.refund_amount > 0" class="mt-0.5 text-[11px] font-medium text-forest">
                                    Refund {{ rupiah(b.refund_amount) }}
                                </div>
                            </div>
                        </div>
                    </RouterLink>
                </TabsContent>
            </template>
        </TabsRoot>
    </div>
</template>
