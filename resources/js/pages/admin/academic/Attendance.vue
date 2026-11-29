<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarOff, MessageCircle, Printer, Save, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Presensi Siswa', href: '/admin/academic/attendance' },
        ],
    },
});

const props = defineProps<{
    classes: Array<{ id: number; name: string }>;
    selectedClassId: number;
    date: string;
    dayName: string;
    month: string;
    holiday: { is_holiday: boolean; reason: string; type: string } | null;
    daySchedules: Array<{
        id: number;
        period_start: number;
        period_count: number;
        start_time: string;
        end_time: string;
        subject?: { name: string };
        teacher?: { user?: { name: string } };
    }>;
    selectedScheduleId: number;
    students: Array<{ id: number; nis: string; parent_phone: string | null; user?: { name: string } }>;
    existing: Record<number, { status: string; notes: string | null }>;
    approvedLeaves: Record<number, { id: number; type: string; reason: string; attachment_path: string | null }>;
    monthlySummary: Record<
        number,
        { hadir: number; sakit: number; izin: number; alpa: number; hadir_jp: number; sakit_jp: number; izin_jp: number; alpa_jp: number; percentage: number }
    >;
}>();

const classId = ref(String(props.selectedClassId));
const scheduleId = ref(String(props.selectedScheduleId || 0));
const date = ref(props.date);
const month = ref(props.month);
const viewMode = ref<'daily' | 'monthly'>('daily');
const searchQuery = ref('');
const isSaved = computed(() => Object.keys(props.existing).length > 0);

const studentIndexById = computed(() => new Map(props.students.map((s, idx) => [s.id, idx])));
const filteredStudents = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.students;
    return props.students.filter(
        (s) => (s.user?.name ?? '').toLowerCase().includes(q) || s.nis.toLowerCase().includes(q),
    );
});

const form = useForm({
    class_id: props.selectedClassId,
    schedule_id: props.selectedScheduleId || null as number | null,
    date: props.date,
    records: props.students.map((s) => ({
        student_id: s.id,
        status: props.existing[s.id]?.status ?? (props.approvedLeaves[s.id]?.type === 'sakit' ? 'sakit' : props.approvedLeaves[s.id] ? 'izin' : 'hadir'),
        notes: props.existing[s.id]?.notes ?? (props.approvedLeaves[s.id] ? `Izin disetujui: ${props.approvedLeaves[s.id].reason}` : ''),
    })),
});

const changeFilter = () => {
    router.get('/admin/academic/attendance', {
        class_id: classId.value,
        schedule_id: scheduleId.value !== '0' ? scheduleId.value : undefined,
        date: date.value,
        month: month.value,
    });
};

const submit = () => {
    form.class_id = Number(classId.value);
    form.schedule_id = scheduleId.value !== '0' ? Number(scheduleId.value) : null;
    form.date = date.value;
    form.post('/admin/academic/attendance');
};

const waParentLink = (phone: string | null, studentName: string, status: string, notes = '') => {
    if (!phone) return '#';
    const clean = phone.replace(/[^0-9]/g, '').replace(/^0/, '62');
    const noteSuffix = notes.trim() ? ` Catatan: ${notes.trim()}.` : '';
    const text = encodeURIComponent(
        `Assalamu'alaikum Bapak/Ibu Wali dari ${studentName}. Kami menginformasikan bahwa pada tanggal ${date.value}, ananda tercatat berstatus ${status.toUpperCase()}.${noteSuffix} Mohon konfirmasinya. Terima kasih.`,
    );
    return `https://wa.me/${clean}?text=${text}`;
};

const dailyStats = computed(() => {
    const counts = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
    for (const r of form.records) {
        if (r.status in counts) {
            counts[r.status as keyof typeof counts]++;
        }
    }
    return counts;
});

const monthlyStats = computed(() => {
    const counts = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
    for (const s of Object.values(props.monthlySummary)) {
        counts.hadir += s.hadir_jp ?? s.hadir;
        counts.sakit += s.sakit_jp ?? s.sakit;
        counts.izin += s.izin_jp ?? s.izin;
        counts.alpa += s.alpa_jp ?? s.alpa;
    }
    return counts;
});

const printReport = () => window.print();

const dailyColumns: TableColumn[] = [
    { key: 'nis', label: 'NIS', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'name', label: 'Nama Siswa', cellClass: 'text-[13px] font-medium' },
    { key: 'status', label: 'Kehadiran' },
    { key: 'notes', label: 'Catatan' },
    { key: 'wa', label: 'Info Ortu', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const monthlyColumns: TableColumn[] = [
    { key: 'nis', label: 'NIS', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'name', label: 'Nama Siswa', cellClass: 'text-[13px] font-medium' },
    { key: 'hadir', label: 'Hadir (JP)', align: 'center', cellClass: 'font-mono' },
    { key: 'sakit', label: 'Sakit (JP)', align: 'center', cellClass: 'font-mono' },
    { key: 'izin', label: 'Izin (JP)', align: 'center', cellClass: 'font-mono' },
    { key: 'alpa', label: 'Alpa (JP)', align: 'center', cellClass: 'font-mono text-red-600' },
    { key: 'percentage', label: 'Persentase', align: 'right', headerClass: 'sm:pr-4', cellClass: 'font-mono font-bold sm:pr-4' },
];

const stats = computed<StatItem[]>(() => {
    const active = viewMode.value === 'monthly' ? monthlyStats.value : dailyStats.value;
    return [
        { label: 'Total Siswa Kelas', value: props.students.length },
        { label: viewMode.value === 'monthly' ? 'Hadir (JP)' : 'Hadir', value: active.hadir, tone: 'emerald' },
        { label: viewMode.value === 'monthly' ? 'Sakit (JP)' : 'Sakit', value: active.sakit, tone: 'amber' },
        { label: viewMode.value === 'monthly' ? 'Izin (JP)' : 'Izin', value: active.izin, tone: 'amber' },
        { label: viewMode.value === 'monthly' ? 'Alpa (JP)' : 'Alpa', value: active.alpa, tone: active.alpa > 0 ? 'red' : 'default' },
    ];
});
</script>

<template>
    <Head title="Presensi Siswa" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button type="button" class="rounded-md px-2.5 py-1 font-medium" :class="viewMode === 'daily' ? 'bg-foreground text-background' : ''" @click="viewMode = 'daily'">
                Input Presensi
            </button>
            <button type="button" class="rounded-md px-2.5 py-1 font-medium" :class="viewMode === 'monthly' ? 'bg-foreground text-background' : ''" @click="viewMode = 'monthly'">
                Rekap Bulanan
            </button>
        </div>
        <span
            v-if="viewMode === 'daily' && students.length > 0"
            class="rounded-md px-2 py-1 font-mono text-[10px] font-semibold"
            :class="isSaved ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-700 dark:text-amber-400'"
        >
            {{ isSaved ? 'Tersimpan' : 'Belum Diisi' }}
        </span>
        <button
            v-if="viewMode === 'daily' && students.length > 0"
            type="button"
            :disabled="form.processing"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="submit"
        >
            <Save class="h-3.5 w-3.5" /> Simpan
        </button>
        <button v-if="viewMode === 'monthly'" type="button" class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs font-medium hover:bg-muted" @click="printReport">
            <Printer class="h-3.5 w-3.5" /> Cetak
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex flex-wrap items-center gap-2 bg-card px-4 py-3 sm:px-6">
            <div class="relative min-w-48 flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari nama siswa atau NIS..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs outline-none"
                />
            </div>
            <Select v-model="classId" @update:model-value="() => { scheduleId = '0'; changeFilter(); }">
                <SelectTrigger class="h-9 min-w-36 rounded-lg bg-background text-xs">
                    <SelectValue placeholder="Pilih Kelas" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                </SelectContent>
            </Select>
            <select
                v-if="viewMode === 'daily'"
                v-model="scheduleId"
                class="h-9 rounded-lg border border-input bg-background px-3 text-xs shadow-xs"
                @change="changeFilter"
            >
                <option value="0">Presensi Harian (Wali Kelas)</option>
                <option v-for="sch in daySchedules" :key="sch.id" :value="String(sch.id)">
                    JP {{ sch.period_start }}–{{ sch.period_start + sch.period_count - 1 }} ({{ sch.period_count }} JP) &middot; {{ sch.subject?.name }}
                </option>
            </select>
            <input
                v-if="viewMode === 'daily'"
                v-model="date"
                type="date"
                class="h-9 rounded-lg border border-input bg-background px-3 text-xs shadow-xs"
                @change="() => { scheduleId = '0'; changeFilter(); }"
            />
            <input
                v-else
                v-model="month"
                type="month"
                class="h-9 rounded-lg border border-input bg-background px-3 text-xs shadow-xs"
                @change="changeFilter"
            />
        </div>

        <div v-if="holiday && viewMode === 'daily'" class="flex items-center gap-2 bg-amber-500/15 px-4 py-3 text-xs font-medium text-amber-800 sm:px-6">
            <CalendarOff class="h-4 w-4 shrink-0" />
            <span>Tanggal ini ({{ dayName.toUpperCase() }}) ditandai sebagai <strong>{{ holiday.reason }}</strong>.</span>
        </div>

        <template v-if="students.length > 0">
            <AppTable v-if="viewMode === 'daily'" :columns="dailyColumns" :items="filteredStudents">
                <template #cell-name="{ item }">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span>{{ item.user?.name }}</span>
                        <span
                            v-if="approvedLeaves[item.id]"
                            class="rounded bg-blue-500/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-blue-700"
                        >
                            Surat {{ approvedLeaves[item.id].type }}
                        </span>
                    </div>
                </template>
                <template #cell-status="{ item, index }">
                    <select v-model="form.records[studentIndexById.get(item.id) ?? index].status" class="h-7 rounded-md border bg-background px-2 text-xs">
                        <option value="hadir">Hadir</option>
                        <option value="sakit">Sakit</option>
                        <option value="izin">Izin</option>
                        <option value="alpa">Alpa</option>
                    </select>
                </template>
                <template #cell-notes="{ item, index }">
                    <input v-model="form.records[studentIndexById.get(item.id) ?? index].notes" type="text" placeholder="Keterangan..." class="h-7 w-full rounded-md border bg-background px-2 text-xs" />
                </template>
                <template #cell-wa="{ item, index }">
                    <a
                        v-if="item.parent_phone && form.records[studentIndexById.get(item.id) ?? index].status !== 'hadir'"
                        :href="waParentLink(item.parent_phone, item.user?.name || '', form.records[studentIndexById.get(item.id) ?? index].status, form.records[studentIndexById.get(item.id) ?? index].notes)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2 py-1 text-[11px] font-medium text-white"
                    >
                        <MessageCircle class="h-3 w-3" /> Hubungi WA
                    </a>
                </template>
            </AppTable>

            <!-- Rekap Bulanan -->
            <AppTable v-else :columns="monthlyColumns" :items="filteredStudents">
                <template #top>
                    <div class="hidden border-b p-3 print:block">
                        <h2 class="text-sm font-bold">Rekapitulasi Presensi Bulanan ({{ month }})</h2>
                    </div>
                </template>
                <template #cell-name="{ item }">{{ item.user?.name }}</template>
                <template #cell-hadir="{ item }">{{ monthlySummary[item.id]?.hadir_jp ?? monthlySummary[item.id]?.hadir ?? 0 }}</template>
                <template #cell-sakit="{ item }">{{ monthlySummary[item.id]?.sakit_jp ?? monthlySummary[item.id]?.sakit ?? 0 }}</template>
                <template #cell-izin="{ item }">{{ monthlySummary[item.id]?.izin_jp ?? monthlySummary[item.id]?.izin ?? 0 }}</template>
                <template #cell-alpa="{ item }">{{ monthlySummary[item.id]?.alpa_jp ?? monthlySummary[item.id]?.alpa ?? 0 }}</template>
                <template #cell-percentage="{ item }">{{ monthlySummary[item.id]?.percentage ?? 100 }}%</template>
            </AppTable>
        </template>
        <div v-else class="flex flex-1 flex-col items-center justify-center gap-2 p-10 text-center text-sm text-muted-foreground">
            <p>Belum ada siswa di kelas yang dipilih.</p>
            <Link href="/admin/academic/students" class="text-xs font-semibold text-foreground underline">Kelola Data Induk Siswa</Link>
        </div>
    </div>
</template>
