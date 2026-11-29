<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CalendarOff, Printer } from '@lucide/vue';
import { computed, ref } from 'vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Jadwal Mengajar', href: '/admin/academic/my-schedule' },
        ],
    },
});

const props = defineProps<{
    schedules: Array<{
        id: number;
        day_of_week: string;
        period_start: number;
        period_count: number;
        start_time: string;
        end_time: string;
        room: string | null;
        school_class?: { id: number; name: string };
        subject?: { id: number; name: string };
        teacher?: { id: number; user?: { name: string } };
    }>;
    teachers: Array<{ id: number; user?: { name: string } }>;
    selectedTeacherId: number | null;
    canSelectTeacher: boolean;
    todayDayName: string;
    todayHoliday: { is_holiday: boolean; reason: string; type: string } | null;
}>();

const DAY_ORDER = ['sabtu', 'ahad', 'senin', 'selasa', 'rabu', 'kamis', 'jumat'];
const DAY_LABELS: Record<string, string> = {
    sabtu: 'Sabtu',
    ahad: 'Ahad',
    senin: 'Senin',
    selasa: 'Selasa',
    rabu: 'Rabu',
    kamis: 'Kamis',
    jumat: 'Jumat',
};

const teacherFilter = ref<string>(props.selectedTeacherId ? String(props.selectedTeacherId) : '');
const selectedDay = ref<string>('all');

const changeTeacher = () => {
    router.get('/admin/academic/my-schedule', { teacher_id: teacherFilter.value || undefined }, { preserveState: true, replace: true });
};

const availableDays = computed(() => {
    const present = new Set(props.schedules.map((s) => s.day_of_week));
    return DAY_ORDER.filter((d) => present.has(d));
});

const groupedDays = computed(() => {
    const days = selectedDay.value === 'all' ? availableDays.value : availableDays.value.filter((d) => d === selectedDay.value);
    return days.map((day) => {
        const items = props.schedules.filter((s) => s.day_of_week === day);
        const totalJp = items.reduce((sum, s) => sum + (s.period_count ?? 1), 0);
        return { day, label: DAY_LABELS[day] ?? day, items, totalJp };
    });
});

const stats = computed<StatItem[]>(() => {
    const totalJp = props.schedules.reduce((sum, s) => sum + (s.period_count ?? 1), 0);
    const todayJp = props.schedules
        .filter((s) => s.day_of_week === props.todayDayName)
        .reduce((sum, s) => sum + (s.period_count ?? 1), 0);
    const uniqueClasses = new Set(props.schedules.map((s) => s.school_class?.id).filter(Boolean)).size;

    return [
        { label: 'Hari Ini', value: DAY_LABELS[props.todayDayName] ?? props.todayDayName },
        { label: 'JP Hari Ini', value: `${todayJp} JP`, tone: todayJp > 0 ? 'emerald' : 'default' },
        { label: 'Total JP / Minggu', value: `${totalJp} JP` },
        { label: 'Rombel Diampu', value: uniqueClasses },
    ];
});

const printSchedule = () => window.print();
</script>

<template>
    <Head title="Jadwal Mengajar" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium hover:bg-muted print:hidden"
            @click="printSchedule"
        >
            <Printer class="h-3.5 w-3.5" /> Cetak Jadwal
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex flex-wrap items-center justify-between gap-3 bg-card px-4 py-3 sm:px-6 print:hidden">
            <div v-if="canSelectTeacher" class="flex items-center gap-2">
                <label for="teacher-select" class="text-xs font-medium text-muted-foreground">Guru:</label>
                <select
                    id="teacher-select"
                    v-model="teacherFilter"
                    class="h-8 rounded-lg border bg-background px-2.5 text-xs"
                    @change="changeTeacher"
                >
                    <option v-for="t in teachers" :key="t.id" :value="String(t.id)">{{ t.user?.name }}</option>
                </select>
            </div>
            <div v-else class="text-xs font-medium text-muted-foreground">
                Jadwal Mengajar Mingguan
            </div>

            <div v-if="availableDays.length > 0" class="flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    class="rounded-md px-2.5 py-1 text-[11px] font-medium transition-colors"
                    :class="selectedDay === 'all' ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground hover:text-foreground'"
                    @click="selectedDay = 'all'"
                >
                    Semua Hari
                </button>
                <button
                    v-for="day in availableDays"
                    :key="day"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-[11px] font-medium transition-colors"
                    :class="selectedDay === day ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground hover:text-foreground'"
                    @click="selectedDay = day"
                >
                    <span>{{ DAY_LABELS[day] ?? day }}</span>
                    <span
                        v-if="day === todayDayName"
                        class="h-1.5 w-1.5 rounded-full"
                        :class="selectedDay === day ? 'bg-emerald-400' : 'bg-emerald-600'"
                    />
                </button>
            </div>
        </div>

        <div v-if="todayHoliday?.is_holiday" class="flex items-center gap-2 bg-amber-500/15 px-4 py-3 text-xs font-medium text-amber-800 sm:px-6">
            <CalendarOff class="h-4 w-4 shrink-0" />
            <span>Hari ini ditandai sebagai <strong>{{ todayHoliday.reason }}</strong>.</span>
        </div>

        <div v-if="groupedDays.length > 0" class="grid gap-4 p-4 sm:p-6 lg:grid-cols-2">
            <div v-for="group in groupedDays" :key="group.day" class="overflow-hidden rounded-xl border bg-card">
                <div class="flex items-center justify-between border-b bg-muted/40 px-4 py-2.5 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold">{{ group.label }}</span>
                        <span
                            v-if="group.day === todayDayName"
                            class="rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-emerald-700"
                        >
                            Hari Ini
                        </span>
                    </div>
                    <span class="font-mono text-[11px] font-semibold text-muted-foreground">{{ group.totalJp }} JP</span>
                </div>
                <div class="divide-y divide-border text-sm">
                    <div v-for="sch in group.items" :key="sch.id" class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ sch.subject?.name || '-' }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                Kelas {{ sch.school_class?.name || '-' }}
                                <span v-if="sch.room"> &middot; Ruang {{ sch.room }}</span>
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-mono text-xs font-semibold">
                                JP {{ sch.period_start }}–{{ sch.period_start + sch.period_count - 1 }} ({{ sch.period_count }} JP)
                            </p>
                            <p class="font-mono text-[11px] text-muted-foreground">{{ sch.start_time }} - {{ sch.end_time }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div v-else class="p-6 text-center text-xs text-muted-foreground">
            Belum ada jadwal mengajar yang ditugaskan untuk tahun ajaran aktif.
        </div>
    </div>
</template>
