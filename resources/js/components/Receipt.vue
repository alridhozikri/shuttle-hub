<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import QRCode from 'qrcode';
import { toPng } from 'html-to-image';
import { jsPDF } from 'jspdf';
import { ArrowRight, Download, FileText } from 'lucide-vue-next';
import { courtCode, dateShortEn, range, rupiah, statusLabelEn } from '../format';
import { useAuth } from '../stores/auth';
import UiButton from './ui/UiButton.vue';

const props = defineProps({ booking: { type: Object, required: true } });
const auth = useAuth();
const passRef = ref(null);
const qr = ref('');
const busy = ref(false);

onMounted(async () => {
    qr.value = await QRCode.toDataURL(props.booking.code, {
        margin: 1,
        width: 220,
        color: { dark: '#09271D', light: '#FFFFFF' },
    });
});

const snap = () => toPng(passRef.value, { pixelRatio: 2, backgroundColor: '#F3F4ED' });

async function dlPng() {
    busy.value = true;
    try {
        const a = document.createElement('a');
        a.href = await snap();
        a.download = `shuttlehub-pass-${props.booking.code}.png`;
        a.click();
    } finally {
        busy.value = false;
    }
}

async function dlPdf() {
    busy.value = true;
    try {
        const img = await snap();
        const w = 96;
        const h = (passRef.value.offsetHeight / passRef.value.offsetWidth) * w;
        const pdf = new jsPDF({ unit: 'mm', format: [w + 10, h + 10] });
        pdf.addImage(img, 'PNG', 5, 5, w, h);
        pdf.save(`shuttlehub-pass-${props.booking.code}.pdf`);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <!-- Capturable Court Pass Wrapper -->
        <div ref="passRef" class="space-y-3 rounded-[30px] bg-canvas p-1">
            <!-- Top Editorial Shuttlecock Header Image -->
            <div class="overflow-hidden rounded-[26px] bg-deep">
                <img
                    src="/images/pass-shuttle.jpg"
                    alt="Shuttle Hub badminton shuttlecocks"
                    class="aspect-[16/9] w-full object-cover"
                />
            </div>

            <!-- Signature Forest Green Court Pass Card -->
            <div class="rounded-[28px] bg-forest p-6 text-canvas">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-lime">
                            <span class="h-1.5 w-1.5 rounded-full bg-lime" />
                            {{ statusLabelEn[booking.status] }}
                        </span>
                        <h2 class="mt-2 font-display text-2xl font-bold text-canvas">
                            {{ auth.config?.venue_name ?? 'Shuttle Hub' }}
                        </h2>
                        <p class="mt-0.5 text-sm text-canvas/75">
                            {{ courtCode(booking.court) }} · Indoor
                        </p>
                    </div>
                    <img src="/logos/logo-icon-dark.svg" alt="Shuttle Hub" class="h-10 w-10 shrink-0" />
                </div>

                <div class="my-5 border-t border-dashed border-canvas/25" />

                <dl class="space-y-3 text-sm">
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-canvas/70">{{ dateShortEn(booking.date) }}</dt>
                        <dd class="font-display font-bold text-canvas">{{ range(booking.start_hour, booking.end_hour) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-canvas/70">Player</dt>
                        <dd class="text-right font-semibold text-canvas">{{ booking.customer_name }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-canvas/70">WhatsApp</dt>
                        <dd class="font-medium text-canvas">{{ booking.customer_phone }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-canvas/70">Total paid</dt>
                        <dd class="font-display font-bold text-lime">{{ rupiah(booking.total_price) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-canvas/70">Booking ID</dt>
                        <dd class="font-display font-bold tracking-wide text-canvas">{{ booking.code }}</dd>
                    </div>
                </dl>

                <!-- Embedded QR Validation Strip -->
                <div class="mt-5 flex items-center gap-4 rounded-2xl bg-white p-3.5 text-deep">
                    <img v-if="qr" :src="qr" alt="Booking QR code" class="h-24 w-24 shrink-0 rounded-lg" />
                    <div class="min-w-0 space-y-1">
                        <div class="font-display text-sm font-bold text-deep">Arrival check-in</div>
                        <p class="text-xs leading-relaxed text-sage">
                            Tunjukkan QR atau kode <strong class="text-deep">{{ booking.code }}</strong> ke admin saat tiba di lapangan.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Primary Lime CTA + Secondary Actions -->
        <div class="space-y-2.5">
            <UiButton size="lg" variant="lime" class="w-full justify-between px-6" :disabled="busy" @click="dlPng">
                <span class="inline-flex items-center gap-2">
                    <Download class="h-4 w-4" />
                    {{ busy ? 'Preparing pass...' : 'Download pass (PNG)' }}
                </span>
                <ArrowRight class="h-4 w-4" />
            </UiButton>

            <div class="grid grid-cols-2 gap-2.5">
                <UiButton size="md" variant="surface" :disabled="busy" @click="dlPdf">
                    <FileText class="h-4 w-4 text-forest" />
                    Download PDF
                </UiButton>
                <RouterLink to="/courts" class="block">
                    <UiButton size="md" variant="surface" class="w-full">
                        Find another court
                    </UiButton>
                </RouterLink>
            </div>
        </div>
    </div>
</template>
