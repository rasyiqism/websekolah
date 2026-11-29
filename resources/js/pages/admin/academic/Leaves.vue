<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, FileText, Plus, X } from '@lucide/vue';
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
            { title: 'Izin (Guru & Siswa)', href: '/admin/academic/leaves' },
        ],
    },
});

const props = defineProps<{
    initialTab?: string;
    studentLeaves: Array<{
        id: number;
        type: string;
        start_date: string;
        end_date: string;
        reason: string;
        attachment_path: string | null;
        status: string;
        review_notes: string | null;
        student?: { nis: string; user?: { name: string }; classes?: Array<{ name: string }> };
    }>;
    teacherLeaves: Array<{
        id: number;
        type: string;
        start_date: string;
        end_date: string;
        reason: string;
        attachment_path: string | null;
        status: string;
        review_notes: string | null;
        teacher?: { id: number; user?: { name: string } };
        substitute_teacher?: { id: number; user?: { name: string } } | null;
    }>;
    teachers: Array<{ id: number; user?: { name: string } }>;
    canReviewTeacherLeaves: boolean;
    ownTeacherId?: number | null;
}>();

const activeTab = ref<'student' | 'teacher'>(props.initialTab === 'teacher' ? 'teacher' : 'student');
const showTeacherModal = ref(false);

const pendingStudent = computed(() => props.studentLeaves.filter((l) => l.status === 'pending').length);
const pendingTeacher = computed(() => props.teacherLeaves.filter((l) => l.status === 'pending').length);

const stats = computed<StatItem[]>(() => [
    { label: 'Izin Siswa Pending', value: pendingStudent.value, tone: pendingStudent.value > 0 ? 'amber' : 'default' },
    { label: 'Total Izin Siswa', value: props.studentLeaves.length },
    { label: 'Izin Guru Pending', value: pendingTeacher.value, tone: pendingTeacher.value > 0 ? 'amber' : 'default' },
    { label: 'Total Izin Guru', value: props.teacherLeaves.length },
]);

const teacherForm = useForm({
    teacher_id: props.ownTeacherId ?? (props.teachers[0]?.id ?? ('' as number | '')),
    type: 'izin' as 'sakit' | 'izin' | 'cuti' | 'dinas',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: new Date().toISOString().slice(0, 10),
    reason: '',
    substitute_teacher_id: '' as number | '',
    attachment_file: null as File | null,
});

const submitTeacherLeave = () => {
    teacherForm.post('/admin/academic/teacher-leave-requests', {
        forceFormData: true,
        onSuccess: () => {
            teacherForm.reset('reason', 'substitute_teacher_id', 'attachment_file');
            showTeacherModal.value = false;
            activeTab.value = 'teacher';
        },
    });
};

const reviewStudentLeave = (id: number, status: 'approved' | 'rejected') => {
    router.patch(`/admin/academic/leave-requests/${id}`, { status });
};

const reviewTeacherLeave = (id: number, status: 'approved' | 'rejected') => {
    router.patch(`/admin/academic/teacher-leave-requests/${id}`, { status });
};

const studentColumns: TableColumn[] = [
    { key: 'student', label: 'Siswa', headerClass: 'sm:pl-4', cellClass: 'sm:pl-4' },
    { key: 'dates', label: 'Tanggal & Jenis', cellClass: 'text-xs' },
    { key: 'reason', label: 'Alasan & Bukti' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const teacherColumns: TableColumn[] = [
    { key: 'teacher', label: 'Guru', headerClass: 'sm:pl-4', cellClass: 'sm:pl-4' },
    { key: 'dates', label: 'Tanggal & Jenis', cellClass: 'text-xs' },
    { key: 'reason', label: 'Alasan, Pengganti & Bukti' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];
</script>

<template>
    <Head title="Izin (Guru & Siswa)" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button
                type="button"
                class="rounded-md px-2.5 py-1 font-medium"
                :class="activeTab === 'student' ? 'bg-foreground text-background' : ''"
                @click="activeTab = 'student'"
            >
                Izin Siswa ({{ pendingStudent }})
            </button>
            <button
                type="button"
                class="rounded-md px-2.5 py-1 font-medium"
                :class="activeTab === 'teacher' ? 'bg-foreground text-background' : ''"
                @click="activeTab = 'teacher'"
            >
                Izin Guru ({{ pendingTeacher }})
            </button>
        </div>
        <button
            v-if="canReviewTeacherLeaves || ownTeacherId"
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background hover:opacity-90"
            @click="showTeacherModal = true"
        >
            <Plus class="h-3.5 w-3.5" /> Ajukan Izin Guru
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <AppTable
            v-if="activeTab === 'student'"
            :columns="studentColumns"
            :items="studentLeaves"
            empty-text="Belum ada pengajuan surat izin siswa."
        >
            <template #cell-student="{ item }">
                <p class="text-[13px] font-semibold">{{ item.student?.user?.name || '-' }}</p>
                <p class="font-mono text-[11px] text-muted-foreground">
                    {{ item.student?.nis }} &middot; {{ item.student?.classes?.map((c: any) => c.name).join(', ') || '-' }}
                </p>
            </template>
            <template #cell-dates="{ item }">
                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase">{{ item.type }}</span>
                <p class="mt-1 font-mono text-[11px]">{{ item.start_date }} s.d. {{ item.end_date }}</p>
            </template>
            <template #cell-reason="{ item }">
                <p class="text-xs">{{ item.reason }}</p>
                <a
                    v-if="item.attachment_path"
                    :href="item.attachment_path"
                    target="_blank"
                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-blue-600 hover:underline"
                >
                    <FileText class="h-3 w-3" /> Lihat Bukti Lampiran
                </a>
            </template>
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : item.status === 'rejected' ? 'bg-red-500/15 text-red-700' : 'bg-amber-500/15 text-amber-700'"
                >
                    {{ item.status === 'approved' ? 'Disetujui' : item.status === 'rejected' ? 'Ditolak' : 'Menunggu' }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div v-if="item.status === 'pending'" class="inline-flex items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-emerald-600 text-white"
                        title="Setujui"
                        @click="reviewStudentLeave(item.id, 'approved')"
                    >
                        <Check class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-destructive text-white"
                        title="Tolak"
                        @click="reviewStudentLeave(item.id, 'rejected')"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>
                <span v-else class="text-[11px] text-muted-foreground">Selesai</span>
            </template>
        </AppTable>

        <AppTable
            v-else
            :columns="teacherColumns"
            :items="teacherLeaves"
            empty-text="Belum ada pengajuan izin guru."
        >
            <template #cell-teacher="{ item }">
                <p class="text-[13px] font-semibold">{{ item.teacher?.user?.name || '-' }}</p>
            </template>
            <template #cell-dates="{ item }">
                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase">{{ item.type }}</span>
                <p class="mt-1 font-mono text-[11px]">{{ item.start_date }} s.d. {{ item.end_date }}</p>
            </template>
            <template #cell-reason="{ item }">
                <p class="text-xs">{{ item.reason }}</p>
                <p v-if="item.substitute_teacher?.user?.name" class="mt-0.5 text-[11px] text-muted-foreground">
                    Pengganti: {{ item.substitute_teacher.user.name }}
                </p>
                <a
                    v-if="item.attachment_path"
                    :href="item.attachment_path"
                    target="_blank"
                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-blue-600 hover:underline"
                >
                    <FileText class="h-3 w-3" /> Lihat Bukti Lampiran
                </a>
            </template>
            <template #cell-status="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="item.status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : item.status === 'rejected' ? 'bg-red-500/15 text-red-700' : 'bg-amber-500/15 text-amber-700'"
                >
                    {{ item.status === 'approved' ? 'Disetujui' : item.status === 'rejected' ? 'Ditolak' : 'Menunggu' }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <div v-if="item.status === 'pending' && canReviewTeacherLeaves" class="inline-flex items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-emerald-600 text-white"
                        title="Setujui"
                        @click="reviewTeacherLeave(item.id, 'approved')"
                    >
                        <Check class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-7 w-7 items-center justify-center rounded bg-destructive text-white"
                        title="Tolak"
                        @click="reviewTeacherLeave(item.id, 'rejected')"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>
                <span v-else class="text-[11px] text-muted-foreground">{{ item.status === 'pending' ? 'Menunggu Admin' : 'Selesai' }}</span>
            </template>
        </AppTable>
    </div>

    <AppModal :open="showTeacherModal" title="Ajukan Izin Guru" @close="showTeacherModal = false">
        <form class="space-y-3" @submit.prevent="submitTeacherLeave">
            <div v-if="canReviewTeacherLeaves">
                <label class="mb-1 block text-xs font-medium">Guru</label>
                <select v-model="teacherForm.teacher_id" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                    <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
                </select>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-medium">Jenis</label>
                    <select v-model="teacherForm.type" class="h-9 w-full rounded-lg border bg-background px-2.5 text-sm">
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="cuti">Cuti</option>
                        <option value="dinas">Dinas Luar</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Dari Tanggal</label>
                    <input v-model="teacherForm.start_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-2.5 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium">Sampai Tanggal</label>
                    <input v-model="teacherForm.end_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-2.5 text-sm" />
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Guru Pengganti (Opsional)</label>
                <select v-model="teacherForm.substitute_teacher_id" class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                    <option value="">-- Tidak ada / Kosong --</option>
                    <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user?.name }}</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Alasan</label>
                <input v-model="teacherForm.reason" type="text" required placeholder="Keterangan izin / sakit / dinas..." class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Lampiran Bukti (Opsional, PDF/JPG/PNG)</label>
                <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="w-full text-xs"
                    @change="(e) => (teacherForm.attachment_file = (e.target as HTMLInputElement).files?.[0] ?? null)"
                />
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showTeacherModal = false">Batal</button>
                <button type="submit" :disabled="teacherForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </AppModal>
</template>
