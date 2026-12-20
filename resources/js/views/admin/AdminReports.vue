<script setup>
import { onMounted, reactive, ref } from 'vue';
import api, { errMsg } from '../../api';
import { localDate, rupiah } from '../../format';

function defaultRange() {
    const d = new Date();
    return {
        from: localDate(new Date(d.getFullYear(), d.getMonth(), 1)),
        to: localDate(new Date(d.getFullYear(), d.getMonth() + 1, 0)),
    };
}

const f = reactive(defaultRange());
const r = ref(null);
const error = ref('');

async function load() {
    error.value = '';
    try {
        r.value = (await api.get('/admin/reports', { params: f })).data;
    } catch (e) {
        error.value = errMsg(e);
    }
}

function resetMonth() {
    Object.assign(f, defaultRange());
    load();
}

onMounted(load);
</script>

<template>
    <div class="space-y-4">
        <h2 class="font-display text-xl font-bold text-deep">Laporan pemasukan</h2>

        <!-- Responsive Aligned Filter Card -->
        <form
            class="grid grid-cols-2 gap-2.5 rounded-2xl border border-forest/15 bg-white p-3.5 shadow-xs sm:grid-cols-[1fr_1fr_auto] sm:items-end"
            @submit.prevent="load"
        >
            <div>
                <label for="rep-from" class="mb-1 block text-[11px] font-semibold text-sage">Dari tanggal</label>
                <input id="rep-from" v-model="f.from" type="date" class="input" required />
            </div>
            <div>
                <label for="rep-to" class="mb-1 block text-[11px] font-semibold text-sage">Sampai tanggal</label>
                <input id="rep-to" v-model="f.to" type="date" class="input" required />
            </div>
            <div class="col-span-2 flex gap-2 sm:col-span-1">
                <button type="submit" class="btn-primary h-[42px] flex-1 !rounded-full !px-5 sm:flex-none">Tampilkan</button>
                <button
                    type="button"
                    class="btn-ghost h-[42px] shrink-0 !rounded-full !border-forest/15 !px-4"
                    @click="resetMonth"
                >
                    Bulan ini
                </button>
            </div>
        </form>

        <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>

        <template v-if="r">
            <!-- 2x2 Grid on Mobile & Tablet, 4x1 on Desktop -->
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-2xl border border-forest/15 bg-white p-4 shadow-xs">
                    <div class="text-xs text-sage">Pemasukan booking aktif</div>
                    <div class="mt-1 font-display text-lg font-bold text-deep sm:text-xl">{{ rupiah(r.income) }}</div>
                </div>
                <div class="rounded-2xl border border-forest/15 bg-white p-4 shadow-xs">
                    <div class="text-xs text-sage">Dana tertahan batal</div>
                    <div class="mt-1 font-display text-lg font-bold text-deep sm:text-xl">{{ rupiah(r.retained_from_cancellations) }}</div>
                </div>
                <div class="rounded-2xl border border-forest/20 bg-white p-4 shadow-xs">
                    <div class="text-xs text-sage">Pemasukan bersih</div>
                    <div class="mt-1 font-display text-lg font-bold text-forest sm:text-xl">{{ rupiah(r.net_income) }}</div>
                </div>
                <div class="rounded-2xl border border-forest/15 bg-white p-4 shadow-xs">
                    <div class="text-xs text-sage">Jumlah booking</div>
                    <div class="mt-1 font-display text-lg font-bold text-deep sm:text-xl">{{ r.bookings }}</div>
                </div>
            </div>

            <p class="text-xs text-sage">Refund dicatat dikembalikan: {{ rupiah(r.refund_total) }} (sudah tidak termasuk pemasukan).</p>

            <!-- Horizontal-Scrollable Nowrap Table -->
            <div class="overflow-x-auto rounded-2xl border border-forest/15 bg-white shadow-xs">
                <table class="w-full min-w-max border-collapse text-sm">
                    <thead class="border-b border-forest/15 bg-forest/[0.06] text-left text-xs font-semibold text-deep">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3">Lapangan</th>
                            <th class="whitespace-nowrap px-4 py-3">Booking</th>
                            <th class="whitespace-nowrap px-4 py-3">Pemasukan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-forest/12">
                        <tr v-for="c in r.per_court" :key="c.name" class="transition hover:bg-canvas/55">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-deep">{{ c.name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-deep">{{ c.bookings }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-forest">{{ rupiah(c.income) }}</td>
                        </tr>
                        <tr v-if="!r.per_court.length">
                            <td colspan="3" class="whitespace-nowrap p-6 text-center text-sage">Tidak ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
