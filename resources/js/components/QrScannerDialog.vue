<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Camera, RefreshCw, SwitchCamera } from 'lucide-vue-next';
import UiSheetDialog from './ui/UiSheetDialog.vue';

const props = defineProps({
    open: Boolean,
});

const emit = defineEmits(['update:open', 'detected']);

const readerId = 'shuttlehub-admin-qr-reader';
const starting = ref(false);
const error = ref('');
const cameras = ref([]);
const currentCameraIndex = ref(0);

let scanner = null;
let handled = false;
let sessionToken = 0;

function pickBackCameraIndex(list) {
    if (!list.length) return 0;
    const backIdx = list.findIndex((c) => /back|rear|environment|belakang/i.test(c.label || ''));
    return backIdx >= 0 ? backIdx : list.length - 1;
}

function friendlyCameraError(err) {
    const raw = String(err?.message || err || '');
    if (/NotAllowedError|Permission denied|permission/i.test(raw)) {
        return 'Izin kamera ditolak. Aktifkan izin kamera pada pengaturan browser lalu coba lagi.';
    }
    if (/NotFoundError|DevicesNotFound|no camera/i.test(raw)) {
        return 'Kamera tidak ditemukan pada perangkat ini.';
    }
    if (/NotReadableError|TrackStartError|in use/i.test(raw)) {
        return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
    }
    return 'Tidak dapat mengakses kamera. Pastikan koneksi menggunakan HTTPS atau localhost, lalu coba lagi.';
}

async function stopCamera() {
    sessionToken++;
    if (!scanner) return;
    const active = scanner;
    scanner = null;
    try {
        if (active.isScanning) {
            await active.stop();
        }
    } catch {
        // ignore stop race when already halted
    }
    try {
        active.clear();
    } catch {
        // ignore cleanup race when portal unmounted
    }
}

async function startCamera(explicitDeviceId = null) {
    await stopCamera();
    const myToken = ++sessionToken;
    handled = false;
    error.value = '';
    starting.value = true;

    try {
        if (typeof window === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
            throw new Error(
                window?.isSecureContext === false
                    ? 'Akses kamera memerlukan HTTPS (atau localhost). Gunakan tunnel HTTPS seperti ngrok/cloudflared saat membuka dari HP.'
                    : 'Browser ini tidak mendukung akses kamera langsung.',
            );
        }

        // Wait until Reka UI Dialog portal mounts the viewfinder container
        await nextTick();
        await new Promise((r) => setTimeout(r, 60));
        if (myToken !== sessionToken || !props.open) return;

        if (!document.getElementById(readerId)) {
            throw new Error('Area kamera gagal dimuat. Coba tutup dan buka kembali.');
        }

        // Lazy-load html5-qrcode only when mobile/tablet admin opens live scan
        const mod = await import('html5-qrcode');
        const Html5Qrcode = mod.Html5Qrcode ?? mod.default?.Html5Qrcode;
        if (!Html5Qrcode) {
            throw new Error('Modul scanner QR gagal dimuat.');
        }
        if (myToken !== sessionToken || !props.open) return;

        let cameraConfig;
        if (explicitDeviceId) {
            cameraConfig = explicitDeviceId;
        } else {
            try {
                const found = await Html5Qrcode.getCameras();
                if (found?.length) {
                    cameras.value = found;
                    currentCameraIndex.value = pickBackCameraIndex(found);
                    cameraConfig = found[currentCameraIndex.value].id;
                } else {
                    cameraConfig = { facingMode: 'environment' };
                }
            } catch {
                // iOS Safari may block enumerateDevices until stream starts once
                cameraConfig = { facingMode: 'environment' };
            }
        }

        const instance = new Html5Qrcode(readerId, { verbose: false });
        scanner = instance;

        await instance.start(
            cameraConfig,
            {
                fps: 10,
                qrbox: (w, h) => {
                    const edge = Math.max(180, Math.min(260, Math.floor(Math.min(w, h) * 0.72)));
                    return { width: edge, height: edge };
                },
                aspectRatio: 1,
            },
            async (decodedText) => {
                if (handled || myToken !== sessionToken) return;
                const clean = String(decodedText || '').trim();
                if (!clean) return;
                handled = true;
                await stopCamera();
                emit('detected', clean);
                emit('update:open', false);
            },
            () => {
                // Ignore per-frame decode misses while aiming
            },
        );

        // Populate camera list after permission is granted (helps iOS Safari show switch button)
        if (!cameras.value.length) {
            try {
                const foundAfter = await Html5Qrcode.getCameras();
                if (foundAfter?.length && myToken === sessionToken) {
                    cameras.value = foundAfter;
                    currentCameraIndex.value = pickBackCameraIndex(foundAfter);
                }
            } catch {
                // optional enhancement
            }
        }
    } catch (err) {
        if (myToken !== sessionToken) return;
        const msg = String(err?.message || '');
        error.value = msg.startsWith('Akses kamera') || msg.startsWith('Browser ini') || msg.startsWith('Area kamera')
            ? msg
            : friendlyCameraError(err);
        await stopCamera();
    } finally {
        if (myToken === sessionToken) {
            starting.value = false;
        }
    }
}

async function switchCamera() {
    if (cameras.value.length < 2 || starting.value) return;
    currentCameraIndex.value = (currentCameraIndex.value + 1) % cameras.value.length;
    await startCamera(cameras.value[currentCameraIndex.value].id);
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            startCamera();
        } else {
            stopCamera();
        }
    },
);

onBeforeUnmount(stopCamera);
</script>

<template>
    <UiSheetDialog
        :open="open"
        title="Scan QR struk"
        description="Arahkan kamera ke kode QR pada struk booking pelanggan."
        @update:open="emit('update:open', $event)"
    >
        <div class="space-y-3.5">
            <!-- Live Camera Viewfinder -->
            <div class="relative overflow-hidden rounded-2xl border border-forest/15 bg-deep">
                <div :id="readerId" class="qr-reader-box min-h-[280px] w-full" />

                <div
                    v-if="starting"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-deep/90 text-canvas"
                >
                    <Camera class="h-7 w-7 animate-pulse text-lime" />
                    <span class="text-xs font-medium text-canvas/85">Menyalakan kamera...</span>
                </div>
            </div>

            <!-- Error Notice -->
            <div v-if="error" class="space-y-2.5 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs leading-relaxed text-red-800">
                <p>{{ error }}</p>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-semibold text-red-800 border border-red-200 hover:bg-red-100"
                    @click="startCamera()"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    Coba lagi
                </button>
            </div>

            <!-- Action Row -->
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <button
                    v-if="cameras.length > 1 && !error"
                    type="button"
                    class="inline-flex h-10 items-center gap-2 rounded-full border border-forest/15 bg-white px-4 text-xs font-semibold text-deep transition hover:bg-forest/5 disabled:opacity-50"
                    :disabled="starting"
                    @click="switchCamera"
                >
                    <SwitchCamera class="h-4 w-4 text-forest" />
                    Ganti kamera
                </button>
                <span v-else class="text-[11px] text-sage">Otomatis memindai saat QR terlihat jelas.</span>

                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-full border border-forest/15 bg-white px-4 text-xs font-semibold text-deep transition hover:bg-forest/5"
                    @click="emit('update:open', false)"
                >
                    Tutup
                </button>
            </div>
        </div>
    </UiSheetDialog>
</template>

<style scoped>
.qr-reader-box :deep(video) {
    width: 100% !important;
    height: auto !important;
    min-height: 280px;
    object-fit: cover;
    border-radius: 1rem;
}

.qr-reader-box :deep(#qr-shaded-region) {
    border-color: rgba(9, 39, 29, 0.58) !important;
}
</style>
