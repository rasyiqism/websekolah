<script setup lang="ts">
import { Calendar, CalendarOff } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    todayDayName?: string;
    todayHoliday?: { is_holiday: boolean; reason: string; type: string } | null;
    schedules: Array<{
        id: number;
        day_of_week: string;
        period_start?: number;
        period_count?: number;
        start_time: string;
        end_time: string;
        room?: string | null;
        subject?: { name: string };
        teacher?: { user?: { name: string } };
    }>;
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

const hasTodaySchedule = computed(() => Boolean(props.todayDayName && props.schedules.some((s) => s.day_of_week === props.todayDayName)));
const selectedDay = ref<string>(hasTodaySchedule.value && !props.todayHoliday?.is_holiday ? (props.todayDayName as string) : 'all');

const availableDays = computed(() => {
    const present = new Set(props.schedules.map((s) => s.day_of_week));
    return DAY_ORDER.filter((d) => present.has(d));
});

const groupedSchedules = computed(() => {
    const days = selectedDay.value === 'all' ? availableDays.value : availableDays.value.filter((d) => d === selectedDay.value);
    return days.map((day) => {
        const items = props.schedules.filter((s) => s.day_of_week === day);
        const totalJp = items.reduce((sum, s) => sum + (s.period_count ?? 1), 0);
        return { day, label: DAY_LABELS[day] ?? day, items, totalJp };
    });
});
</script>

<template>
    <div class="space-y-4 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-sm font-bold">
                <Calendar class="h-4 w-4" />
                <h2>Jadwal Pelajaran</h2>
            </div>
            <div v-if="availableDays.length > 0" class="flex flex-wrap items-center gap-1 print:hidden">
                <button
                    type="button"
                    class="rounded-md px-2.5 py-1 text-[11px] font-medium transition-colors"
                    :class="selectedDay === 'all' ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground hover:text-foreground'"
                    @click="selectedDay = 'all'"
                >
                    Semua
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
                        title="Hari Ini"
                    />
                </button>
            </div>
        </div>

        <div v-if="todayHoliday?.is_holiday" class="flex items-center gap-2 rounded-lg bg-amber-500/15 px-3 py-2 text-xs font-medium text-amber-800">
            <CalendarOff class="h-4 w-4 shrink-0" />
            <span>Hari ini ditandai libur: <strong>{{ todayHoliday.reason }}</strong>.</span>
        </div>

        <div v-if="groupedSchedules.length > 0" class="space-y-4">
            <div v-for="group in groupedSchedules" :key="group.day" class="overflow-hidden rounded-xl border">
                <div class="flex items-center justify-between border-b bg-muted/40 px-3.5 py-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold">{{ group.label }}</span>
                        <span
                            v-if="group.day === todayDayName"
                            class="rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-emerald-700"
                        >
                            Hari Ini
                        </span>
                    </div>
                    <span class="font-mono text-[11px] text-muted-foreground">{{ group.totalJp }} JP</span>
                </div>
                <div class="divide-y divide-border text-sm">
                    <div v-for="sch in group.items" :key="sch.id" class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ sch.subject?.name || '-' }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ sch.teacher?.user?.name || 'Guru belum ditentukan' }}
                                <span v-if="sch.room"> &middot; Ruang {{ sch.room }}</span>
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p v-if="sch.period_start" class="font-mono text-xs font-semibold">
                                JP {{ sch.period_start }}–{{ sch.period_start + (sch.period_count ?? 1) - 1 }}
                            </p>
                            <p class="font-mono text-[11px] text-muted-foreground">{{ sch.start_time }} - {{ sch.end_time }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p v-else class="text-xs text-muted-foreground">Belum ada jadwal pelajaran.</p>
    </div>
</template>
