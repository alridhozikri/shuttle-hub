<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api, { errMsg } from '../../api';
import { hh, localDate, range, rupiah, statusColor, statusLabel } from '../../format';
import UiConfirmDialog from '../../components/ui/UiConfirmDialog.vue';

const list = ref([]);
const courts = ref([]);
const error = ref('');
const filter = reactive({ status: '', date: '', q: '', refund: '' });
const form = reactive({ court_id: '', date: localDate(), start_hour: 8, hours: 1, customer_name: '', customer_phone: '' });
const showForm = ref(false);

// Reka UI cancel confirm state
const cancelOpen = ref(false);
const cancelTarget = ref(null);
const cancelling = ref(false);

const hasActiveFilter = computed(() => Boolean(filter.q || filter.date || filter.status || filter.refund));

const cancelDescription = computed(() => {
    if (!cancelTarget.value) return '';
    const b = cancelTarget.value;
    const confirmed = b.status === 'confirmed';
    return confirmed
        ? `Booking ${b.code} atas nama ${b.customer_name} akan dibatalkan dan slot langsung dilepas. Pelanggan berhak atas refund 100% sebesar ${rupiah(b.total_price)}.`
        : `Booking ${b.code} atas nama ${b.customer_name} akan dibatalkan dan slot langsung dilepas kembali (refund otomatis Rp 0 karena pembayaran belum terkonfirmasi).`;
});

async function load() {
    const params = Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
    list.value = (await api.get('/admin/bookings', { params })).data.data;
}

function resetFilter() {
    filter.q = '';
    filter.date = '';
    filter.status = '';
    filter.refund = '';
    load();
}

onMounted(async () => {
    courts.value = (await api.get('/admin/courts')).data.filter((c) => c.is_active);
    form.court_id = courts.value[0]?.id ?? '';
    load();
});

async function create() {
    error.value = '';
    try {
        await api.post('/admin/bookings', form);
        showForm.value = false;
        form.customer_name = form.customer_phone = '';
        load();
    } catch (e) {
        error.value = errMsg(e);
    }
}

function openCancel(b) {
    cancelTarget.value = b;
    cancelOpen.value = true;
}

async function confirmCancel() {
    if (!cancelTarget.value) return;
    cancelling.value = true;
    error.value = '';
    try {
        await api.post(`/admin/bookings/${cancelTarget.value.id}/cancel`);
        cancelOpen.value = false;
        cancelTarget.value = null;
        await load();
    } catch (e) {
        error.value = errMsg(e);
    } finally {
        cancelling.value = false;
    }
}

async function refunded(b) {
    error.value = '';
    try {
        await api.patch(`/admin/bookings/${b.id}/refund`);
        load();
    } catch (e) {
        error.value = errMsg(e);
    }
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-display text-xl font-bold text-deep">Semua booking</h2>
            <button type="button" class="btn-primary w-full !rounded-full !px-5 sm:w-auto" @click="showForm = !showForm">
                {{ showForm ? 'Tutup form manual' : '+ Booking manual (walk-in)' }}
            </button>
        </div>

        <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>

        <!-- Manual Walk-in Booking Form -->
        <form
            v-if="showForm"
            class="grid grid-cols-1 gap-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-3"
            @submit.prevent="create"
        >
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-sage">Lapangan</label>
                <select v-model="form.court_id" class="input">
                    <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-sage">Tanggal main</label>
                <input v-model="form.date" type="date" class="input" :min="localDate()" required />
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-sage">Jam mulai & durasi</label>
                <div class="grid grid-cols-2 gap-2">
                    <select v-model.number="form.start_hour" class="input">
                        <option v-for="h in 16" :key="h" :value="h + 7">{{ hh(h + 7) }}</option>
                    </select>
                    <select v-model.number="form.hours" class="input">
                        <option v-for="h in 4" :key="h" :value="h">{{ h }} jam</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-sage">Nama pelanggan</label>
                <input v-model="form.customer_name" class="input" placeholder="Nama lengkap" required />
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-sage">Nomor HP / WhatsApp</label>
                <input v-model="form.customer_phone" class="input" inputmode="tel" placeholder="081234567890" required />
            </div>
            <div class="flex items-end">
                <button class="btn-primary h-[42px] w-full !rounded-full">Simpan (langsung terkonfirmasi)</button>
            </div>
        </form>

        <!-- Responsive Aligned Filter Card -->
        <form
            class="grid grid-cols-2 gap-2.5 rounded-2xl border border-forest/15 bg-white p-3.5 shadow-xs md:grid-cols-6 lg:grid-cols-12 lg:items-end"
            @submit.prevent="load"
        >
            <div class="col-span-2 md:col-span-3 lg:col-span-4">
                <label for="f-q" class="mb-1 block text-[11px] font-semibold text-sage">Cari</label>
                <input id="f-q" v-model="filter.q" class="input" placeholder="Kode booking, nama, atau HP" />
            </div>

            <div class="col-span-1 md:col-span-3 lg:col-span-2">
                <label for="f-date" class="mb-1 block text-[11px] font-semibold text-sage">Tanggal</label>
                <input id="f-date" v-model="filter.date" type="date" class="input" />
            </div>

            <div class="col-span-1 md:col-span-2 lg:col-span-2">
                <label for="f-status" class="mb-1 block text-[11px] font-semibold text-sage">Status</label>
                <select id="f-status" v-model="filter.status" class="input">
                    <option value="">Semua status</option>
                    <option v-for="(l, k) in statusLabel" :key="k" :value="k">{{ l }}</option>
                </select>
            </div>

            <div class="col-span-2 md:col-span-2 lg:col-span-2">
                <label for="f-refund" class="mb-1 block text-[11px] font-semibold text-sage">Refund</label>
                <select id="f-refund" v-model="filter.refund" class="input">
                    <option value="">Semua refund</option>
                    <option value="pending">Refund menunggu</option>
                    <option value="done">Refund selesai</option>
                </select>
            </div>

            <div class="col-span-2 flex gap-2 md:col-span-2 md:items-end lg:col-span-2">
                <button type="submit" class="btn-primary h-[42px] flex-1 !rounded-full !px-4">Terapkan</button>
                <button
                    v-if="hasActiveFilter"
                    type="button"
                    class="btn-ghost h-[42px] shrink-0 !rounded-full !border-forest/15 !px-3.5"
                    @click="resetFilter"
                >
                    Reset
                </button>
            </div>
        </form>

        <!-- Horizontal-Scrollable Table (strict nowrap cells, no vertical line-breaking) -->
        <div class="overflow-x-auto rounded-2xl border border-forest/15 bg-white shadow-xs">
            <table class="w-full min-w-max border-collapse text-sm">
                <thead class="border-b border-forest/15 bg-forest/[0.06] text-left text-xs font-semibold text-deep">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">Kode</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Pelanggan</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Lapangan / Jam</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Tanggal</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Total</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Status</th>
                        <th class="whitespace-nowrap px-3.5 py-3">Refund</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-forest/12">
                    <tr v-for="b in list" :key="b.id" class="transition hover:bg-canvas/55">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-deep">
                            <div>{{ b.code }}</div>
                            <div v-if="b.source === 'manual'" class="text-[10px] text-sage">walk-in</div>
                        </td>
                        <td class="whitespace-nowrap px-3.5 py-3 font-medium text-deep">
                            <div>{{ b.customer_name }}</div>
                            <div class="text-xs font-normal text-sage">{{ b.customer_phone }}</div>
                        </td>
                        <td class="whitespace-nowrap px-3.5 py-3 text-deep">
                            <div>{{ b.court }}</div>
                            <div class="text-xs text-sage">{{ range(b.start_hour, b.end_hour) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-3.5 py-3 text-deep">{{ b.date }}</td>
                        <td class="whitespace-nowrap px-3.5 py-3 font-semibold text-forest">{{ rupiah(b.total_price) }}</td>
                        <td class="whitespace-nowrap px-3.5 py-3">
                            <span class="badge whitespace-nowrap" :class="statusColor[b.status]">{{ statusLabel[b.status] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-3.5 py-3 text-deep">
                            <template v-if="b.refund_amount > 0">
                                <span>{{ rupiah(b.refund_amount) }}</span>
                                <button
                                    v-if="b.refund_status === 'pending'"
                                    type="button"
                                    class="ml-2 text-xs font-semibold text-forest underline"
                                    @click="refunded(b)"
                                >
                                    tandai sudah ditransfer
                                </button>
                                <span v-else class="ml-2 text-xs font-semibold text-forest">selesai</span>
                            </template>
                            <span v-else class="text-sage/50">-</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <button
                                v-if="['pending', 'waiting_verification', 'confirmed'].includes(b.status)"
                                type="button"
                                class="text-xs font-semibold text-red-600 underline hover:text-red-800"
                                @click="openCancel(b)"
                            >
                                Batalkan
                            </button>
                            <span v-else class="text-sage/40">-</span>
                        </td>
                    </tr>
                    <tr v-if="!list.length">
                        <td colspan="8" class="whitespace-nowrap p-6 text-center text-sage">Tidak ada data.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Reka UI Dialog: Batalkan Booking -->
        <UiConfirmDialog
            v-model:open="cancelOpen"
            title="Batalkan booking?"
            :description="cancelDescription"
            confirm-label="Ya, batalkan"
            cancel-label="Kembali"
            destructive
            :loading="cancelling"
            @confirm="confirmCancel"
        />
    </div>
</template>
