<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, MapPin, Send } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import ModernLayout from '../../layouts/ModernLayout.vue';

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

const statusLabel: Record<string, string> = {
    pending: 'Menunggu Verifikasi Berkas',
    verified: 'Berkas Terverifikasi',
    passed: 'Lolos Seleksi',
    reserve: 'Cadangan',
    rejected: 'Perlu Perbaikan / Tidak Lolos',
};

const submit = () => form.post('/ppdb/daftar', { forceFormData: true });
</script>

<template>
    <Head title="Formulir Pendaftaran PPDB" />
    <ModernLayout>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <Link href="/ppdb" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700">
                <ArrowLeft class="w-4 h-4" aria-hidden="true" /> Kembali ke PPDB
            </Link>
            <h1 class="mt-3 font-modern-display font-extrabold text-3xl text-slate-900">Formulir Pendaftaran PPDB</h1>
            <p v-if="activeWave" class="mt-1 text-sm text-slate-600">
                {{ activeWave.name }} &bull; Tahun Ajaran {{ activeWave.academic_year }}
            </p>

            <div v-if="myRegistration" class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-sm space-y-2">
                <span class="inline-block rounded bg-emerald-600 px-2.5 py-0.5 font-modern-mono text-xs font-bold text-white">
                    {{ myRegistration.registration_number }}
                </span>
                <p class="font-bold text-lg text-emerald-950">{{ myRegistration.full_name }}</p>
                <p class="text-emerald-900">
                    NISN: <span class="font-modern-mono">{{ myRegistration.nisn }}</span> &bull; Jalur:
                    <span class="uppercase font-semibold">{{ myRegistration.entry_track }}</span>
                </p>
                <p class="font-semibold text-emerald-800">
                    Status: {{ statusLabel[myRegistration.status] ?? myRegistration.status }}
                </p>
            </div>

            <div v-else-if="ppdbIsOpen === false || !activeWave" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                Pendaftaran PPDB saat ini sedang ditutup atau belum ada gelombang aktif.
            </div>

            <form v-else @submit.prevent="submit" class="mt-6 bg-white border border-slate-200 rounded-2xl p-6 space-y-6">
                <!-- 1. Jalur & Biodata -->
                <div class="space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                        1. Jalur &amp; Biodata Siswa
                    </h2>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Jalur Pendaftaran</label>
                            <select v-model="form.entry_track" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm bg-white">
                                <option value="zonasi">Zonasi</option>
                                <option value="prestasi">Prestasi</option>
                                <option value="afirmasi">Afirmasi</option>
                                <option value="mutasi">Mutasi / Pindahan</option>
                            </select>
                            <p v-if="form.errors.entry_track" class="mt-1 text-xs text-red-600">{{ form.errors.entry_track }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Kelamin</label>
                            <select v-model="form.gender" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm bg-white">
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            <p v-if="form.errors.gender" class="mt-1 text-xs text-red-600">{{ form.errors.gender }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input v-model="form.full_name" type="text" required placeholder="Sesuai ijazah / akta kelahiran" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        <p v-if="form.errors.full_name" class="mt-1 text-xs text-red-600">{{ form.errors.full_name }}</p>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">NISN</label>
                            <input v-model="form.nisn" type="text" required placeholder="10 digit NISN" class="w-full h-10 rounded-lg border border-slate-200 px-3 font-modern-mono text-sm" />
                            <p v-if="form.errors.nisn" class="mt-1 text-xs text-red-600">{{ form.errors.nisn }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">NIK</label>
                            <input v-model="form.nik" type="text" required placeholder="16 digit NIK" class="w-full h-10 rounded-lg border border-slate-200 px-3 font-modern-mono text-sm" />
                            <p v-if="form.errors.nik" class="mt-1 text-xs text-red-600">{{ form.errors.nik }}</p>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tempat Lahir</label>
                            <input v-model="form.birth_place" type="text" required class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.birth_place" class="mt-1 text-xs text-red-600">{{ form.errors.birth_place }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Lahir</label>
                            <input v-model="form.birth_date" type="date" required class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.birth_date" class="mt-1 text-xs text-red-600">{{ form.errors.birth_date }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Agama</label>
                            <select v-model="form.religion" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm bg-white">
                                <option value="Islam">Islam</option>
                                <option value="Kristen">Kristen</option>
                                <option value="Katolik">Katolik</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Buddha">Buddha</option>
                                <option value="Konghucu">Konghucu</option>
                            </select>
                            <p v-if="form.errors.religion" class="mt-1 text-xs text-red-600">{{ form.errors.religion }}</p>
                        </div>
                    </div>
                </div>

                <!-- 2. Alamat & Zonasi -->
                <div class="space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                        2. Alamat &amp; Titik Zonasi
                    </h2>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Alamat Lengkap</label>
                        <textarea v-model="form.address" rows="2" required placeholder="Jalan, RT/RW, Kelurahan, Kecamatan" class="w-full rounded-lg border border-slate-200 p-3 text-sm" />
                        <p v-if="form.errors.address" class="mt-1 text-xs text-red-600">{{ form.errors.address }}</p>
                    </div>
                    <div>
                        <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                            <MapPin class="h-3.5 w-3.5 text-blue-600" aria-hidden="true" />
                            <span>Klik pada peta untuk menentukan titik koordinat rumah (opsional untuk jalur non-zonasi)</span>
                        </p>
                        <div ref="mapContainer" class="h-52 w-full rounded-xl border border-slate-200 bg-slate-100" />
                        <p v-if="selectedLat !== null" class="mt-1.5 font-modern-mono text-xs text-slate-600">
                            Koordinat: {{ selectedLat.toFixed(5) }}, {{ selectedLng?.toFixed(5) }} &bull; Estimasi jarak: {{ form.distance_to_school }} m
                        </p>
                    </div>
                </div>

                <!-- 3. Sekolah Asal & Orang Tua -->
                <div class="space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                        3. Sekolah Asal &amp; Orang Tua / Wali
                    </h2>
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Sekolah Asal</label>
                            <input v-model="form.previous_school_name" type="text" required class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.previous_school_name" class="mt-1 text-xs text-red-600">{{ form.errors.previous_school_name }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Rata-rata Rapor</label>
                            <input v-model="form.average_report_score" type="number" step="0.01" min="0" max="100" placeholder="0 - 100" class="w-full h-10 rounded-lg border border-slate-200 px-3 font-modern-mono text-sm" />
                            <p v-if="form.errors.average_report_score" class="mt-1 text-xs text-red-600">{{ form.errors.average_report_score }}</p>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">NPSN Sekolah Asal (Opsional)</label>
                            <input v-model="form.previous_school_npsn" type="text" class="w-full h-10 rounded-lg border border-slate-200 px-3 font-modern-mono text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">No. WhatsApp Orang Tua / Wali</label>
                            <input v-model="form.parent_phone" type="tel" required placeholder="08..." class="w-full h-10 rounded-lg border border-slate-200 px-3 font-modern-mono text-sm" />
                            <p v-if="form.errors.parent_phone" class="mt-1 text-xs text-red-600">{{ form.errors.parent_phone }}</p>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Ayah</label>
                            <input v-model="form.father_name" type="text" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Pekerjaan Ayah</label>
                            <input v-model="form.father_job" type="text" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Ibu</label>
                            <input v-model="form.mother_name" type="text" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Pekerjaan Ibu</label>
                            <input v-model="form.mother_job" type="text" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        </div>
                    </div>
                </div>

                <!-- 4. Berkas Persyaratan -->
                <div class="space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-2">
                        4. Unggah Berkas (PDF / JPG / PNG, Maks. 2–4 MB)
                    </h2>
                    <div class="grid sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Kartu Keluarga (KK)</label>
                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs" @change="(e) => (form.doc_kk = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                            <p v-if="form.errors.doc_kk" class="mt-1 text-red-600">{{ form.errors.doc_kk }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Akta Kelahiran</label>
                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs" @change="(e) => (form.doc_akta = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                            <p v-if="form.errors.doc_akta" class="mt-1 text-red-600">{{ form.errors.doc_akta }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Rapor Terakhir</label>
                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs" @change="(e) => (form.doc_rapor = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                            <p v-if="form.errors.doc_rapor" class="mt-1 text-red-600">{{ form.errors.doc_rapor }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Sertifikat Prestasi (Opsional)</label>
                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs" @change="(e) => (form.doc_sertifikat = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                            <p v-if="form.errors.doc_sertifikat" class="mt-1 text-red-600">{{ form.errors.doc_sertifikat }}</p>
                        </div>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 px-6 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
                >
                    <Send class="w-4 h-4" aria-hidden="true" />
                    {{ form.processing ? 'Mengirim...' : 'Kirim Pendaftaran' }}
                </button>
            </form>
        </div>
    </ModernLayout>
</template>
