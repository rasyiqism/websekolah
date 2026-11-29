<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Master Akademik', href: '/admin/academic/master' },
        ],
    },
});

const props = defineProps<{
    academicYears: Array<{ id: number; name: string; semester: string; start_date?: string; end_date?: string; is_active: boolean }>;
    classes: Array<{
        id: number;
        academic_year_id?: number;
        homeroom_teacher_id?: number | null;
        name: string;
        grade_level: string;
        major: string | null;
        capacity?: number;
        students_count: number;
        academic_year?: { id?: number; name: string; semester: string };
        homeroom_teacher?: { id?: number; user?: { name: string } };
    }>;
    subjects: Array<{ id: number; code: string; name: string; group_type: string; passing_grade: number }>;
    schedules: Array<{
        id: number;
        day_of_week: string;
        start_time: string;
        end_time: string;
        school_class?: { name: string };
        subject?: { name: string };
        teacher?: { user?: { name: string } };
    }>;
    teachers: Array<{ id: number; user?: { name: string } }>;
}>();

const activeTab = ref<'classes' | 'subjects' | 'schedules' | 'years'>('classes');
const showAllYears = ref(false);
const showCreateModal = ref(false);
const editingClassId = ref<number | null>(null);
const editingSubjectId = ref<number | null>(null);
const query = ref('');

const activeYear = computed(() => props.academicYears.find((y) => y.is_active) ?? null);

const filteredClasses = computed(() => {
    const q = query.value.trim().toLowerCase();
    return props.classes.filter((c) => {
        const matchYear = showAllYears.value || !activeYear.value || c.academic_year_id === activeYear.value.id || c.academic_year?.id === activeYear.value.id;
        const matchQuery = !q || c.name.toLowerCase().includes(q) || (c.homeroom_teacher?.user?.name ?? '').toLowerCase().includes(q);
        return matchYear && matchQuery;
    });
});

const filteredSubjects = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.subjects;
    return props.subjects.filter((s) => s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q));
});

const filteredSchedules = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.schedules;
    return props.schedules.filter(
        (sch) =>
            (sch.school_class?.name ?? '').toLowerCase().includes(q) ||
            (sch.subject?.name ?? '').toLowerCase().includes(q) ||
            (sch.teacher?.user?.name ?? '').toLowerCase().includes(q) ||
            sch.day_of_week.toLowerCase().includes(q),
    );
});

const filteredYears = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.academicYears;
    return props.academicYears.filter((y) => y.name.toLowerCase().includes(q) || y.semester.toLowerCase().includes(q));
});

const classColumns: TableColumn[] = [
    { key: 'name', label: 'Rombel', headerClass: 'sm:pl-4', cellClass: 'text-[13px] font-semibold sm:pl-4' },
    { key: 'grade_level', label: 'Tingkat', cellClass: 'font-mono text-[11px]' },
    { key: 'academic_year', label: 'Tahun Ajaran', cellClass: 'font-mono text-[11px] text-muted-foreground' },
    { key: 'homeroom', label: 'Wali Kelas' },
    { key: 'students_count', label: 'Siswa', align: 'center', cellClass: 'font-mono font-semibold' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const subjectColumns: TableColumn[] = [
    { key: 'code', label: 'Kode', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'name', label: 'Mata Pelajaran', cellClass: 'text-[13px] font-medium' },
    { key: 'group_type', label: 'Kelompok', cellClass: 'uppercase text-[11px]' },
    { key: 'passing_grade', label: 'KKM', align: 'center', cellClass: 'font-mono font-semibold' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const scheduleColumns: TableColumn[] = [
    { key: 'day_of_week', label: 'Hari', headerClass: 'sm:pl-4', cellClass: 'sm:pl-4' },
    { key: 'time', label: 'Jam', cellClass: 'font-mono text-[11px] text-muted-foreground' },
    { key: 'school_class', label: 'Kelas', cellClass: 'font-semibold' },
    { key: 'subject', label: 'Mapel' },
    { key: 'teacher', label: 'Guru' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const yearColumns: TableColumn[] = [
    { key: 'name', label: 'Tahun Ajaran', headerClass: 'sm:pl-4', cellClass: 'text-[13px] font-semibold sm:pl-4' },
    { key: 'semester', label: 'Semester', cellClass: 'uppercase text-[11px]' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const yearForm = useForm({ name: '2026/2027', semester: 'ganjil', start_date: '', end_date: '', is_active: true });
const classForm = useForm({
    academic_year_id: (activeYear.value?.id ?? props.academicYears[0]?.id ?? '') as number | '',
    homeroom_teacher_id: '' as number | '',
    grade_level: '10',
    name: '',
    major: 'Umum',
    capacity: 36,
});
const subjectForm = useForm({ code: '', name: '', group_type: 'wajib', passing_grade: 75 });
const scheduleForm = useForm({
    class_id: props.classes[0]?.id ?? '',
    subject_id: props.subjects[0]?.id ?? '',
    teacher_id: props.teachers[0]?.id ?? '',
    day_of_week: 'senin',
    start_time: '07:30',
    end_time: '09:00',
});

const modalTitle = computed(() => {
    if (activeTab.value === 'classes') return editingClassId.value ? 'Edit Kelas' : 'Tambah Kelas';
    if (activeTab.value === 'subjects') return editingSubjectId.value ? 'Edit Mapel' : 'Tambah Mapel';
    if (activeTab.value === 'schedules') return 'Tambah Jadwal';
    return 'Tambah Tahun Ajaran';
});

const openCreateModal = () => {
    editingClassId.value = null;
    editingSubjectId.value = null;
    classForm.reset('name');
    subjectForm.reset('code', 'name');
    showCreateModal.value = true;
};

const openEditClass = (item: (typeof props.classes)[number]) => {
    editingClassId.value = item.id;
    classForm.academic_year_id = item.academic_year_id ?? item.academic_year?.id ?? activeYear.value?.id ?? '';
    classForm.homeroom_teacher_id = item.homeroom_teacher_id ?? item.homeroom_teacher?.id ?? '';
    classForm.grade_level = item.grade_level;
    classForm.name = item.name;
    classForm.major = item.major ?? 'Umum';
    classForm.capacity = item.capacity ?? 36;
    showCreateModal.value = true;
};

const openEditSubject = (item: (typeof props.subjects)[number]) => {
    editingSubjectId.value = item.id;
    subjectForm.code = item.code;
    subjectForm.name = item.name;
    subjectForm.group_type = item.group_type;
    subjectForm.passing_grade = item.passing_grade;
    showCreateModal.value = true;
};

const stats = computed<StatItem[]>(() => [
    { label: 'Tahun Ajaran', value: props.academicYears.length },
    { label: 'Rombel Aktif', value: filteredClasses.value.length, tone: 'emerald' },
    { label: 'Siswa di Rombel', value: filteredClasses.value.reduce((sum, c) => sum + c.students_count, 0) },
    { label: 'Mata Pelajaran', value: props.subjects.length },
    { label: 'Jadwal Pelajaran', value: props.schedules.length },
]);

const submitClass = () => {
    if (editingClassId.value) {
        classForm.put(`/admin/academic/classes/${editingClassId.value}`, {
            onSuccess: () => {
                editingClassId.value = null;
                classForm.reset('name');
                showCreateModal.value = false;
            },
        });
        return;
    }
    classForm.post('/admin/academic/classes', {
        onSuccess: () => {
            classForm.reset('name');
            showCreateModal.value = false;
        },
    });
};

const submitSubject = () => {
    if (editingSubjectId.value) {
        subjectForm.put(`/admin/academic/subjects/${editingSubjectId.value}`, {
            onSuccess: () => {
                editingSubjectId.value = null;
                subjectForm.reset('code', 'name');
                showCreateModal.value = false;
            },
        });
        return;
    }
    subjectForm.post('/admin/academic/subjects', {
        onSuccess: () => {
            subjectForm.reset('code', 'name');
            showCreateModal.value = false;
        },
    });
};

const submitSchedule = () => {
    scheduleForm.post('/admin/academic/schedules', {
        onSuccess: () => {
            showCreateModal.value = false;
        },
    });
};

const submitYear = () => {
    yearForm.post('/admin/academic/years', {
        onSuccess: () => {
            showCreateModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="Master Akademik" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button
                v-for="tab in [
                    { id: 'classes', label: 'Kelas' },
                    { id: 'subjects', label: 'Mapel' },
                    { id: 'schedules', label: 'Jadwal' },
                    { id: 'years', label: 'Tahun' },
                ]"
                :key="tab.id"
                type="button"
                class="rounded-md px-2 py-1 font-medium transition"
                :class="activeTab === tab.id ? 'bg-foreground text-background' : 'text-muted-foreground hover:text-foreground'"
                @click="activeTab = tab.id as typeof activeTab"
            >
                {{ tab.label }}
            </button>
        </div>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1 rounded-lg bg-foreground px-3 text-xs font-medium text-background"
            @click="openCreateModal"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex flex-col gap-2 bg-card px-4 py-3 sm:flex-row sm:items-center sm:px-6">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="query"
                    type="search"
                    placeholder="Cari kelas, mapel, jadwal, atau tahun ajaran..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
            <button
                v-if="activeTab === 'classes' && activeYear"
                type="button"
                class="h-9 shrink-0 rounded-lg border border-input bg-background px-3 text-xs font-medium shadow-xs hover:bg-accent"
                @click="showAllYears = !showAllYears"
            >
                {{ showAllYears ? 'Tahun Aktif' : 'Semua Tahun' }}
            </button>
        </div>

        <AppTable v-if="activeTab === 'classes'" :columns="classColumns" :items="filteredClasses" empty-text="Belum ada kelas.">
            <template #cell-academic_year="{ item }">{{ item.academic_year?.name }} ({{ item.academic_year?.semester }})</template>
            <template #cell-homeroom="{ item }">{{ item.homeroom_teacher?.user?.name || '-' }}</template>
            <template #cell-students_count="{ item }">
                <span :class="item.students_count === 0 ? 'text-amber-600' : ''">{{ item.students_count }}</span>
            </template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-1">
                    <button
                        type="button"
                        aria-label="Edit kelas"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="openEditClass(item)"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Hapus kelas"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                        @click="router.delete(`/admin/academic/classes/${item.id}`)"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </template>
        </AppTable>

        <AppTable v-else-if="activeTab === 'subjects'" :columns="subjectColumns" :items="filteredSubjects" empty-text="Belum ada mata pelajaran.">
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-1">
                    <button
                        type="button"
                        aria-label="Edit mapel"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="openEditSubject(item)"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Hapus mapel"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                        @click="router.delete(`/admin/academic/subjects/${item.id}`)"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </template>
        </AppTable>

        <AppTable v-else-if="activeTab === 'schedules'" :columns="scheduleColumns" :items="filteredSchedules" empty-text="Belum ada jadwal pelajaran.">
            <template #cell-day_of_week="{ item }">
                <span class="rounded bg-primary/10 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-primary">{{ item.day_of_week }}</span>
            </template>
            <template #cell-time="{ item }">{{ item.start_time }} - {{ item.end_time }}</template>
            <template #cell-school_class="{ item }">{{ item.school_class?.name || '-' }}</template>
            <template #cell-subject="{ item }">{{ item.subject?.name || '-' }}</template>
            <template #cell-teacher="{ item }">{{ item.teacher?.user?.name || '-' }}</template>
            <template #cell-actions="{ item }">
                <button
                    type="button"
                    aria-label="Hapus jadwal"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                    @click="router.delete(`/admin/academic/schedules/${item.id}`)"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </template>
        </AppTable>

        <AppTable v-else :columns="yearColumns" :items="filteredYears" empty-text="Belum ada tahun ajaran.">
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.is_active ? 'bg-emerald-500/15 text-emerald-700' : 'bg-muted text-muted-foreground'"
                >
                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-1">
                    <button
                        v-if="!item.is_active"
                        type="button"
                        class="inline-flex h-7 items-center gap-1 rounded border px-2 text-[11px] hover:bg-muted"
                        @click="router.patch(`/admin/academic/years/${item.id}/activate`)"
                    >
                        <Check class="h-3 w-3" /> Aktifkan
                    </button>
                    <button
                        v-if="!item.is_active"
                        type="button"
                        aria-label="Hapus tahun ajaran"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                        @click="router.delete(`/admin/academic/years/${item.id}`)"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </template>
        </AppTable>
    </div>

    <!-- Modal Tambah Data Master -->
    <AppModal :open="showCreateModal" :title="modalTitle" @close="showCreateModal = false">
        <form v-if="activeTab === 'classes'" class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitClass">
            <select v-model="classForm.academic_year_id" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2">
                <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }} ({{ y.semester }})</option>
            </select>
            <input v-model="classForm.grade_level" type="text" placeholder="Tingkat (10/XI/7)" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="classForm.name" type="text" placeholder="Nama Rombel (X-A)" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <select v-model="classForm.homeroom_teacher_id" class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2">
                <option value="">-- Wali Kelas (Opsional) --</option>
                <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
            </select>
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showCreateModal = false">Batal</button>
                <button type="submit" :disabled="classForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>

        <form v-else-if="activeTab === 'subjects'" class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitSubject">
            <input v-model="subjectForm.code" type="text" placeholder="Kode (MAT-10)" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="subjectForm.passing_grade" type="number" placeholder="KKM" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <input v-model="subjectForm.name" type="text" placeholder="Nama Mata Pelajaran" required class="h-9 rounded-lg border bg-background px-3 text-sm sm:col-span-2" />
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showCreateModal = false">Batal</button>
                <button type="submit" :disabled="subjectForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>

        <form v-else-if="activeTab === 'schedules'" class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitSchedule">
            <select v-model="scheduleForm.class_id" required class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select v-model="scheduleForm.subject_id" required class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <select v-model="scheduleForm.teacher_id" required class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
            </select>
            <select v-model="scheduleForm.day_of_week" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="senin">Senin</option>
                <option value="selasa">Selasa</option>
                <option value="rabu">Rabu</option>
                <option value="kamis">Kamis</option>
                <option value="jumat">Jumat</option>
                <option value="sabtu">Sabtu</option>
            </select>
            <input v-model="scheduleForm.start_time" type="time" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="scheduleForm.end_time" type="time" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showCreateModal = false">Batal</button>
                <button type="submit" :disabled="scheduleForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>

        <form v-else class="grid gap-3 sm:grid-cols-2" @submit.prevent="submitYear">
            <input v-model="yearForm.name" type="text" placeholder="2026/2027" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            <select v-model="yearForm.semester" class="h-9 rounded-lg border bg-background px-3 text-sm">
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
            </select>
            <input v-model="yearForm.start_date" type="date" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <input v-model="yearForm.end_date" type="date" required class="h-9 rounded-lg border bg-background px-3 text-sm" />
            <div class="flex justify-end gap-2 pt-2 sm:col-span-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showCreateModal = false">Batal</button>
                <button type="submit" :disabled="yearForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>
</template>
