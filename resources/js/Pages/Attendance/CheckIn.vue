<script setup>
import { ref, onMounted, onBeforeUnmount, computed, reactive } from 'vue';
import { useForm, Link, Head, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    CameraIcon, MapPinIcon, ArrowPathIcon, CheckCircleIcon,
    ArrowLeftIcon, ExclamationTriangleIcon, XCircleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
    mode: String, // 'in' | 'out'
    existing: Object,
});

const page = usePage();
const project = computed(() => page.props.projectContext?.current);
const isCheckOut = computed(() => props.mode === 'out');

/* BRD FR-005: feature flag dari Inertia share */
const geofenceMode = computed(() => page.props.features?.geofence_mode || 'warning'); // 'off' | 'warning' | 'block'
const hardBlock    = computed(() => geofenceMode.value === 'block');
const canBypass    = computed(() => !!page.props.auth?.user?.bypass_geofence);

/* state */
const step = ref(1); // 1=permission, 2=preview, 3=confirm
const cameraStream = ref(null);
const cameraReady = ref(false);
const cameraError = ref(null);
const gpsError = ref(null);
const gettingGps = ref(false);
const photoBlob = ref(null);
const photoDataUrl = ref(null);

const coords = reactive({ lat: null, lng: null, accuracy: null });
const distance = ref(null);

const videoRef = ref(null);
const canvasRef = ref(null);

const form = useForm({
    latitude: null,
    longitude: null,
    accuracy: null,
    photo: null,
});

/* compute distance to project */
function haversine(lat1, lng1, lat2, lng2) {
    const R = 6371000;
    const toRad = (x) => (x * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

const inRadius = computed(() => {
    if (!project.value || distance.value === null) return null;
    return distance.value <= (project.value.radius_m ?? 150);
});

/* GPS */
async function fetchLocation() {
    gettingGps.value = true;
    gpsError.value = null;
    try {
        if (!navigator.geolocation) throw new Error('Geolocation tidak didukung browser ini.');
        const pos = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 12000 });
        });
        coords.lat = pos.coords.latitude;
        coords.lng = pos.coords.longitude;
        coords.accuracy = Math.round(pos.coords.accuracy);
        if (project.value?.latitude && project.value?.longitude) {
            distance.value = haversine(coords.lat, coords.lng, +project.value.latitude, +project.value.longitude);
        }
    } catch (e) {
        gpsError.value = e.message?.includes('denied')
            ? 'Akses lokasi ditolak. Aktifkan dari pengaturan browser.'
            : 'Gagal mendapatkan lokasi: ' + (e.message || 'unknown');
    } finally {
        gettingGps.value = false;
    }
}

/* Camera */
async function startCamera() {
    cameraError.value = null;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 720 } },
            audio: false,
        });
        cameraStream.value = stream;
        if (videoRef.value) {
            videoRef.value.srcObject = stream;
            await videoRef.value.play();
            cameraReady.value = true;
        }
    } catch (e) {
        cameraError.value = e.name === 'NotAllowedError'
            ? 'Akses kamera ditolak. Aktifkan dari pengaturan browser.'
            : 'Gagal membuka kamera: ' + (e.message || 'unknown');
    }
}

function stopCamera() {
    cameraStream.value?.getTracks().forEach(t => t.stop());
    cameraStream.value = null;
    cameraReady.value = false;
}

async function capture() {
    if (!videoRef.value || !canvasRef.value) return;
    const v = videoRef.value;
    const c = canvasRef.value;
    const size = Math.min(v.videoWidth, v.videoHeight);
    c.width = size;
    c.height = size;
    const ctx = c.getContext('2d');
    /* Mirror flip karena front-cam */
    ctx.translate(size, 0);
    ctx.scale(-1, 1);
    const sx = (v.videoWidth - size) / 2;
    const sy = (v.videoHeight - size) / 2;
    ctx.drawImage(v, sx, sy, size, size, 0, 0, size, size);

    const blob = await new Promise((res) => c.toBlob(res, 'image/jpeg', 0.85));
    photoBlob.value = blob;
    photoDataUrl.value = c.toDataURL('image/jpeg', 0.85);
    stopCamera();
    step.value = 3;
}

function retake() {
    photoBlob.value = null;
    photoDataUrl.value = null;
    step.value = 2;
    startCamera();
}

async function startFlow() {
    await fetchLocation();
    if (!gpsError.value) {
        step.value = 2;
        await startCamera();
    }
}

const submitBlockedByGeofence = computed(() =>
    hardBlock.value && !canBypass.value && inRadius.value === false
);

function submit() {
    if (submitBlockedByGeofence.value) return;

    form.latitude = coords.lat;
    form.longitude = coords.lng;
    form.accuracy = coords.accuracy;
    form.photo = new File([photoBlob.value], `selfie-${Date.now()}.jpg`, { type: 'image/jpeg' });

    const url = isCheckOut.value
        ? route('attendance.checkout', project.value.id)
        : route('attendance.checkin', project.value.id);

    form.post(url, {
        forceFormData: true,
        onError: () => { /* surface field errors via form.errors */ },
    });
}

onBeforeUnmount(stopCamera);
onMounted(() => {
    if (isCheckOut.value && !props.existing?.check_in_at) {
        // user mencoba check-out tanpa check-in
    }
});
</script>

<template>
    <Head :title="isCheckOut ? 'Check-out' : 'Check-in'" />
    <AppLayout :title="isCheckOut ? 'Check-out' : 'Check-in'">
        <div class="max-w-xl mx-auto">
            <Link :href="route('project.dashboard', project.id)" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-brand-700 mb-3">
                <ArrowLeftIcon class="size-4" /> Kembali
            </Link>

            <!-- Hero info — solid royal blue (match check-in screen mockup) -->
            <div class="card overflow-hidden">
                <div class="p-5 bg-brand-800 text-white relative overflow-hidden">
                    <div class="absolute -top-16 -right-10 size-48 bg-white/5 rounded-full blur-3xl"></div>
                    <div class="relative">
                        <p class="text-[11px] uppercase tracking-wider text-brand-200 font-semibold mb-1">{{ isCheckOut ? 'Check-out' : 'Check-in' }} ke proyek</p>
                        <p class="text-xl font-bold">{{ project?.name }}</p>
                        <p v-if="project?.address" class="text-xs text-brand-100 mt-1.5 flex items-start gap-1.5">
                            <MapPinIcon class="size-4 shrink-0 mt-0.5" /> {{ project.address }}
                        </p>
                    </div>
                </div>

                <!-- Step 1: permission gate -->
                <div v-if="step === 1" class="p-5 sm:p-6 space-y-5">
                    <p class="text-sm text-slate-600">Sistem akan meminta izin <b>kamera</b> dan <b>lokasi GPS</b> untuk mencatat presensi Anda. Pastikan koneksi internet stabil dan Anda berada di lokasi proyek.</p>

                    <div class="space-y-2">
                        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl">
                            <div class="size-9 bg-brand-100 text-brand-700 rounded-lg grid place-items-center"><CameraIcon class="size-5" /></div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-slate-800">Kamera depan</p>
                                <p class="text-xs text-slate-500">Untuk ambil foto selfie sebagai bukti</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl">
                            <div class="size-9 bg-brand-100 text-brand-700 rounded-lg grid place-items-center"><MapPinIcon class="size-5" /></div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-slate-800">Lokasi GPS</p>
                                <p class="text-xs text-slate-500">Untuk verifikasi Anda berada di lokasi proyek</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="gpsError" class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700 flex items-start gap-2">
                        <XCircleIcon class="size-4 shrink-0 mt-0.5" /> {{ gpsError }}
                    </div>

                    <button @click="startFlow" :disabled="gettingGps" class="btn-primary w-full">
                        <ArrowPathIcon v-if="gettingGps" class="size-4 animate-spin" />
                        <CameraIcon v-else class="size-4" />
                        {{ gettingGps ? 'Mendapatkan lokasi...' : 'Mulai ambil foto' }}
                    </button>
                </div>

                <!-- Step 2: camera preview -->
                <div v-if="step === 2" class="p-4 sm:p-5">
                    <div class="relative aspect-square bg-slate-900 rounded-2xl overflow-hidden">
                        <video ref="videoRef" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                        <canvas ref="canvasRef" class="hidden"></canvas>

                        <!-- Overlay GPS info -->
                        <div class="absolute top-2 left-2 right-2 flex items-center gap-2 text-white text-xs">
                            <div class="bg-black/40 backdrop-blur rounded-full px-2.5 py-1 flex items-center gap-1.5">
                                <MapPinIcon class="size-3" />
                                <span v-if="distance !== null">{{ distance < 1000 ? distance + ' m' : (distance/1000).toFixed(1) + ' km' }} dari lokasi</span>
                                <span v-else>GPS akurasi {{ coords.accuracy ?? '--' }} m</span>
                            </div>
                            <div v-if="inRadius === true" class="bg-emerald-500/80 text-white rounded-full px-2.5 py-1 ml-auto">Dalam radius</div>
                            <div v-else-if="inRadius === false" class="bg-amber-500/80 text-white rounded-full px-2.5 py-1 ml-auto">Di luar radius</div>
                        </div>

                        <div v-if="!cameraReady" class="absolute inset-0 grid place-items-center text-white text-sm">
                            <div class="text-center">
                                <ArrowPathIcon class="size-8 mx-auto animate-spin mb-2" />
                                Membuka kamera...
                            </div>
                        </div>
                    </div>

                    <div v-if="cameraError" class="mt-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700 flex items-start gap-2">
                        <XCircleIcon class="size-4 shrink-0 mt-0.5" /> {{ cameraError }}
                    </div>

                    <button @click="capture" :disabled="!cameraReady" class="btn-primary w-full mt-4">
                        <CameraIcon class="size-4" /> Jepret foto
                    </button>
                </div>

                <!-- Step 3: confirm -->
                <div v-if="step === 3" class="p-4 sm:p-5">
                    <div class="rounded-2xl overflow-hidden border border-slate-200 mb-3">
                        <img :src="photoDataUrl" alt="Selfie" class="w-full aspect-square object-cover" />
                    </div>

                    <!-- Location summary -->
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl text-sm">
                            <MapPinIcon class="size-4 text-brand-700" />
                            <div class="flex-1">
                                <p class="text-slate-700">Koordinat: <span class="font-mono text-xs">{{ coords.lat?.toFixed(5) }}, {{ coords.lng?.toFixed(5) }}</span></p>
                                <p v-if="distance !== null" class="text-xs text-slate-500">Jarak: {{ distance }} m dari titik proyek (radius {{ project?.radius_m }} m)</p>
                            </div>
                        </div>

                        <div v-if="inRadius === false && hardBlock && !canBypass"
                             class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800 flex items-start gap-2">
                            <XCircleIcon class="size-4 shrink-0 mt-0.5" />
                            <span>
                                <b>Tidak dapat melakukan absensi.</b>
                                Anda berada di luar radius lokasi proyek
                                ({{ distance }} m dari titik, radius {{ project?.radius_m }} m).
                                Silakan pindah ke area dalam radius sebelum mencoba lagi.
                            </span>
                        </div>
                        <div v-else-if="inRadius === false && hardBlock && canBypass"
                             class="rounded-xl bg-indigo-50 border border-indigo-200 p-3 text-xs text-indigo-800 flex items-start gap-2">
                            <ExclamationTriangleIcon class="size-4 shrink-0 mt-0.5" />
                            <span>Anda di luar radius, namun akun Anda memiliki <b>bypass_geofence</b>. Absen tetap dapat dilakukan.</span>
                        </div>
                        <div v-else-if="inRadius === false"
                             class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800 flex items-start gap-2">
                            <ExclamationTriangleIcon class="size-4 shrink-0 mt-0.5" />
                            <span>Anda di luar radius proyek. Presensi tetap akan tercatat namun ditandai untuk review supervisor.</span>
                        </div>
                    </div>

                    <div v-if="form.errors.photo || form.errors.latitude" class="mb-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">
                        {{ form.errors.photo || form.errors.latitude }}
                    </div>

                    <div class="flex gap-2">
                        <button @click="retake" type="button" class="btn-secondary flex-1">
                            <ArrowPathIcon class="size-4" /> Foto ulang
                        </button>
                        <button @click="submit" :disabled="form.processing || submitBlockedByGeofence" class="btn-primary flex-1">
                            <CheckCircleIcon v-if="!form.processing" class="size-4" />
                            <ArrowPathIcon v-else class="size-4 animate-spin" />
                            {{ form.processing ? 'Mengirim...' : (submitBlockedByGeofence ? 'Diblokir — luar radius' : 'Konfirmasi & Kirim') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
