<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { ArrowLeft, CheckCircle2, Clock, Download, Home, ImagePlus, Upload } from 'lucide-vue-next';
import api, { errMsg } from '../api';
import Receipt from '../components/Receipt.vue';
import { useAuth } from '../stores/auth';
import { courtCode, dateFullEn, range, rupiah, statusLabelEn, statusVariant } from '../format';
import UiBadge from '../components/ui/UiBadge.vue';
import UiButton from '../components/ui/UiButton.vue';
import UiConfirmDialog from '../components/ui/UiConfirmDialog.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuth();

const b = ref(null);
const error = ref('');
const busy = ref(false);
const file = ref(null);
const previewUrl = ref('');
const showCancelDialog = ref(false);
const now = ref(Date.now());
let timer, poll;

async function load() {
    try {
        b.value = (await api.get(`/bookings/${route.params.id}`)).data.data;
    } catch (e) {
        error.value = errMsg(e);
    }
}

onMounted(() => {
    load();
    timer = setInterval(() => (now.value = Date.now()), 1000);
    poll = setInterval(() => ['pending', 'waiting_verification'].includes(b.value?.status) && load(), 8000);
});

onBeforeUnmount(() => {
    clearInterval(timer);
    clearInterval(poll);
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});

const left = computed(() =>
    b.value?.expires_at ? Math.max(0, Math.floor((new Date(b.value.expires_at) - now.value) / 1000)) : 0,
);
const mmss = computed(
    () => `${String(Math.floor(left.value / 60)).padStart(2, '0')}:${String(left.value % 60).padStart(2, '0')}`,
);
const isPass = computed(() => ['confirmed', 'completed'].includes(b.value?.status));
const hasStarted = computed(() => {
    if (!b.value) return false;
    const h = String(b.value.start_hour).padStart(2, '0');
    return new Date(`${b.value.date}T${h}:00:00`).getTime() <= now.value;
});
const cancellable = computed(
    () => ['pending', 'waiting_verification', 'confirmed'].includes(b.value?.status) && !hasStarted.value,
);

const qrDownloadName = computed(() => {
    const img = String(auth.config?.qris_image || '');
    const ext = img.split('.').pop()?.toLowerCase();
    return ['svg', 'png', 'jpg', 'jpeg', 'webp'].includes(ext)
        ? `qr-pembayaran-shuttlehub.${ext}`
        : 'qr-pembayaran-shuttlehub.png';
});

const pageTitle = computed(() => {
    if (!b.value) return 'Booking details';
    if (isPass.value) return 'Court pass';
    if (b.value.status === 'pending') return 'Payment';
    return 'Booking details';
});

const cancelDescription = computed(() => {
    if (!b.value) return '';
    if (b.value.status === 'pending') {
        return 'Slot lapangan akan langsung dilepas agar bisa dipesan pemain lain.';
    }
    if (b.value.status === 'waiting_verification') {
        return 'Pembayaran belum diverifikasi admin sehingga tidak ada refund otomatis (Rp 0). Jika Anda sudah terlanjur transfer, hubungi admin dengan kode booking.';
    }
    const r = b.value.refund_if_cancelled ?? 0;
    if (r > 0) {
        return `Anda berhak atas pengembalian dana ${rupiah(r)} (${auth.config.refund_percent}% dari total). Refund diproses manual oleh admin di luar sistem.`;
    }
    return 'Pembatalan kurang dari 24 jam (H-1) tidak mendapat pengembalian dana (Rp 0). Slot akan langsung dilepas.';
});

function onPickFile(e) {
    const picked = e.target.files?.[0] ?? null;
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    file.value = picked;
    previewUrl.value = picked ? URL.createObjectURL(picked) : '';
}

async function upload() {
    if (!file.value) return;
    busy.value = true;
    error.value = '';
    const fd = new FormData();
    fd.append('proof', file.value);
    try {
        b.value = (await api.post(`/bookings/${b.value.id}/payment`, fd)).data.data;
        file.value = null;
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
            previewUrl.value = '';
        }
    } catch (e) {
        error.value = errMsg(e);
        load();
    } finally {
        busy.value = false;
    }
}

async function confirmCancel() {
    busy.value = true;
    error.value = '';
    try {
        b.value = (await api.post(`/bookings/${b.value.id}/cancel`)).data.data;
        showCancelDialog.value = false;
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-md space-y-5">
        <!-- Top Action Bar -->
        <div class="flex items-center justify-between gap-3">
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5"
                aria-label="Back to my bookings"
                @click="router.push('/bookings')"
            >
                <ArrowLeft class="h-4 w-4" />
            </button>

            <h1 class="font-display text-lg font-bold text-deep">{{ pageTitle }}</h1>

            <RouterLink
                to="/courts"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/12 bg-white text-deep transition hover:bg-forest/5"
                aria-label="Back to home"
            >
                <Home class="h-4 w-4" />
            </RouterLink>
        </div>

        <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ error }}</p>

        <template v-if="b">
            <!-- CONFIRMED / COMPLETED -> Court Pass -->
            <Receipt v-if="isPass" :booking="b" />

            <!-- OTHER STATES -->
            <template v-else>
                <div class="rounded-3xl border border-forest/10 bg-white p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display text-xs font-bold tracking-wide text-sage">{{ b.code }}</span>
                        <UiBadge :variant="statusVariant[b.status]">{{ statusLabelEn[b.status] }}</UiBadge>
                    </div>
                    <h2 class="mt-2 font-display text-2xl font-bold text-deep">
                        {{ courtCode(b.court) }} · {{ range(b.start_hour, b.end_hour) }}
                    </h2>
                    <p class="mt-0.5 text-sm text-sage">{{ dateFullEn(b.date) }}</p>
                    <div class="mt-4 flex items-baseline justify-between border-t border-forest/8 pt-3.5">
                        <span class="text-xs text-sage">Total due</span>
                        <span class="font-display text-xl font-bold text-forest">{{ rupiah(b.total_price) }}</span>
                    </div>
                </div>

                <!-- PENDING PAYMENT (QR + 15m Timer + Upload) -->
                <div v-if="b.status === 'pending'" class="space-y-4 rounded-3xl border border-forest/10 bg-white p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-display text-lg font-bold text-deep">Pay with QR</h3>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-deep px-3.5 py-1.5 font-display text-sm font-bold text-lime">
                            <Clock class="h-3.5 w-3.5" />
                            {{ mmss }}
                        </span>
                    </div>

                    <div
                        v-if="b.payment?.status === 'rejected'"
                        class="rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs leading-relaxed text-red-800"
                    >
                        Bukti sebelumnya ditolak: <strong>{{ b.payment.reject_reason }}</strong>. Unggah bukti yang sesuai sebelum waktu habis.
                    </div>

                    <ol class="list-decimal space-y-1.5 pl-5 text-xs leading-relaxed text-sage">
                        <li>Unduh atau screenshot QR di bawah, lalu pindai lewat aplikasi pembayaran (<strong class="text-deep">QRIS / DANA</strong>).</li>
                        <li>Transfer tepat <strong class="text-deep">{{ rupiah(b.total_price) }}</strong> atas nama <strong class="text-deep">{{ auth.config.merchant_name }}</strong>.</li>
                        <li>Unggah bukti transfer sebelum batas {{ auth.config.pay_minutes }} menit agar slot tidak dilepas otomatis.</li>
                    </ol>

                    <div class="flex flex-col items-center gap-3 rounded-2xl bg-canvas p-4">
                        <img
                            :src="auth.config.qris_image"
                            alt="DANA payment QR Shuttle Hub"
                            class="max-h-80 rounded-2xl border border-forest/10"
                        />
                        <a
                            :href="auth.config.qris_image"
                            :download="qrDownloadName"
                            class="inline-flex items-center gap-1.5 rounded-full border border-forest/15 bg-white px-4 py-2 text-xs font-semibold text-deep transition hover:bg-forest/5"
                        >
                            <Download class="h-3.5 w-3.5 text-forest" />
                            Download QR image
                        </a>
                    </div>

                    <div class="space-y-3 border-t border-forest/8 pt-4">
                        <label class="block text-xs font-semibold text-deep">Payment proof (JPG/PNG, max 2 MB)</label>
                        <label
                            class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-forest/25 bg-canvas/70 p-4 text-center transition hover:border-forest"
                        >
                            <img v-if="previewUrl" :src="previewUrl" alt="Payment proof preview" class="max-h-44 rounded-xl object-contain" />
                            <template v-else>
                                <ImagePlus class="h-6 w-6 text-forest" />
                                <span class="text-xs font-medium text-deep">Tap to choose payment screenshot</span>
                            </template>
                            <span v-if="file" class="text-[11px] text-sage">{{ file.name }}</span>
                            <input type="file" accept="image/png,image/jpeg" class="sr-only" @change="onPickFile" />
                        </label>

                        <UiButton
                            size="lg"
                            variant="primary"
                            class="w-full"
                            :disabled="!file || busy || left === 0"
                            @click="upload"
                        >
                            <Upload class="h-4 w-4" />
                            {{ busy ? 'Submitting...' : 'Submit payment proof' }}
                        </UiButton>
                    </div>
                </div>

                <!-- WAITING VERIFICATION -->
                <div
                    v-else-if="b.status === 'waiting_verification'"
                    class="space-y-2 rounded-3xl border border-forest/10 bg-white p-5 text-sm leading-relaxed text-sage"
                >
                    <div class="flex items-center gap-2 font-display text-base font-bold text-deep">
                        <CheckCircle2 class="h-5 w-5 text-forest" />
                        Payment proof received
                    </div>
                    <p>
                        Admin sedang memeriksa pembayaran Anda. Halaman ini diperbarui otomatis, begitu disetujui tiket lapangan dan QR struk akan langsung muncul di sini.
                    </p>
                </div>

                <!-- EXPIRED -->
                <div v-else-if="b.status === 'expired'" class="space-y-4 rounded-3xl border border-forest/10 bg-white p-5 text-sm text-sage">
                    <p>Batas waktu pembayaran sudah habis sehingga slot kembali dibuka untuk pemain lain.</p>
                    <RouterLink to="/courts" class="block">
                        <UiButton variant="primary" class="w-full">Find another time</UiButton>
                    </RouterLink>
                </div>

                <!-- CANCELLED -->
                <div v-else-if="b.status === 'cancelled'" class="space-y-2 rounded-3xl border border-forest/10 bg-white p-5 text-sm text-deep">
                    <div>
                        Dibatalkan oleh
                        <strong>{{ { customer: 'Anda', admin: 'pengelola', system: 'sistem' }[b.cancelled_by] }}</strong>.
                    </div>
                    <div v-if="b.refund_amount > 0" class="rounded-2xl bg-canvas p-3.5 text-xs leading-relaxed">
                        Nominal pengembalian dana: <strong>{{ rupiah(b.refund_amount) }}</strong>.
                        <span v-if="b.refund_status === 'done'" class="font-semibold text-forest">Status: sudah ditransfer oleh admin.</span>
                        <span v-else class="font-semibold text-amber-800">Status: menunggu transfer manual oleh admin.</span>
                    </div>
                    <p v-else-if="b.payment" class="text-xs text-sage">Tidak ada pengembalian dana sesuai kebijakan pembatalan.</p>
                </div>
            </template>

            <!-- Cancel Action -->
            <div v-if="cancellable" class="space-y-2 pt-2">
                <UiButton variant="danger" size="md" class="w-full" :disabled="busy" @click="showCancelDialog = true">
                    Cancel booking
                </UiButton>
                <p v-if="b.status === 'confirmed'" class="text-center text-[11px] leading-relaxed text-sage">
                    Batal minimal {{ auth.config.refund_min_hours }} jam sebelum main mendapat refund {{ auth.config.refund_percent }}% manual oleh admin. Pembatalan kurang dari 24 jam (H-1) tidak mendapat pengembalian dana.
                </p>
            </div>
        </template>

        <div v-else-if="!error" class="space-y-3">
            <div class="h-44 animate-pulse rounded-3xl bg-white/80" />
            <div class="h-64 animate-pulse rounded-3xl bg-white/80" />
        </div>

        <!-- Reka UI Accessible Confirmation Dialog -->
        <UiConfirmDialog
            v-model:open="showCancelDialog"
            title="Cancel this booking?"
            :description="cancelDescription"
            confirm-label="Yes, cancel"
            cancel-label="Keep booking"
            destructive
            :loading="busy"
            @confirm="confirmCancel"
        />
    </div>
</template>
