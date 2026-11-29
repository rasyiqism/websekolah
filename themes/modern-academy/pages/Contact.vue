<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Mail, MapPin, MessageCircle, Phone, Send, Ticket } from '@lucide/vue';
import { computed, ref } from 'vue';
import ModernLayout from '../layouts/ModernLayout.vue';

const props = defineProps<{
    trackedTicket?: {
        ticket_number: string;
        subject: string;
        type: string;
        status: string;
        admin_response: string | null;
    } | null;
    ticketQuery?: string;
}>();

const settings = computed(() => usePage().props.schoolSettings ?? {});
const waLink = computed(() => {
    const raw = (settings.value.whatsapp_number || '').replace(/[^0-9]/g, '').replace(/^0/, '62');
    return raw
        ? `https://wa.me/${raw}?text=${encodeURIComponent('Halo Admin Sekolah, saya ingin bertanya mengenai informasi sekolah.')}`
        : '';
});

const ticketInput = ref(props.ticketQuery ?? '');
const trackTicket = () => router.get('/kontak', { ticket: ticketInput.value || undefined }, { preserveState: true, preserveScroll: true });

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    type: 'contact',
    message: '',
    website: '',
});
const submit = () => form.post('/kontak', { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <Head title="Kontak &amp; Buku Tamu" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="font-modern-display font-extrabold text-3xl text-slate-900">Kontak &amp; Buku Tamu</h1>
            </div>
        </section>
        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <div class="lg:col-span-5 space-y-5">
                    <div class="bg-slate-900 text-white rounded-2xl p-6 space-y-3 text-sm">
                        <h2 class="font-modern-display font-bold text-lg">Informasi Kontak</h2>
                        <p class="flex items-start gap-2.5 text-slate-300">
                            <MapPin class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>{{ settings.school_address || 'Alamat sekolah belum diatur.' }}</span>
                        </p>
                        <p v-if="settings.school_phone" class="flex items-center gap-2.5 text-slate-300">
                            <Phone class="w-4 h-4 text-emerald-400" aria-hidden="true" /> {{ settings.school_phone }}
                        </p>
                        <p v-if="settings.school_email" class="flex items-center gap-2.5 text-slate-300">
                            <Mail class="w-4 h-4 text-emerald-400" aria-hidden="true" /> {{ settings.school_email }}
                        </p>
                        <a
                            v-if="waLink"
                            :href="waLink"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 px-4 py-2.5 text-xs font-bold text-slate-950 transition"
                        >
                            <MessageCircle class="w-4 h-4" aria-hidden="true" /> Chat WhatsApp Admin
                        </a>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-2xl p-5">
                        <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                            <Ticket class="w-3.5 h-3.5" aria-hidden="true" /> Lacak Tiket Aduan
                        </div>
                        <form @submit.prevent="trackTicket" class="flex gap-2">
                            <input v-model="ticketInput" type="text" placeholder="Nomor Tiket..." class="flex-1 h-9 rounded-lg border border-slate-200 px-3 text-sm" />
                            <button type="submit" class="px-3.5 h-9 rounded-lg bg-slate-900 text-white text-xs font-semibold">Cek</button>
                        </form>
                        <div v-if="trackedTicket" class="mt-3 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-1">
                            <p class="font-bold">#{{ trackedTicket.ticket_number }} ({{ trackedTicket.status }})</p>
                            <p>{{ trackedTicket.subject }}</p>
                            <p v-if="trackedTicket.admin_response" class="text-slate-600">Balasan: {{ trackedTicket.admin_response }}</p>
                        </div>
                        <p v-else-if="ticketQuery" class="mt-3 text-xs text-red-600">
                            Tiket <span class="font-modern-mono">{{ ticketQuery }}</span> tidak ditemukan.
                        </p>
                    </div>
                </div>
                <form @submit.prevent="submit" class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                    <input v-model="form.website" type="text" class="hidden" tabindex="-1" autocomplete="off" />
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <input v-model="form.name" type="text" required placeholder="Nama Lengkap" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <input v-model="form.email" type="email" required placeholder="Email" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <input v-model="form.phone" type="tel" placeholder="No. HP / WhatsApp (Opsional)" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                            <p v-if="form.errors.phone" class="mt-1 text-xs text-red-600">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <select v-model="form.type" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm bg-white">
                                <option value="contact">Pertanyaan / Buku Tamu</option>
                                <option value="complaint">Pengaduan / Masukan</option>
                            </select>
                            <p v-if="form.errors.type" class="mt-1 text-xs text-red-600">{{ form.errors.type }}</p>
                        </div>
                    </div>
                    <div>
                        <input v-model="form.subject" type="text" required placeholder="Subjek" class="w-full h-10 rounded-lg border border-slate-200 px-3 text-sm" />
                        <p v-if="form.errors.subject" class="mt-1 text-xs text-red-600">{{ form.errors.subject }}</p>
                    </div>
                    <div>
                        <textarea v-model="form.message" rows="4" required placeholder="Tulis pesan Anda..." class="w-full rounded-lg border border-slate-200 p-3 text-sm" />
                        <p v-if="form.errors.message" class="mt-1 text-xs text-red-600">{{ form.errors.message }}</p>
                    </div>
                    <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                        <Send class="w-4 h-4" aria-hidden="true" />
                        {{ form.processing ? 'Mengirim...' : 'Kirim Pesan' }}
                    </button>
                </form>
            </div>
        </section>
    </ModernLayout>
</template>
