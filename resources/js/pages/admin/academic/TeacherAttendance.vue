<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarOff, Save } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Presensi Guru', href: '/admin/academic/teacher-attendance' },
        ],
    },
});

const props = defineProps<{
    date: string;
    dayName: string;
    month: string;
    holiday: { is_holiday: boolean; reason: string; type: string } | null;
    schedules: Array<{
        id: number;
        period_start: number;
        period_count: number;
        start_time: string;
        end_time: string;
        room: string | null;
        school_class?: { id: number; name: string };
        subject?: { id: number; name: string };
        teacher?: { id: number; user?: { name: string } };
    }>;
    existing: Record<number, { status: string; substitute_teacher_id: number | null; teaching_topic: string | null; notes: string | null }>;
    teachers: Array<{ id: number; user?: { name: string } }>;
    classes: Array<{ id: number; name: string }>;
    filters?: { teacher_id?: string; class_id?: string };
    monthlySummary: Array<{
        teacher_id: number;
        name: string;
        nip: string | null;
        weekly_jp: number;
        hadir_jp: number;
        izin_jp: number;
        sakit_jp: number;
        alpa_jp: number;
        digantikan_jp: number;
    }>;
}>();

const date = ref(props.date);
const month = ref(props.month);
const teacherId = ref(props.filters?.teacher_id ?? '');
const classId = ref(props.filters?.class_id ?? '');
const viewMode = ref<'daily' | 'monthly'>('daily');

const form = useForm({
    date: props.date,
    records: props.schedules.map((sch) => ({
        schedule_id: sch.id,
        status: props.existing[sch.id]?.status ?? 'hadir',
        substitute_teacher_id: props.existing[sch.id]?.substitute_teacher_id ?? ('' as number | ''),
        teaching_topic: props.existing[sch.id]?.teaching_topic ?? '',
        notes: props.existing[sch.id]?.notes ?? '',
    })),
});

const changeFilter = () => {
    router.get('/admin/academic/teacher-attendance', {
        date: date.value,
        month: month.value,
        teacher_id: teacherId.value || undefined,
        class_id: classId.value || undefined,
    });
};

const submit = () => {
    form.date = date.value;
    form.post('/admin/academic/teacher-attendance');
};

const stats = computed<StatItem[]>(() => {
    if (viewMode.value === 'monthly') {
        const hadir = props.monthlySummary.reduce((s, r) => s + r.hadir_jp, 0);
        const izin = props.monthlySummary.reduce((s, r) => s + r.izin_jp + r.sakit_jp, 0);
        const alpa = props.monthlySummary.reduce((s, r) => s + r.alpa_jp, 0);
        return [
            { label: 'Total Guru', value: props.monthlySummary.length },
            { label: 'JP Hadir (Bulan)', value: hadir, tone: 'emerald' },
            { label: 'JP Izin/Sakit', value: izin, tone: 'amber' },
            { label: 'JP Alpa', value: alpa, tone: alpa > 0 ? 'red' : 'default' },
        ];
    }

    const totalJp = props.schedules.reduce((s, sch) => s + sch.period_count, 0);
    const hadir = form.records.filter((r) => r.status === 'hadir').length;
    const alpa = form.records.filter((r) => r.status === 'alpa').length;
    return [
        { label: 'Hari', value: props.dayName.toUpperCase() },
        { label: 'Sesi Jadwal', value: props.schedules.length },
        { label: 'Total JP Hari Ini', value: totalJp },
        { label: 'Hadir', value: hadir, tone: 'emerald' },
        { label: 'Alpa', value: alpa, tone: alpa > 0 ? 'red' : 'default' },
    ];
});

const dailyColumns: TableColumn[] = [
    { key: 'slot', label: 'Jam / JP', headerClass: 'sm:pl-4', cellClass: 'font-mono text-xs sm:pl-4' },
    { key: 'class_subject', label: 'Rombel & Mapel' },
    { key: 'teacher', label: 'Guru Pengampu', cellClass: 'text-sm font-medium' },
    { key: 'status', label: 'Kehadiran' },
    { key: 'topic', label: 'Materi / Pengganti', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const monthlyColumns: TableColumn[] = [
    { key: 'name', label: 'Nama Guru', headerClass: 'sm:pl-4', cellClass: 'text-sm font-medium sm:pl-4' },
    { key: 'weekly_jp', label: 'Beban/Mgg', align: 'center', cellClass: 'font-mono text-xs' },
    { key: 'hadir_jp', label: 'Hadir (JP)', align: 'center', cellClass: 'font-mono font-semibold text-emerald-700' },
    { key: 'izin_jp', label: 'Izin (JP)', align: 'center', cellClass: 'font-mono text-amber-700' },
    { key: 'sakit_jp', label: 'Sakit (JP)', align: 'center', cellClass: 'font-mono text-amber-700' },
    { key: 'digantikan_jp', label: 'Digantikan', align: 'center', cellClass: 'font-mono text-xs' },
    { key: 'alpa_jp', label: 'Alpa (JP)', align: 'right', headerClass: 'sm:pr-4', cellClass: 'font-mono font-bold text-destructive sm:pr-4' },
];
</script>

<template>
    <Head title="Presensi Mengajar Guru" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button type="button" class="rounded-md px-2.5 py-1 font-medium" :class="viewMode === 'daily' ? 'bg-foreground text-background' : ''" @click="viewMode = 'daily'">
                Harian / Jadwal
            </button>
            <button type="button" class="rounded-md px-2.5 py-1 font-medium" :class="viewMode === 'monthly' ? 'bg-foreground text-background' : ''" @click="viewMode = 'monthly'">
                Rekap JP Bulanan
            </button>
        </div>
        <button
            v-if="viewMode === 'daily' && schedules.length > 0"
            type="button"
            :disabled="form.processing"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3.5 text-xs font-medium text-background"
            @click="submit"
        >
            <Save class="h-3.5 w-3.5" /> Simpan Presensi
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex flex-wrap items-center gap-3 bg-card px-4 py-3 sm:px-6">
            <input v-if="viewMode === 'daily'" v-model="date" type="date" class="h-9 rounded-lg border bg-background px-3 text-xs" @change="changeFilter" />
            <input v-else v-model="month" type="month" class="h-9 rounded-lg border bg-background px-3 text-xs" @change="changeFilter" />
            <select v-model="classId" class="h-9 rounded-lg border bg-background px-3 text-xs" @change="changeFilter">
                <option value="">Semua Rombel</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select v-model="teacherId" class="h-9 rounded-lg border bg-background px-3 text-xs" @change="changeFilter">
                <option value="">Semua Guru</option>
                <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
            </select>
        </div>

        <div v-if="holiday && viewMode === 'daily'" class="flex items-center gap-2 bg-amber-500/15 px-4 py-3 text-xs font-medium text-amber-800 sm:px-6">
            <CalendarOff class="h-4 w-4 shrink-0" />
            <span>Tanggal ini ditandai sebagai <strong>{{ holiday.reason }}</strong>.</span>
        </div>

        <AppTable
            v-if="viewMode === 'daily'"
            :columns="dailyColumns"
            :items="schedules"
            empty-text="Tidak ada jadwal mengajar pada hari ini."
        >
            <template #cell-slot="{ item }">
                <p class="font-bold">JP {{ item.period_start }}–{{ item.period_start + item.period_count - 1 }} ({{ item.period_count }} JP)</p>
                <p class="text-[11px] text-muted-foreground">{{ item.start_time }} - {{ item.end_time }}</p>
            </template>
            <template #cell-class_subject="{ item }">
                <p class="text-[13px] font-semibold">{{ item.school_class?.name }} &middot; {{ item.subject?.name }}</p>
                <p v-if="item.room" class="text-[11px] text-muted-foreground">Ruang: {{ item.room }}</p>
            </template>
            <template #cell-teacher="{ item }">{{ item.teacher?.user?.name || '-' }}</template>
            <template #cell-status="{ index }">
                <select v-model="form.records[index].status" class="h-8 rounded border bg-background px-2 text-xs font-medium">
                    <option value="hadir">Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="digantikan">Digantikan</option>
                    <option value="alpa">Alpa</option>
                </select>
            </template>
            <template #cell-topic="{ index }">
                <div class="flex flex-col gap-1.5">
                    <input
                        v-model="form.records[index].teaching_topic"
                        type="text"
                        placeholder="Materi / jurnal singkat..."
                        class="h-8 w-full rounded border bg-background px-2 text-xs"
                    />
                    <select
                        v-if="form.records[index].status === 'digantikan'"
                        v-model="form.records[index].substitute_teacher_id"
                        class="h-8 w-full rounded border bg-background px-2 text-xs"
                    >
                        <option value="">-- Pilih Guru Pengganti --</option>
                        <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
                    </select>
                </div>
            </template>
        </AppTable>

        <AppTable v-else :columns="monthlyColumns" :items="monthlySummary" empty-text="Belum ada data guru." />
    </div>
</template>
