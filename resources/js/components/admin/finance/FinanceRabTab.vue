<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{
    academicYears?: Array<{ id: number; name: string; semester: string; is_active: boolean }>;
    selectedYearId?: number | null;
    budgetPlans?: Array<{
        id: number;
        code: string;
        title: string;
        type: 'income' | 'expense';
        category: string;
        planned_amount: number;
        realized_amount?: number | null;
        status: string;
        notes: string | null;
    }>;
    transactions?: Array<{
        id: number;
        type: 'income' | 'expense';
        category: string;
        title: string;
        amount: number;
        transaction_date: string;
        reference_number: string | null;
        proof_path: string | null;
        payment_id: number | null;
        budget_plan?: { code: string; title: string } | null;
    }>;
    statusFilter: string;
    searchQuery: string;
}>();

const selectedYear = ref(String(props.selectedYearId ?? ''));

const changeAcademicYear = () => {
    router.get(
        '/admin/finance',
        {
            academic_year_id: selectedYear.value || undefined,
            status: props.statusFilter === 'all' ? undefined : props.statusFilter,
            search: props.searchQuery || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
</script>

<template>
    <div class="grid divide-y divide-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
        <div class="col-span-full flex items-center justify-between gap-3 bg-card px-4 py-2.5 sm:px-6">
            <span class="text-xs font-medium text-muted-foreground">Tahun Ajaran RAB &amp; Buku Kas</span>
            <select v-model="selectedYear" class="h-8 rounded-lg border bg-background px-2.5 text-xs" @change="changeAcademicYear">
                <option v-for="y in academicYears" :key="y.id" :value="String(y.id)">{{ y.name }} ({{ y.semester }})</option>
            </select>
        </div>
        <div class="space-y-3 p-4 sm:p-6 lg:col-span-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Penyusunan Anggaran (RAB)</h2>
            <div v-if="budgetPlans && budgetPlans.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border bg-card text-xs">
                <div v-for="bp in budgetPlans" :key="bp.id" class="space-y-1.5 p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold">{{ bp.code }}</span>
                            <span class="ml-1.5 rounded px-1.5 py-0.5 font-mono text-[10px] uppercase" :class="bp.type === 'income' ? 'bg-emerald-500/15 text-emerald-700' : 'bg-amber-500/15 text-amber-700'">
                                {{ bp.type === 'income' ? 'Pendapatan' : 'Belanja' }}
                            </span>
                            <p class="mt-0.5 text-sm font-semibold">{{ bp.title }}</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                class="rounded border px-2 py-0.5 text-[11px] font-medium hover:bg-muted"
                                @click="router.patch(`/admin/finance/budgets/${bp.id}/approve`)"
                            >
                                {{ bp.status === 'approved' ? 'Disetujui' : 'Setujui' }}
                            </button>
                            <button type="button" class="text-destructive hover:opacity-75" @click="router.delete(`/admin/finance/budgets/${bp.id}`)">
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                    <div class="flex justify-between font-mono text-[11px] text-muted-foreground">
                        <span>Anggaran: {{ formatRp(bp.planned_amount) }}</span>
                        <span>Realisasi: {{ formatRp(bp.realized_amount ?? 0) }} ({{ bp.planned_amount > 0 ? Math.round(((bp.realized_amount ?? 0) / bp.planned_amount) * 100) : 0 }}%)</span>
                    </div>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Belum ada pos RAB. Klik tombol "Pos RAB" di atas untuk menyusun anggaran.</p>
        </div>

        <div class="space-y-3 p-4 sm:p-6 lg:col-span-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Buku Kas &amp; Realisasi Terbaru</h2>
            <div v-if="transactions && transactions.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border bg-card text-xs">
                <div v-for="trx in transactions" :key="trx.id" class="flex items-center justify-between gap-3 p-3.5">
                    <div class="min-w-0">
                        <p class="font-mono text-[11px] text-muted-foreground">{{ trx.transaction_date }} &middot; {{ trx.reference_number || '-' }}</p>
                        <p class="truncate font-semibold">{{ trx.title }}</p>
                        <p v-if="trx.budget_plan" class="text-[11px] text-muted-foreground">Pos: {{ trx.budget_plan.code }} - {{ trx.budget_plan.title }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="font-mono font-bold" :class="trx.type === 'income' ? 'text-emerald-600' : 'text-destructive'">
                            {{ trx.type === 'income' ? '+' : '-' }}{{ formatRp(trx.amount) }}
                        </span>
                        <a v-if="trx.proof_path" :href="trx.proof_path" target="_blank" class="rounded border px-1.5 py-0.5 text-[10px]">Nota</a>
                        <button v-if="!trx.payment_id" type="button" class="text-destructive hover:opacity-75" @click="router.delete(`/admin/finance/transactions/${trx.id}`)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Belum ada transaksi realisasi.</p>
        </div>
    </div>
</template>
