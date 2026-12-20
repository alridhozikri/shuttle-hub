<script setup>
import { onMounted, reactive, ref } from 'vue';
import api, { errMsg } from '../../api';
import { hh, localDate, rupiah } from '../../format';
import UiSheetDialog from '../../components/ui/UiSheetDialog.vue';

const courts = ref([]), rules = ref([]), holidays = ref([]), blocks = ref([]);
const error = ref('');
const newCourt = ref('');
const hol = reactive({ date: '', name: '' });
const blk = reactive({ court_id: '', date: localDate(), start_hour: 8, end_hour: 9, reason: '' });

// Reka UI modal states
const renameOpen = ref(false);
const renameTarget = ref(null);
const renameValue = ref('');
const savingRename = ref(false);

const priceOpen = ref(false);
const priceTarget = ref(null);
const priceValue = ref('');
const savingPrice = ref(false);

const run = async (fn) => {
    error.value = '';
    try {
        await fn();
        await load();
    } catch (e) {
        error.value = errMsg(e);
    }
};

async function load() {
    [courts.value, rules.value, holidays.value, blocks.value] = (
        await Promise.all(['courts', 'pricing-rules', 'holidays', 'blocked-slots'].map((p) => api.get(`/admin/${p}`)))
    ).map((r) => r.data);
}
onMounted(load);

const addCourt = () => run(async () => { await api.post('/admin/courts', { name: newCourt.value }); newCourt.value = ''; });
const toggle = (c) => run(() => api.patch(`/admin/courts/${c.id}`, { is_active: !c.is_active }));
const addHoliday = () => run(async () => { await api.post('/admin/holidays', hol); hol.date = hol.name = ''; });
const delHoliday = (h) => run(() => api.delete(`/admin/holidays/${h.id}`));
const addBlock = () => run(async () => { await api.post('/admin/blocked-slots', { ...blk, court_id: blk.court_id || null }); blk.reason = ''; });
const delBlock = (b) => run(() => api.delete(`/admin/blocked-slots/${b.id}`));

function openRename(c) {
    renameTarget.value = c;
    renameValue.value = c.name;
    renameOpen.value = true;
}

async function submitRename() {
    if (!renameTarget.value || !renameValue.value.trim()) return;
    savingRename.value = true;
    await run(async () => {
        await api.patch(`/admin/courts/${renameTarget.value.id}`, { name: renameValue.value.trim() });
        renameOpen.value = false;
        renameTarget.value = null;
    });
    savingRename.value = false;
}

function openPrice(r) {
    priceTarget.value = r;
    priceValue.value = String(r.price);
    priceOpen.value = true;
}

async function submitPrice() {
    if (!priceTarget.value || priceValue.value === '') return;
    savingPrice.value = true;
    await run(async () => {
        await api.patch(`/admin/pricing-rules/${priceTarget.value.id}`, { price: Number(priceValue.value) });
        priceOpen.value = false;
        priceTarget.value = null;
    });
    savingPrice.value = false;
}
</script>

<template>
    <div class="space-y-6">
        <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ error }}</p>

        <!-- Tarif per jam -->
        <section class="space-y-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:p-5">
            <div>
                <h2 class="font-display text-lg font-bold text-deep">Tarif per jam</h2>
                <p class="text-xs text-sage">Perubahan hanya berlaku untuk booking baru.</p>
            </div>
            <div class="divide-y divide-forest/12 border-t border-forest/12">
                <div
                    v-for="r in rules"
                    :key="r.id"
                    class="flex flex-col gap-1 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <span class="text-deep">
                        {{ r.day_type === 'weekday' ? 'Senin - Jumat' : 'Sabtu - Minggu & libur nasional' }} · {{ hh(r.start_hour) }} - {{ hh(r.end_hour) }}
                    </span>
                    <span class="flex items-center justify-between gap-3 sm:justify-end">
                        <b class="text-forest">{{ rupiah(r.price) }}</b>
                        <button type="button" class="text-xs font-semibold text-forest underline hover:text-deep" @click="openPrice(r)">
                            ubah
                        </button>
                    </span>
                </div>
            </div>
        </section>

        <!-- Lapangan -->
        <section class="space-y-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:p-5">
            <h2 class="font-display text-lg font-bold text-deep">Lapangan ({{ courts.length }})</h2>
            <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="addCourt">
                <input v-model="newCourt" class="input" placeholder="Nama lapangan baru" required />
                <button class="btn-primary h-[42px] shrink-0 !rounded-full !px-5">Tambah</button>
            </form>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="c in courts"
                    :key="c.id"
                    class="flex items-center justify-between gap-2 rounded-xl border border-forest/12 px-3.5 py-2.5 text-sm transition"
                    :class="c.is_active ? 'bg-canvas/45 text-deep' : 'bg-sage-soft/60 text-sage'"
                >
                    <span class="truncate font-medium">{{ c.name }}</span>
                    <span class="shrink-0 space-x-2.5 whitespace-nowrap text-xs">
                        <button type="button" class="font-semibold text-forest underline" @click="openRename(c)">nama</button>
                        <button type="button" class="underline" @click="toggle(c)">{{ c.is_active ? 'nonaktifkan' : 'aktifkan' }}</button>
                    </span>
                </div>
            </div>
        </section>

        <!-- Hari libur nasional -->
        <section class="space-y-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:p-5">
            <h2 class="font-display text-lg font-bold text-deep">Hari libur nasional (tarif weekend)</h2>
            <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-[170px_1fr_auto]" @submit.prevent="addHoliday">
                <input v-model="hol.date" type="date" class="input" required />
                <input v-model="hol.name" class="input" placeholder="Keterangan hari libur" required />
                <button class="btn-primary h-[42px] !rounded-full !px-5">Tambah</button>
            </form>
            <div class="grid grid-cols-1 gap-x-6 text-sm md:grid-cols-2">
                <div v-for="h in holidays" :key="h.id" class="flex items-center justify-between gap-3 border-b border-forest/10 py-2">
                    <span class="min-w-0 truncate text-deep">
                        <span class="font-mono text-xs text-sage">{{ h.date }}</span> · {{ h.name }}
                    </span>
                    <button type="button" class="shrink-0 text-xs font-semibold text-red-600 underline" @click="delHoliday(h)">hapus</button>
                </div>
            </div>
        </section>

        <!-- Blokir slot -->
        <section class="space-y-3 rounded-2xl border border-forest/15 bg-white p-4 shadow-xs sm:p-5">
            <h2 class="font-display text-lg font-bold text-deep">Blokir slot (perawatan / turnamen)</h2>
            <form class="grid grid-cols-2 gap-2.5 md:grid-cols-6" @submit.prevent="addBlock">
                <div class="col-span-2 md:col-span-2">
                    <label class="mb-1 block text-[11px] font-semibold text-sage">Lapangan</label>
                    <select v-model="blk.court_id" class="input">
                        <option value="">Semua lapangan</option>
                        <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div class="col-span-2 md:col-span-2">
                    <label class="mb-1 block text-[11px] font-semibold text-sage">Tanggal</label>
                    <input v-model="blk.date" type="date" class="input" :min="localDate()" required />
                </div>
                <div class="col-span-1">
                    <label class="mb-1 block text-[11px] font-semibold text-sage">Mulai</label>
                    <select v-model.number="blk.start_hour" class="input">
                        <option v-for="h in 16" :key="h" :value="h + 7">{{ hh(h + 7) }}</option>
                    </select>
                </div>
                <div class="col-span-1">
                    <label class="mb-1 block text-[11px] font-semibold text-sage">Selesai</label>
                    <select v-model.number="blk.end_hour" class="input">
                        <option v-for="h in 16" :key="h" :value="h + 8">{{ hh(h + 8) }}</option>
                    </select>
                </div>
                <input v-model="blk.reason" class="input col-span-2 md:col-span-5" placeholder="Alasan blokir (mis. perawatan lantai / turnamen)" required />
                <button class="btn-primary col-span-2 h-[42px] !rounded-full md:col-span-1">Blokir</button>
            </form>
            <div v-if="blocks.length" class="divide-y divide-forest/10 border-t border-forest/10 pt-1">
                <div v-for="b in blocks" :key="b.id" class="flex items-start justify-between gap-3 py-2.5 text-sm">
                    <span class="text-deep">
                        <span class="font-mono text-xs text-sage">{{ b.date }}</span> · {{ hh(b.start_hour) }} - {{ hh(b.end_hour) }} · {{ b.court?.name ?? 'Semua lapangan' }} · {{ b.reason }}
                    </span>
                    <button type="button" class="shrink-0 text-xs font-semibold text-red-600 underline" @click="delBlock(b)">buka</button>
                </div>
            </div>
        </section>

        <!-- Reka UI Dialog: Ubah Nama Lapangan -->
        <UiSheetDialog v-model:open="renameOpen" title="Ubah nama lapangan" description="Masukkan nama baru untuk lapangan ini.">
            <form class="space-y-4" @submit.prevent="submitRename">
                <div>
                    <label for="court-rename" class="mb-1.5 block text-xs font-semibold text-deep">Nama lapangan</label>
                    <input id="court-rename" v-model="renameValue" type="text" class="input" maxlength="60" required />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-ghost !rounded-full !border-forest/15 !px-5" :disabled="savingRename" @click="renameOpen = false">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary !rounded-full !px-5" :disabled="savingRename || !renameValue.trim()">
                        {{ savingRename ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </UiSheetDialog>

        <!-- Reka UI Dialog: Ubah Tarif per Jam -->
        <UiSheetDialog
            v-model:open="priceOpen"
            title="Ubah tarif per jam"
            :description="
                priceTarget
                    ? `${priceTarget.day_type === 'weekday' ? 'Senin - Jumat' : 'Sabtu - Minggu & libur'} · ${hh(priceTarget.start_hour)} - ${hh(priceTarget.end_hour)}`
                    : ''
            "
        >
            <form class="space-y-4" @submit.prevent="submitPrice">
                <div>
                    <label for="rule-price" class="mb-1.5 block text-xs font-semibold text-deep">Harga per jam (Rp)</label>
                    <input id="rule-price" v-model="priceValue" type="number" min="0" max="10000000" step="1000" class="input" required />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-ghost !rounded-full !border-forest/15 !px-5" :disabled="savingPrice" @click="priceOpen = false">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary !rounded-full !px-5" :disabled="savingPrice || priceValue === ''">
                        {{ savingPrice ? 'Menyimpan...' : 'Simpan tarif' }}
                    </button>
                </div>
            </form>
        </UiSheetDialog>
    </div>
</template>
