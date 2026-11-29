<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Agenda & Testimoni', href: '/admin/agendas' },
        ],
    },
});

const props = defineProps<{
    agendas: Array<{ id: number; title: string; event_date: string; location: string | null }>;
    testimonials: Array<{ id: number; author_name: string; author_role: string; content: string }>;
}>();

const searchQuery = ref('');

const filteredAgendas = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.agendas;
    return props.agendas.filter(
        (ag) => ag.title.toLowerCase().includes(q) || (ag.location ?? '').toLowerCase().includes(q),
    );
});

const filteredTestimonials = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.testimonials;
    return props.testimonials.filter(
        (t) =>
            t.author_name.toLowerCase().includes(q) ||
            t.author_role.toLowerCase().includes(q) ||
            t.content.toLowerCase().includes(q),
    );
});

const agendaForm = useForm({ title: '', event_date: '', location: '', description: '' });
const testForm = useForm({ author_name: '', author_role: '', content: '' });
</script>

<template>
    <Head title="Agenda & Testimoni" />

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <div class="flex items-center bg-card px-4 py-3 sm:px-6">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari agenda kegiatan atau testimoni..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <div class="grid flex-1 gap-6 p-4 sm:p-6 lg:grid-cols-2">
        <!-- Agenda -->
        <div class="space-y-4">
            <h2 class="text-sm font-bold">Agenda Kegiatan Sekolah</h2>
            <form class="space-y-3 rounded-xl border bg-card p-4" @submit.prevent="agendaForm.post('/admin/agendas', { onSuccess: () => agendaForm.reset() })">
                <input v-model="agendaForm.title" type="text" placeholder="Nama Kegiatan" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
                <div class="grid grid-cols-2 gap-2">
                    <input v-model="agendaForm.event_date" type="date" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
                    <input v-model="agendaForm.location" type="text" placeholder="Lokasi (opsional)" class="h-9 rounded-lg border bg-background px-3 text-sm" />
                </div>
                <button type="submit" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Tambah Agenda</button>
            </form>
            <div class="divide-y rounded-xl border bg-card">
                <div v-for="ag in filteredAgendas" :key="ag.id" class="flex items-center justify-between p-4 text-sm">
                    <div>
                        <p class="font-semibold">{{ ag.title }}</p>
                        <p class="font-mono text-xs text-muted-foreground">{{ ag.event_date }} {{ ag.location ? `· ${ag.location}` : '' }}</p>
                    </div>
                    <button type="button" class="text-destructive" @click="router.delete(`/admin/agendas/${ag.id}`)">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Testimoni -->
        <div class="space-y-4">
            <h2 class="text-lg font-bold">Testimoni & Alumni</h2>
            <form class="space-y-3 rounded-xl border bg-card p-4" @submit.prevent="testForm.post('/admin/testimonials', { onSuccess: () => testForm.reset() })">
                <div class="grid grid-cols-2 gap-2">
                    <input v-model="testForm.author_name" type="text" placeholder="Nama" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
                    <input v-model="testForm.author_role" type="text" placeholder="Alumni 2024 / Wali Murid" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
                </div>
                <textarea v-model="testForm.content" rows="2" placeholder="Isi testimoni..." required class="w-full rounded-lg border bg-background px-3 py-2 text-sm" />
                <button type="submit" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Tambah Testimoni</button>
            </form>
            <div class="divide-y rounded-xl border bg-card">
                <div v-for="t in filteredTestimonials" :key="t.id" class="flex items-start justify-between gap-3 p-4 text-sm">
                    <div>
                        <p class="font-semibold">{{ t.author_name }} <span class="text-xs font-normal text-muted-foreground">&middot; {{ t.author_role }}</span></p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ t.content }}</p>
                    </div>
                    <button type="button" class="text-destructive" @click="router.delete(`/admin/testimonials/${t.id}`)">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    </div>
    </div>
</template>
