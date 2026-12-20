<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { ScanLine } from 'lucide-vue-next';
import api, { errMsg } from '../../api';
import { range, rupiah, tgl, statusLabel } from '../../format';
import UiSheetDialog from '../../components/ui/UiSheetDialog.vue';
import QrScannerDialog from '../../components/QrScannerDialog.vue';

const list = ref([]);
const proofs = ref({});
const error = ref('');
const code = ref('');
const result = ref(null);
const scanOpen = ref(false);

// Reka UI reject modal state
const rejectOpen = ref(false);
const rejectTarget = ref(null);
const rejectReason = ref('');
const rejecting = ref(false);

function revokeProofs() {
    for (const url of Object.values(proofs.value)) {
        URL.revokeObjectURL(url);
    }
    proofs.value = {};
}

async function load() {
    revokeProofs();
    list.value = (await api.get('/admin/payments')).data;
    for (const p of list.value) {
        api.get(`/admin/payments/${p.id}/proof`, { responseType: 'blob' }).then((r) => (proofs.value[p.id] = URL.createObjectURL(r.data)));
    }
}
onMounted(load);
onBeforeUnmount(revokeProofs);

async function verify(p) {
    error.value = '';
    try {
        await api.patch(`/admin/payments/${p.id}/verify`);
        await load();
    } catch (e) {
        error.value = errMsg(e);
    }
}

function openReject(p) {
    rejectTarget.value = p;
    rejectReason.value = '';
    rejectOpen.value = true;
}

async function submitReject() {
    if (!rejectTarget.value || !rejectReason.value.trim()) return;
    rejecting.value = true;
    error.value = '';
    try {
        await api.patch(`/admin/payments/${rejectTarget.value.id}/reject`, { reason: rejectReason.value.trim() });
        rejectOpen.value = false;
        rejectTarget.value = null;
        rejectReason.value = '';
        await load();
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        rejecting.value = false;
    }
}

async function check() {
    if (!code.value.trim()) return;
    result.value = null;
    try {
        result.value = (await api.get(`/admin/bookings/validate/${encodeURIComponent(code.value.trim())}`)).data;
    } catch (e) {
        result.value = e.response?.data ?? { valid: false, reason: errMsg(e) };
    }
}

function onScanned(decoded) {
    code.value = decoded.toUpperCase();
    check();
}
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="space-y-3 lg:col-span-2">
            <h2 class="font-display text-xl font-bold text-deep">Pembayaran menunggu verifikasi ({{ list.length }})</h2>
            <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>
            <p v-if="!list.length" class="rounded-2xl border border-forest/15 bg-white p-5 text-sm text-sage shadow-xs">
                Tidak ada pembayaran yang menunggu.
            </p>
            <div
                v-for="p in list"
                :key="p.id"
                class="flex flex-col gap-4 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:flex-row"
            >
                <a v-if="proofs[p.id]" :href="proofs[p.id]" target="_blank" class="shrink-0">
                    <img :src="proofs[p.id]" alt="Bukti pembayaran" class="h-48 w-full rounded-xl border border-forest/15 object-cover sm:h-40 sm:w-32" />
                </a>
                <div v-else class="grid h-48 w-full shrink-0 place-items-center rounded-xl bg-canvas text-xs text-sage sm:h-40 sm:w-32">Memuat bukti...</div>
                <div class="flex-1 space-y-1 text-sm">
                    <div class="font-mono text-xs text-sage">{{ p.booking.code }}</div>
                    <div class="font-bold text-deep">{{ p.booking.customer_name }} · {{ p.booking.customer_phone }}</div>
                    <div class="text-deep">{{ p.booking.court }} · {{ range(p.booking.start_hour, p.booking.end_hour) }}</div>
                    <div class="text-sage">{{ tgl(p.booking.date) }}</div>
                    <div class="pt-1 font-display text-lg font-bold text-forest">{{ rupiah(p.booking.total_price) }}</div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" class="btn-primary flex-1 !rounded-full !px-5 sm:flex-none" @click="verify(p)">Setujui</button>
                        <button type="button" class="btn-danger flex-1 !rounded-full !px-5 sm:flex-none" @click="openReject(p)">Tolak</button>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold text-deep">Validasi struk</h2>
            <div class="space-y-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs">
                <form class="space-y-2.5" @submit.prevent="check">
                    <input v-model="code" class="input font-mono uppercase" placeholder="Kode booking (BK-...)" required />
                    <button class="btn-primary w-full !rounded-full !py-2.5">Cek</button>
                </form>

                <!-- Live Camera Scan QR (Mobile & Tablet only, hidden on Desktop) -->
                <div class="space-y-2.5 lg:hidden">
                    <div class="flex items-center gap-2 text-[11px] text-sage">
                        <span class="h-px flex-1 bg-forest/12" />
                        <span>atau</span>
                        <span class="h-px flex-1 bg-forest/12" />
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-lime px-5 text-sm font-semibold text-deep transition hover:bg-lime-hover active:scale-[0.99]"
                        @click="scanOpen = true"
                    >
                        <ScanLine class="h-4 w-4" />
                        <span>Scan QR</span>
                    </button>
                </div>

                <p class="text-xs text-sage lg:hidden">Ketik kode booking atau pindai langsung QR pada struk pelanggan.</p>
                <p class="hidden text-xs text-sage lg:block">Ketik kode booking atau scan QR menggunakan pemindai kode.</p>
            </div>
            <div
                v-if="result"
                class="space-y-1 rounded-2xl border p-4 text-sm shadow-xs"
                :class="result.valid ? 'border-forest/35 bg-lime/25 text-deep' : 'border-red-300 bg-red-50 text-red-900'"
            >
                <div class="font-display font-bold" :class="result.valid ? 'text-forest' : 'text-red-700'">
                    {{ result.valid ? 'VALID' : 'TIDAK VALID' }}
                </div>
                <div v-if="result.reason">{{ result.reason }}</div>
                <template v-if="result.booking">
                    <div><b>{{ result.booking.customer_name }}</b> · {{ result.booking.customer_phone }}</div>
                    <div>{{ result.booking.court }} · {{ range(result.booking.start_hour, result.booking.end_hour) }}</div>
                    <div>{{ tgl(result.booking.date) }}</div>
                    <div>Status: {{ statusLabel[result.booking.status] }}</div>
                </template>
            </div>
        </section>

        <!-- Reka UI Dialog: Tolak Pembayaran -->
        <UiSheetDialog
            v-model:open="rejectOpen"
            title="Tolak pembayaran"
            :description="rejectTarget ? `${rejectTarget.booking.code} · ${rejectTarget.booking.customer_name}` : ''"
        >
            <form class="space-y-4" @submit.prevent="submitReject">
                <div>
                    <label for="reject-reason" class="mb-1.5 block text-xs font-semibold text-deep">Alasan penolakan (wajib)</label>
                    <textarea
                        id="reject-reason"
                        v-model="rejectReason"
                        rows="3"
                        class="input resize-none"
                        placeholder="Contoh: Nominal transfer tidak sesuai atau gambar bukti buram"
                        required
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="btn-ghost !rounded-full !border-forest/15 !px-5"
                        :disabled="rejecting"
                        @click="rejectOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="btn-danger !rounded-full !px-5"
                        :disabled="rejecting || !rejectReason.trim()"
                    >
                        {{ rejecting ? 'Memproses...' : 'Tolak pembayaran' }}
                    </button>
                </div>
            </form>
        </UiSheetDialog>
        <!-- Reka UI Dialog: Live Camera QR Scanner (Mobile & Tablet) -->
        <QrScannerDialog v-model:open="scanOpen" @detected="onScanned" />
    </div>
</template>
