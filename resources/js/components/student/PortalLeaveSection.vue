<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FileText } from '@lucide/vue';

const props = defineProps<{
    studentId?: number;
    leaveRequests?: Array<{
        id: number;
        type: string;
        start_date: string;
        end_date: string;
        reason: string;
        attachment_path: string | null;
        status: string;
        review_notes: string | null;
        reviewer?: { name: string } | null;
    }>;
}>();

const leaveForm = useForm({
    student_id: props.studentId ?? ('' as number | ''),
    type: 'sakit' as 'sakit' | 'izin' | 'dispen',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: new Date().toISOString().slice(0, 10),
    reason: '',
    attachment_file: null as File | null,
});

const submitLeaveRequest = () => {
    leaveForm.student_id = props.studentId ?? '';
    leaveForm.post('/portal/leave-requests', {
        forceFormData: true,
        onSuccess: () => leaveForm.reset('reason', 'attachment_file'),
    });
};
</script>

<template>
    <div class="space-y-4 p-4 sm:p-6 print:hidden">
        <div class="flex items-center gap-2 text-sm font-bold">
            <FileText class="h-4 w-4 text-blue-600" />
            <h2>Surat Izin Siswa (Self-Service)</h2>
        </div>
        <form class="grid gap-3 rounded-xl border bg-muted/20 p-4 sm:grid-cols-3" @submit.prevent="submitLeaveRequest">
            <div>
                <label class="mb-1 block text-[11px] font-medium">Jenis Izin</label>
                <select v-model="leaveForm.type" class="h-9 w-full rounded-lg border bg-background px-2.5 text-xs">
                    <option value="sakit">Sakit</option>
                    <option value="izin">Izin</option>
                    <option value="dispen">Dispensasi</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-medium">Dari Tanggal</label>
                <input v-model="leaveForm.start_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-2.5 text-xs" />
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-medium">Sampai Tanggal</label>
                <input v-model="leaveForm.end_date" type="date" required class="h-9 w-full rounded-lg border bg-background px-2.5 text-xs" />
            </div>
            <div class="sm:col-span-3">
                <input v-model="leaveForm.reason" type="text" required placeholder="Alasan izin / sakit..." class="h-9 w-full rounded-lg border bg-background px-3 text-xs" />
            </div>
            <div class="sm:col-span-2">
                <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs" @change="(e) => (leaveForm.attachment_file = (e.target as HTMLInputElement).files?.[0] ?? null)" />
            </div>
            <button type="submit" :disabled="leaveForm.processing" class="h-9 rounded-lg bg-foreground px-3 text-xs font-medium text-background">
                Ajukan Izin
            </button>
        </form>

        <div v-if="leaveRequests && leaveRequests.length > 0" class="divide-y divide-border rounded-xl border text-xs">
            <div v-for="lr in leaveRequests" :key="lr.id" class="flex items-center justify-between gap-3 p-3">
                <div>
                    <p class="font-semibold uppercase">{{ lr.type }} &middot; <span class="font-mono">{{ lr.start_date }} s.d. {{ lr.end_date }}</span></p>
                    <p class="text-muted-foreground">{{ lr.reason }}</p>
                    <a v-if="lr.attachment_path" :href="lr.attachment_path" target="_blank" class="text-[11px] font-medium text-blue-600 hover:underline">
                        Lihat Bukti
                    </a>
                </div>
                <span
                    class="rounded px-2 py-0.5 font-mono text-[10px] font-semibold uppercase"
                    :class="lr.status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : lr.status === 'rejected' ? 'bg-red-500/15 text-red-700' : 'bg-amber-500/15 text-amber-700'"
                >
                    {{ lr.status === 'approved' ? 'Disetujui' : lr.status === 'rejected' ? 'Ditolak' : 'Menunggu' }}
                </span>
            </div>
        </div>
    </div>
</template>
