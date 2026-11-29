<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Award, Building2, CheckCircle2, Compass, Sparkles, Target, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import ModernLayout from '../layouts/ModernLayout.vue';

const activeTab = ref<'visi' | 'fasilitas' | 'guru'>('visi');

defineProps<{
    teachers?: Array<{ id: number; major: string | null; employment_status: string; user?: { name: string } }>;
}>();

const settings = computed(() => usePage().props.schoolSettings ?? {});
const missions = computed(() => (settings.value.school_mission || '').split('\n').filter((l: string) => l.trim().length > 0));
const facilities = computed(() => {
    const raw = settings.value.school_facilities;
    if (!raw) return [{ name: 'Laboratorium Komputer', desc: 'Perangkat modern untuk praktik TIK & asesmen.' }];
    return raw.split('\n').map((l: string) => l.trim()).filter(Boolean).map((l: string) => {
        const [name, ...rest] = l.split('|');
        return { name: name.trim(), desc: rest.join('|').trim() || 'Fasilitas penunjang pembelajaran.' };
    });
});
const extracurriculars = computed(() => (settings.value.school_extracurriculars || 'Pramuka, OSIS, Robotik').split(',').map((s: string) => s.trim()).filter(Boolean));
</script>

<template>
    <Head title="Profil Sekolah" />
    <ModernLayout>
        <section class="bg-white border-b border-slate-200 py-8 sm:py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Profil Institusi</span>
                <h1 class="font-modern-display font-extrabold text-3xl sm:text-4xl text-slate-900 mt-1">
                    {{ settings.school_name || 'Profil Sekolah' }}
                </h1>
                <div class="mt-6 flex overflow-x-auto modern-no-scrollbar gap-2">
                    <button
                        v-for="tab in [
                            { id: 'visi', label: 'Visi, Misi & Sambutan' },
                            { id: 'fasilitas', label: 'Fasilitas & Ekskul' },
                            { id: 'guru', label: `Tenaga Pendidik (${teachers?.length || 0})` },
                        ]"
                        :key="tab.id"
                        type="button"
                        @click="activeTab = tab.id as 'visi' | 'fasilitas' | 'guru'"
                        class="shrink-0 px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition"
                        :class="activeTab === tab.id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>
        </section>

        <section class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div v-show="activeTab === 'visi'" class="grid lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 bg-slate-900 text-white rounded-2xl p-6 sm:p-8">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Sambutan Kepala Sekolah</span>
                        <h2 class="font-modern-display font-bold text-xl mt-2">{{ settings.headmaster_name || 'Kepala Sekolah' }}</h2>
                        <p class="mt-3 text-sm text-slate-300 leading-relaxed whitespace-pre-line">
                            {{ settings.headmaster_greeting || 'Selamat datang di portal resmi sekolah.' }}
                        </p>
                    </div>
                    <div class="lg:col-span-7 space-y-5">
                        <div class="bg-white border border-slate-200 rounded-2xl p-6">
                            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Visi</span>
                            <p class="mt-2 font-modern-display font-bold text-lg text-slate-900">
                                {{ settings.school_vision || 'Mewujudkan generasi unggul dan berakhlak mulia.' }}
                            </p>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-6">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Misi</span>
                            <ul v-if="missions.length > 0" class="mt-3 space-y-2">
                                <li v-for="(m, i) in missions" :key="i" class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>{{ m }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div v-show="activeTab === 'fasilitas'" class="space-y-6">
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div v-for="(f, i) in facilities" :key="i" class="bg-white border border-slate-200 rounded-xl p-5 flex items-start gap-3">
                            <Building2 class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" aria-hidden="true" />
                            <div>
                                <h3 class="font-bold text-sm text-slate-900">{{ f.name }}</h3>
                                <p class="text-xs text-slate-600 mt-1">{{ f.desc }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-xl p-6">
                        <h3 class="font-modern-display font-bold text-base text-slate-900 mb-3">Ekstrakurikuler</h3>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="(e, i) in extracurriculars" :key="i" class="px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold text-slate-800">
                                {{ e }}
                            </span>
                        </div>
                    </div>
                </div>

                <div v-show="activeTab === 'guru'" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div v-for="t in teachers" :key="t.id" class="bg-white border border-slate-200 rounded-xl p-4 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-900 text-emerald-400 flex items-center justify-center font-bold shrink-0">
                            {{ (t.user?.name || 'G')[0] }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-slate-900 truncate">{{ t.user?.name }}</h3>
                            <p class="text-xs text-slate-500 truncate">{{ t.major || 'Pendidik' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </ModernLayout>
</template>
