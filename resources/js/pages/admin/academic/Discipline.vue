<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { MessageCircle, Plus, Printer, Search, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppTable, { type TableColumn } from '@/components/AppTable.vue';
import PageHeaderActions from '@/components/PageHeaderActions.vue';
import Pagination, { type PaginationLink } from '@/components/Pagination.vue';
import StatsRail, { type StatItem } from '@/components/StatsRail.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'BK & Poin Disiplin', href: '/admin/academic/discipline' },
        ],
    },
});

const props = defineProps<{
    rules: Array<{ id: number; name: string; type: string; points: number }>;
    records: {
        data: Array<{
            id: number;
            occurred_at: string;
            notes: string | null;
            student?: { id: number; nis: string; user?: { name: string } };
            rule?: { name: string; type: string; points: number };
        }>;
        links?: PaginationLink[];
    };
    students: Array<{
        id: number;
        nis: string;
        parent_phone?: string | null;
        user?: { name: string };
        classes?: Array<{ id: number; name: string }>;
    }>;
    classes: Array<{ id: number; name: string }>;
    studentSummaries: Array<{
        student_id: number;
        nis: string;
        name: string;
        class_name: string;
        parent_phone: string | null;
        violation_points: number;
        achievement_points: number;
        net_points: number;
        records_count: number;
    }>;
}>();

const activeTab = ref<'records' | 'summary' | 'rules'>('records');
const tableQuery = ref('');
const showRecordModal = ref(false);
const showRuleModal = ref(false);
const filterClassId = ref<string>('');
const studentQuery = ref('');

const recordColumns: TableColumn[] = [
    { key: 'occurred_at', label: 'Tanggal', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'student', label: 'Siswa', cellClass: 'text-[13px] font-medium' },
    { key: 'detail', label: 'Keterangan' },
    { key: 'points', label: 'Poin', cellClass: 'font-mono font-bold' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4 print:hidden', cellClass: 'sm:pr-4 print:hidden' },
];

const summaryColumns: TableColumn[] = [
    { key: 'nis', label: 'NIS', headerClass: 'sm:pl-4', cellClass: 'font-mono text-[11px] text-muted-foreground sm:pl-4' },
    { key: 'name', label: 'Nama Siswa', cellClass: 'text-[13px] font-medium' },
    { key: 'class_name', label: 'Kelas' },
    { key: 'violation_points', label: 'Pelanggaran', align: 'center', cellClass: 'font-mono font-semibold text-destructive' },
    { key: 'achievement_points', label: 'Prestasi', align: 'center', cellClass: 'font-mono font-semibold text-emerald-600' },
    { key: 'net_points', label: 'Saldo Poin', align: 'center', cellClass: 'font-mono font-bold' },
    { key: 'wa', label: 'Tindak Lanjut', align: 'right', headerClass: 'sm:pr-4 print:hidden', cellClass: 'sm:pr-4 print:hidden' },
];

const ruleColumns: TableColumn[] = [
    { key: 'points', label: 'Poin', headerClass: 'sm:pl-4', cellClass: 'font-mono font-bold sm:pl-4' },
    { key: 'name', label: 'Nama Pelanggaran / Prestasi', cellClass: 'text-[13px] font-medium' },
    { key: 'type', label: 'Jenis' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const filteredStudents = computed(() => {
    const q = studentQuery.value.trim().toLowerCase();
    return props.students.filter((s) => {
        const matchClass = !filterClassId.value || s.classes?.some((c) => String(c.id) === filterClassId.value);
        const matchQuery = !q || (s.user?.name ?? '').toLowerCase().includes(q) || s.nis.toLowerCase().includes(q);
        return matchClass && matchQuery;
    });
});

const filteredRecords = computed(() => {
    const q = tableQuery.value.trim().toLowerCase();
    if (!q) return props.records.data;
    return props.records.data.filter(
        (r) =>
            (r.student?.user?.name ?? '').toLowerCase().includes(q) ||
            (r.rule?.name ?? '').toLowerCase().includes(q) ||
            (r.notes ?? '').toLowerCase().includes(q),
    );
});

const filteredSummaries = computed(() => {
    const q = tableQuery.value.trim().toLowerCase();
    if (!q) return props.studentSummaries;
    return props.studentSummaries.filter(
        (row) => row.name.toLowerCase().includes(q) || row.nis.toLowerCase().includes(q) || row.class_name.toLowerCase().includes(q),
    );
});

const filteredRules = computed(() => {
    const q = tableQuery.value.trim().toLowerCase();
    if (!q) return props.rules;
    return props.rules.filter((r) => r.name.toLowerCase().includes(q));
});

const waDisciplineLink = (phone: string | null, studentName: string, violationPoints: number, achievementPoints: number) => {
    if (!phone) return '#';
    const clean = phone.replace(/[^0-9]/g, '').replace(/^0/, '62');
    const text = encodeURIComponent(
        `Assalamu'alaikum Bapak/Ibu Wali dari ${studentName}. Kami dari BK Sekolah menginformasikan rekap poin ananda saat ini: Pelanggaran (-${violationPoints}) dan Prestasi (+${achievementPoints}). Mohon kerja sama pembinaannya di rumah. Terima kasih.`,
    );
    return `https://wa.me/${clean}?text=${text}`;
};

const ruleForm = useForm({ name: '', type: 'violation', points: 10, description: '' });
const recordForm = useForm({
    student_id: '',
    discipline_rule_id: '',
    occurred_at: new Date().toISOString().slice(0, 10),
    notes: '',
});

const submitRecord = () => {
    recordForm.post('/admin/academic/discipline/records', {
        onSuccess: () => {
            recordForm.reset('notes');
            showRecordModal.value = false;
        },
    });
};

const submitRule = () => {
    ruleForm.post('/admin/academic/discipline/rules', {
        onSuccess: () => {
            ruleForm.reset('name', 'description');
            showRuleModal.value = false;
        },
    });
};

const printSummons = () => window.print();

const stats = computed<StatItem[]>(() => [
    { label: 'Total Catatan', value: props.records.data.length },
    { label: 'Aturan Poin', value: props.rules.length },
    { label: 'Siswa Tercatat', value: props.studentSummaries.length },
    { label: 'Saldo Positif', value: props.studentSummaries.filter((r) => r.net_points >= 0).length, tone: 'emerald' },
    { label: 'Saldo Negatif', value: props.studentSummaries.filter((r) => r.net_points < 0).length, tone: 'red' },
]);
</script>

<template>
    <Head title="BK & Poin Disiplin" />

    <PageHeaderActions>
        <div class="flex rounded-lg border p-0.5 text-xs">
            <button type="button" class="rounded-md px-2 py-1 font-medium" :class="activeTab === 'records' ? 'bg-foreground text-background' : ''" @click="activeTab = 'records'">
                Catatan
            </button>
            <button type="button" class="rounded-md px-2 py-1 font-medium" :class="activeTab === 'summary' ? 'bg-foreground text-background' : ''" @click="activeTab = 'summary'">
                Rekap Poin
            </button>
            <button type="button" class="rounded-md px-2 py-1 font-medium" :class="activeTab === 'rules' ? 'bg-foreground text-background' : ''" @click="activeTab = 'rules'">
                Aturan
            </button>
        </div>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1 rounded-lg bg-foreground px-3 text-xs font-medium text-background"
            @click="activeTab === 'rules' ? (showRuleModal = true) : (showRecordModal = true)"
        >
            <Plus class="h-3.5 w-3.5" /> {{ activeTab === 'rules' ? 'Aturan' : 'Catat' }}
        </button>
        <button type="button" class="inline-flex h-8 items-center gap-1 rounded-lg border px-2.5 text-xs" @click="printSummons">
            <Printer class="h-3.5 w-3.5" /> Cetak
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <div class="flex items-center bg-card px-4 py-3 sm:px-6">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="tableQuery"
                    type="search"
                    placeholder="Cari siswa / catatan..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </div>

        <AppTable v-if="activeTab === 'records'" :columns="recordColumns" :items="filteredRecords" empty-text="Belum ada catatan kedisiplinan.">
            <template #cell-student="{ item }">{{ item.student?.user?.name }}</template>
            <template #cell-detail="{ item }">
                <p class="font-semibold">{{ item.rule?.name }}</p>
                <p v-if="item.notes" class="text-[11px] text-muted-foreground">{{ item.notes }}</p>
            </template>
            <template #cell-points="{ item }">
                <span :class="item.rule?.type === 'achievement' ? 'text-emerald-600' : 'text-destructive'">
                    {{ item.rule?.type === 'achievement' ? '+' : '-' }}{{ item.rule?.points }}
                </span>
            </template>
            <template #cell-actions="{ item }">
                <button
                    type="button"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                    @click="router.delete(`/admin/academic/discipline/records/${item.id}`)"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </template>
            <template #bottom>
                <Pagination :links="records.links" />
            </template>
        </AppTable>

        <AppTable
            v-else-if="activeTab === 'summary'"
            :columns="summaryColumns"
            :items="filteredSummaries"
            row-key="student_id"
            empty-text="Belum ada rekap poin siswa."
        >
            <template #cell-violation_points="{ item }">-{{ item.violation_points }}</template>
            <template #cell-achievement_points="{ item }">+{{ item.achievement_points }}</template>
            <template #cell-net_points="{ item }">
                <span :class="item.net_points < 0 ? 'text-destructive' : 'text-emerald-600'">
                    {{ item.net_points >= 0 ? `+${item.net_points}` : item.net_points }}
                </span>
            </template>
            <template #cell-wa="{ item }">
                <a
                    v-if="item.parent_phone"
                    :href="waDisciplineLink(item.parent_phone, item.name, item.violation_points, item.achievement_points)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2 py-1 text-[11px] font-medium text-white"
                >
                    <MessageCircle class="h-3 w-3" aria-hidden="true" /> Hubungi WA
                </a>
                <span v-else class="text-[11px] text-muted-foreground">No. WA kosong</span>
            </template>
        </AppTable>

        <AppTable v-else :columns="ruleColumns" :items="filteredRules" empty-text="Belum ada aturan poin BK.">
            <template #cell-points="{ item }">
                <span
                    class="rounded px-1.5 py-0.5 font-mono text-[11px] font-bold"
                    :class="item.type === 'achievement' ? 'bg-emerald-500/15 text-emerald-700' : 'bg-red-500/15 text-red-700'"
                >
                    {{ item.type === 'achievement' ? '+' : '-' }}{{ item.points }}
                </span>
            </template>
            <template #cell-type="{ item }">{{ item.type === 'achievement' ? 'Prestasi' : 'Pelanggaran' }}</template>
            <template #cell-actions="{ item }">
                <button
                    type="button"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10"
                    @click="router.delete(`/admin/academic/discipline/rules/${item.id}`)"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </template>
        </AppTable>
    </div>

    <!-- Modal Catat Pelanggaran / Prestasi -->
    <AppModal :open="showRecordModal" title="Catat Poin Disiplin / Prestasi" @close="showRecordModal = false">
        <form class="space-y-3" @submit.prevent="submitRecord">
            <div class="grid gap-2 sm:grid-cols-2">
                <select v-model="filterClassId" class="h-9 rounded-lg border bg-background px-3 text-xs">
                    <option value="">Semua Kelas</option>
                    <option v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                </select>
                <input v-model="studentQuery" type="text" placeholder="Filter nama / NIS..." class="h-9 rounded-lg border bg-background px-3 text-xs" />
            </div>
            <select v-model="recordForm.student_id" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                <option value="">-- Pilih Siswa ({{ filteredStudents.length }}) --</option>
                <option v-for="s in filteredStudents" :key="s.id" :value="s.id">{{ s.user?.name }} ({{ s.nis }})</option>
            </select>
            <select v-model="recordForm.discipline_rule_id" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm">
                <option value="">-- Pilih Pelanggaran / Prestasi --</option>
                <option v-for="r in rules" :key="r.id" :value="r.id">
                    [{{ r.type === 'achievement' ? '+' : '-' }}{{ r.points }}] {{ r.name }}
                </option>
            </select>
            <input v-model="recordForm.occurred_at" type="date" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <input v-model="recordForm.notes" type="text" placeholder="Catatan tindak lanjut..." class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showRecordModal = false">Batal</button>
                <button type="submit" :disabled="recordForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>

    <!-- Modal Tambah Aturan Poin -->
    <AppModal :open="showRuleModal" title="Tambah Aturan Poin BK" @close="showRuleModal = false">
        <form class="space-y-3" @submit.prevent="submitRule">
            <input v-model="ruleForm.name" type="text" placeholder="Nama Pelanggaran / Prestasi" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <div class="grid grid-cols-2 gap-3">
                <select v-model="ruleForm.type" class="h-9 rounded-lg border bg-background px-3 text-sm">
                    <option value="violation">Pelanggaran (-)</option>
                    <option value="achievement">Prestasi (+)</option>
                </select>
                <input v-model="ruleForm.points" type="number" min="1" max="100" required class="h-9 rounded-lg border bg-background px-3 font-mono text-sm" />
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs font-medium" @click="showRuleModal = false">Batal</button>
                <button type="submit" :disabled="ruleForm.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>
</template>
