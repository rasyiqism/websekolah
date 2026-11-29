<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{
    lessonPeriods?: Array<{
        id: number;
        group_name: string;
        name: string;
        period_number: number | null;
        type: 'lesson' | 'break';
        start_time: string;
        end_time: string;
        duration_minutes: number;
    }>;
    holidays?: Array<{
        id: number;
        title: string;
        start_date: string;
        end_date: string;
        type: string;
    }>;
    weeklyHolidays?: string;
}>();

const periodForm = useForm({
    group_name: 'Umum',
    name: 'JP 1',
    period_number: 1,
    type: 'lesson' as 'lesson' | 'break',
    start_time: '07:00',
    end_time: '07:35',
});

const holidayForm = useForm({
    title: '',
    start_date: '',
    end_date: '',
    type: 'national' as 'national' | 'religious' | 'school',
    notes: '',
});

const weeklyDays = ref<string[]>(
    (props.weeklyHolidays ?? 'jumat').split(',').map((d) => d.trim()).filter(Boolean),
);

const allDays = [
    { id: 'sabtu', label: 'Sabtu' },
    { id: 'ahad', label: 'Ahad' },
    { id: 'senin', label: 'Senin' },
    { id: 'selasa', label: 'Selasa' },
    { id: 'rabu', label: 'Rabu' },
    { id: 'kamis', label: 'Kamis' },
    { id: 'jumat', label: 'Jumat' },
];

const saveWeeklyHolidays = () => {
    router.post('/admin/academic/weekly-holidays', { days: weeklyDays.value });
};

const submitPeriod = () => {
    periodForm.post('/admin/academic/lesson-periods', {
        onSuccess: () => periodForm.reset('name'),
    });
};

const submitHoliday = () => {
    holidayForm.post('/admin/academic/holidays', {
        onSuccess: () => holidayForm.reset(),
    });
};
</script>

<template>
    <div class="grid divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
        <div class="space-y-4 p-4 sm:p-6 lg:col-span-7">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Slot Jam Pelajaran &amp; Istirahat Dinamis
            </h2>
            <form class="grid gap-2 sm:grid-cols-6" @submit.prevent="submitPeriod">
                <input v-model="periodForm.group_name" type="text" placeholder="Grup (Kelas 1-2)" required class="h-9 rounded-lg border bg-background px-2.5 text-xs sm:col-span-2" />
                <input v-model="periodForm.name" type="text" placeholder="Nama (JP 1 / Istirahat)" required class="h-9 rounded-lg border bg-background px-2.5 text-xs sm:col-span-2" />
                <select v-model="periodForm.type" class="h-9 rounded-lg border bg-background px-2 text-xs">
                    <option value="lesson">Pelajaran</option>
                    <option value="break">Istirahat</option>
                </select>
                <input v-if="periodForm.type === 'lesson'" v-model="periodForm.period_number" type="number" min="1" placeholder="JP Ke" class="h-9 rounded-lg border bg-background px-2 font-mono text-xs" />
                <input v-model="periodForm.start_time" type="time" required class="h-9 rounded-lg border bg-background px-2 text-xs sm:col-span-2" />
                <input v-model="periodForm.end_time" type="time" required class="h-9 rounded-lg border bg-background px-2 text-xs sm:col-span-2" />
                <button type="submit" :disabled="periodForm.processing" class="h-9 rounded-lg bg-foreground px-3 text-xs font-medium text-background sm:col-span-2">
                    Tambah Slot
                </button>
            </form>

            <div v-if="lessonPeriods && lessonPeriods.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border text-xs">
                <div v-for="lp in lessonPeriods" :key="lp.id" class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                    <div>
                        <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[10px] font-semibold">{{ lp.group_name }}</span>
                        <span class="ml-2 font-semibold">{{ lp.name }}</span>
                        <span v-if="lp.type === 'break'" class="ml-1.5 rounded bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">Istirahat</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-muted-foreground">{{ lp.start_time }} - {{ lp.end_time }} ({{ lp.duration_minutes }}m)</span>
                        <button type="button" class="text-destructive hover:opacity-75" @click="router.delete(`/admin/academic/lesson-periods/${lp.id}`)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Belum ada slot jam pelajaran. Tambahkan per grup rombel (mis. Kelas 1-2, Kelas 3-6).</p>
        </div>

        <div class="space-y-5 p-4 sm:p-6 lg:col-span-5">
            <div class="space-y-2.5">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Hari Libur Mingguan</h2>
                <div class="flex flex-wrap gap-2">
                    <label v-for="d in allDays" :key="d.id" class="inline-flex items-center gap-1.5 rounded-lg border bg-card px-2.5 py-1.5 text-xs">
                        <input v-model="weeklyDays" type="checkbox" :value="d.id" />
                        <span>{{ d.label }}</span>
                    </label>
                </div>
                <button type="button" class="h-8 rounded-lg bg-foreground px-3 text-xs font-medium text-background" @click="saveWeeklyHolidays">
                    Simpan Libur Mingguan
                </button>
            </div>

            <div class="space-y-3 border-t border-border pt-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Kalender Hari Libur Khusus / Tanggal Merah</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="submitHoliday">
                    <input v-model="holidayForm.title" type="text" placeholder="Nama Libur (Maulid / Cuti)" required class="h-9 rounded-lg border bg-background px-2.5 text-xs sm:col-span-2" />
                    <input v-model="holidayForm.start_date" type="date" required class="h-9 rounded-lg border bg-background px-2.5 text-xs" />
                    <input v-model="holidayForm.end_date" type="date" required class="h-9 rounded-lg border bg-background px-2.5 text-xs" />
                    <select v-model="holidayForm.type" class="h-9 rounded-lg border bg-background px-2.5 text-xs">
                        <option value="national">Tanggal Merah Nasional</option>
                        <option value="religious">Hari Besar Keagamaan</option>
                        <option value="school">Libur Khusus Sekolah</option>
                    </select>
                    <button type="submit" :disabled="holidayForm.processing" class="h-9 rounded-lg bg-foreground px-3 text-xs font-medium text-background">
                        Tambah Libur
                    </button>
                </form>
                <div v-if="holidays && holidays.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border text-xs">
                    <div v-for="h in holidays" :key="h.id" class="flex items-center justify-between gap-2 px-3 py-2">
                        <div>
                            <p class="font-semibold">{{ h.title }}</p>
                            <p class="font-mono text-[11px] text-muted-foreground">{{ h.start_date }} s.d. {{ h.end_date }}</p>
                        </div>
                        <button type="button" class="text-destructive hover:opacity-75" @click="router.delete(`/admin/academic/holidays/${h.id}`)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
