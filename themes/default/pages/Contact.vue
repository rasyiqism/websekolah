<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Mail, MapPin, MessageCircle, Phone, Search, Send, Ticket } from '@lucide/vue';
import { computed, ref } from 'vue';
import DefaultLayout from '../layouts/DefaultLayout.vue';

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

const page = usePage();
const settings = computed(() => page.props.schoolSettings ?? {});
const waLink = computed(() => {
    const raw = (settings.value.whatsapp_number || '').replace(/[^0-9]/g, '').replace(/^0/, '62');
    return raw
        ? `https://wa.me/${raw}?text=${encodeURIComponent('Halo Admin Sekolah, saya ingin bertanya mengenai informasi sekolah.')}`
        : '';
});

const ticketInput = ref(props.ticketQuery ?? '');
const trackTicket = () => {
    router.get('/kontak', { ticket: ticketInput.value || undefined }, { preserveState: true, preserveScroll: true });
};

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    type: 'contact',
    message: '',
    website: '',
});

const submit = () => {
    form.post('/kontak', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Kontak &amp; Buku Tamu" />

    <DefaultLayout>
        <section class="pt-10 pb-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-widest text-[#D95D39]">Hubungi Kami</span>
                <h1 class="font-serif-display font-bold text-3xl sm:text-5xl text-[#122E22] mt-1">
                    Kontak &amp; Buku Tamu
                </h1>
            </div>
        </section>

        <section class="pb-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
                <!-- Left Column: Info & Ticket Tracker -->
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-[#1B4332] text-white rounded-3xl p-7 shadow-md space-y-4">
                        <h2 class="font-serif-display font-bold text-2xl">Informasi Sekolah</h2>
                        <div class="space-y-3 text-sm text-[#D8EAE0]">
                            <p class="flex items-start gap-3">
                                <MapPin class="w-4 h-4 text-[#E9B44C] shrink-0 mt-1" aria-hidden="true" />
                                <span>{{ settings.school_address || 'Alamat sekolah belum diatur.' }}</span>
                            </p>
                            <p v-if="settings.school_phone" class="flex items-center gap-3">
                                <Phone class="w-4 h-4 text-[#E9B44C] shrink-0" aria-hidden="true" />
                                <span>{{ settings.school_phone }}</span>
                            </p>
                            <p v-if="settings.school_email" class="flex items-center gap-3">
                                <Mail class="w-4 h-4 text-[#E9B44C] shrink-0" aria-hidden="true" />
                                <span>{{ settings.school_email }}</span>
                            </p>
                        </div>

                        <a
                            v-if="waLink"
                            :href="waLink"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#E9B44C] hover:bg-[#D69E2E] px-5 py-3 text-sm font-bold text-[#122E22] transition"
                        >
                            <MessageCircle class="w-4 h-4" aria-hidden="true" />
                            <span>Chat WhatsApp Admin</span>
                        </a>
                    </div>

                    <!-- Ticket Tracker -->
                    <div class="bg-white border border-stone-200 rounded-3xl p-6 shadow-sm">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-[#2D6A4F]">
                            <Ticket class="w-4 h-4" aria-hidden="true" /> Lacak Tiket Aduan / Pesan
                        </div>
                        <form @submit.prevent="trackTicket" class="mt-4 flex gap-2">
                            <input
                                v-model="ticketInput"
                                type="text"
                                placeholder="Nomor Tiket..."
                                class="flex-1 h-10 rounded-full border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                            />
                            <button
                                type="submit"
                                class="h-10 px-4 rounded-full bg-[#1B4332] text-white text-xs font-bold hover:bg-[#122E22] transition inline-flex items-center gap-1.5"
                            >
                                <Search class="w-3.5 h-3.5" aria-hidden="true" /> Cek
                            </button>
                        </form>

                        <div v-if="trackedTicket" class="mt-4 rounded-2xl bg-[#FBF8F1] border border-stone-200 p-4 text-xs space-y-1.5">
                            <div class="flex justify-between font-bold text-[#122E22]">
                                <span>#{{ trackedTicket.ticket_number }}</span>
                                <span class="uppercase text-[#D95D39]">{{ trackedTicket.status }}</span>
                            </div>
                            <p class="font-semibold text-stone-800">{{ trackedTicket.subject }}</p>
                            <p v-if="trackedTicket.admin_response" class="text-stone-600 pt-1 border-t border-stone-200">
                                Balasan Admin: {{ trackedTicket.admin_response }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Guestbook Form -->
                <div class="lg:col-span-7 bg-white border border-stone-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                    <h2 class="font-serif-display font-bold text-2xl text-[#122E22]">Kirim Pesan atau Pertanyaan</h2>
                    <p class="text-sm text-stone-500 mt-1">Tim tata usaha kami akan merespons pesan Anda secepat mungkin.</p>

                    <form @submit.prevent="submit" class="mt-6 space-y-4">
                        <input v-model="form.website" type="text" class="hidden" tabindex="-1" autocomplete="off" />

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Nama Lengkap</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Nomor WhatsApp / Telepon</label>
                                <input
                                    v-model="form.phone"
                                    type="tel"
                                    class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Email</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    required
                                    class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-stone-700 mb-1">Kategori Pesan</label>
                                <select
                                    v-model="form.type"
                                    class="w-full h-11 rounded-xl border border-stone-200 bg-white px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                                >
                                    <option value="contact">Pertanyaan Umum / Kunjungan</option>
                                    <option value="suggestion">Saran &amp; Masukan</option>
                                    <option value="complaint">Pengaduan Layanan</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Subjek</label>
                            <input
                                v-model="form.subject"
                                type="text"
                                required
                                class="w-full h-11 rounded-xl border border-stone-200 px-4 text-sm focus:border-[#1B4332] focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-1">Isi Pesan</label>
                            <textarea
                                v-model="form.message"
                                rows="4"
                                required
                                class="w-full rounded-xl border border-stone-200 p-4 text-sm focus:border-[#1B4332] focus:outline-none"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-full bg-[#D95D39] hover:bg-[#BE4A28] px-7 py-3 text-sm font-bold text-white shadow-sm transition disabled:opacity-50"
                        >
                            <Send class="w-4 h-4" aria-hidden="true" />
                            <span>{{ form.processing ? 'Mengirim...' : 'Kirim Pesan' }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </DefaultLayout>
</template>
