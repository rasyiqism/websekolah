<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Check, MapPin, Send } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import DefaultLayout from '../../layouts/DefaultLayout.vue';

defineProps<{
    activeWave: { id: number; name: string; academic_year: string } | null;
    ppdbIsOpen?: boolean;
    myRegistration?: {
        registration_number: string;
        full_name: string;
        nisn: string;
        entry_track: string;
        status: string;
        wave?: { name: string };
    } | null;
}>();

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const mapContainer = ref<HTMLElement | null>(null);
const selectedLat = ref<number | null>(null);
const selectedLng = ref<number | null>(null);
const step = ref<1 | 2 | 3 | 4>(1);

const steps = [
    { id: 1, title: 'Jalur & Biodata' },
    { id: 2, title: 'Alamat & Zonasi' },
    { id: 3, title: 'Sekolah & Ortu' },
    { id: 4, title: 'Unggah Berkas' },
] as const;

const form = useForm({
    entry_track: 'zonasi',
    full_name: '',
    nisn: '',
    nik: '',
    gender: 'L',
    birth_place: '',
    birth_date: '',
    religion: 'Islam',
    address: '',
    latitude: null as number | null,
    longitude: null as number | null,
    distance_to_school: '',
    previous_school_name: '',
    previous_school_npsn: '',
    average_report_score: '',
    father_name: '',
    father_job: '',
    mother_name: '',
    mother_job: '',
    parent_phone: '',
    doc_kk: null as File | null,
    doc_akta: null as File | null,
    doc_rapor: null as File | null,
    doc_sertifikat: null as File | null,
});

const haversineMeters = (lat1: number, lon1: number, lat2: number, lon2: number) => {
    const R = 6371000;
    const toRad = (v: number) => (v * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
};

onMounted(() => {
    if (!mapContainer.value) return;

    const schoolLat = parseFloat(settings.value.school_latitude || '-6.200000');
    const schoolLng = parseFloat(settings.value.school_longitude || '106.816666');

    if (!document.getElementById('leaflet-css')) {
        const link = document.createElement('link');
        link.id = 'leaflet-css';
        link.rel = 'stylesheet';
        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(link);
    }

    const initMap = () => {
        const L = (window as unknown as { L: any }).L;
        if (!L || !mapContainer.value) return;

        const map = L.map(mapContainer.value).setView([schoolLat, schoolLng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        L.marker([schoolLat, schoolLng]).addTo(map).bindPopup('Lokasi Sekolah').openPopup();

        let homeMarker: any = null;
        map.on('click', (e: { latlng: { lat: number; lng: number } }) => {
            const { lat, lng } = e.latlng;
            selectedLat.value = lat;
            selectedLng.value = lng;
            form.latitude = lat;
            form.longitude = lng;
            if (homeMarker) {
                homeMarker.setLatLng([lat, lng]);
            } else {
                homeMarker = L.marker([lat, lng]).addTo(map).bindPopup('Lokasi Rumah Anda');
            }
            form.distance_to_school = String(haversineMeters(schoolLat, schoolLng, lat, lng));
        });
    };

    if ((window as unknown as { L?: unknown }).L) {
        initMap();
    } else {
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = initMap;
        document.head.appendChild(script);
    }
});

const submit = () => {
    form.post('/ppdb/daftar', { forceFormData: true });
};
</script>

<template>
    <Head title="Formulir Pendaftaran PPDB" />

    <DefaultLayout>
        <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
            <Link href="/ppdb" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1B4332] hover:text-[#D95D39] transition">
                <ArrowLeft class="h-4 w-4" aria-hidden="true" /> Kembali ke Informasi PPDB
            </Link>

            <h1 class="mt-4 font-serif-display text-3xl sm:text-4xl font-bold text-[#122E22]">
                Formulir Pendaftaran PPDB
            </h1>
            <p v-if="activeWave" class="mt-1 text-sm text-stone-600">
                Gelombang: <strong class="text-[#1B4332]">{{ activeWave.name }} ({{ activeWave.academic_year }})</strong>
            </p>

            <div v-if="myRegistration" class="mt-6 rounded-3xl border border-[#D8EAE0] bg-[#EDF5F0] p-6 text-[#122E22]">
                <h2 class="font-serif-display text-xl font-bold">Anda Sudah Terdaftar</h2>
                <p class="mt-1 text-sm">Nomor Pendaftaran: <strong class="font-mono">{{ myRegistration.registration_number }}</strong></p>
                <p class="text-sm">Nama: {{ myRegistration.full_name }} &bull; Status: <strong class="uppercase">{{ myRegistration.status }}</strong></p>
            </div>

            <div v-else-if="!ppdbIsOpen || !activeWave" class="mt-6 rounded-3xl border border-amber-200 bg-[#FBF0D4] p-6 text-sm text-[#122E22]">
                Pendaftaran PPDB online sedang ditutup atau belum ada gelombang aktif.
            </div>

            <form v-else @submit.prevent="submit" class="mt-8 bg-white border border-stone-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
                <!-- Stepper -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pb-4 border-b border-stone-100">
                    <button
                        v-for="s in steps"
                        :key="s.id"
                        type="button"
                        @click="step = s.id"
                        class="rounded-full px-3 py-2 text-xs font-bold transition text-center"
                        :class="step === s.id ? 'bg-[#1B4332] text-white' : 'bg-[#F4EFE4] text-stone-600 hover:bg-[#FBF0D4]'"
                    >
                        {{ s.id }}. {{ s.title }}
                    </button>
                </div>

                <!-- Step 1 -->
                <div v-show="step === 1" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Jalur Pendaftaran</label>
                        <select v-model="form.entry_track" class="w-full h-11 rounded-xl border border-stone-200 bg-white px-4 text-sm">
                            <option value="zonasi">Zonasi</option>
                            <option value="prestasi">Prestasi</option>
                            <option value="afirmasi">Afirmasi</option>
                            <option value="pindahan">Pindahan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Nama Lengkap Calon Siswa</label>
                        <input v-model="form.full_name" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">NISN</label>
                            <input v-model="form.nisn" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">NIK</label>
                            <input v-model="form.nik" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Jenis Kelamin</label>
                            <select v-model="form.gender" class="w-full h-11 rounded-xl border border-stone-200 bg-white px-4 text-sm">
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Tempat Lahir</label>
                            <input v-model="form.birth_place" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Tanggal Lahir</label>
                            <input v-model="form.birth_date" type="date" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                    </div>
                </div>

                <!-- Step 2 -->
                <div v-show="step === 2" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Alamat Lengkap</label>
                        <textarea v-model="form.address" rows="3" required class="w-full rounded-xl border border-stone-200 p-4 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1 flex items-center gap-1.5">
                            <MapPin class="w-3.5 h-3.5 text-[#D95D39]" aria-hidden="true" /> Klik Peta untuk Menandai Lokasi Rumah (Opsional)
                        </label>
                        <div ref="mapContainer" class="h-64 w-full rounded-2xl border border-stone-200 overflow-hidden" />
                        <p v-if="form.distance_to_school" class="mt-2 text-xs font-semibold text-[#1B4332]">
                            Estimasi jarak ke sekolah: {{ form.distance_to_school }} meter
                        </p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div v-show="step === 3" class="space-y-4">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Nama Sekolah Asal</label>
                            <input v-model="form.previous_school_name" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Rata-rata Nilai Rapor</label>
                            <input v-model="form.average_report_score" type="number" step="0.01" class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Nama Ayah</label>
                            <input v-model="form.father_name" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Nama Ibu</label>
                            <input v-model="form.mother_name" type="text" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Nomor WhatsApp Orang Tua</label>
                        <input v-model="form.parent_phone" type="tel" required class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm" />
                    </div>
                </div>

                <!-- Step 4 -->
                <div v-show="step === 4" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Kartu Keluarga (PDF/JPG/PNG)</label>
                        <input type="file" @change="(e) => (form.doc_kk = (e.target as HTMLInputElement).files?.[0] || null)" class="text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Akta Kelahiran (PDF/JPG/PNG)</label>
                        <input type="file" @change="(e) => (form.doc_akta = (e.target as HTMLInputElement).files?.[0] || null)" class="text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Rapor / Ijazah (Opsional)</label>
                        <input type="file" @change="(e) => (form.doc_rapor = (e.target as HTMLInputElement).files?.[0] || null)" class="text-sm" />
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="pt-4 border-t border-stone-100 flex items-center justify-between">
                    <button
                        v-if="step > 1"
                        type="button"
                        @click="step = (step - 1) as 1 | 2 | 3 | 4"
                        class="inline-flex items-center gap-1.5 rounded-full border border-stone-300 px-5 py-2.5 text-xs font-bold text-stone-700 hover:bg-[#F4EFE4] transition"
                    >
                        <ArrowLeft class="w-4 h-4" aria-hidden="true" /> Sebelumnya
                    </button>
                    <div v-else />

                    <button
                        v-if="step < 4"
                        type="button"
                        @click="step = (step + 1) as 1 | 2 | 3 | 4"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#1B4332] hover:bg-[#122E22] px-6 py-2.5 text-xs font-bold text-white transition"
                    >
                        Selanjutnya <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <button
                        v-else
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-full bg-[#D95D39] hover:bg-[#BE4A28] px-7 py-3 text-xs sm:text-sm font-bold text-white shadow-sm transition disabled:opacity-50"
                    >
                        <Send class="w-4 h-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Mengirim...' : 'Kirim Pendaftaran' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </DefaultLayout>
</template>
