<script setup lang="ts">
import { Printer } from '@lucide/vue';

defineProps<{
    report?: {
        total_income: number;
        total_expense: number;
        net_balance: number;
        planned_income: number;
        planned_expense: number;
        monthly: Array<{ month: string; income: number; expense: number }>;
    };
}>();

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

const printReport = () => window.print();
</script>

<template>
    <div class="space-y-6 p-4 sm:p-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs text-muted-foreground">Total Kas Masuk (Realisasi)</p>
                <p class="mt-1 font-mono text-xl font-bold text-emerald-600">{{ formatRp(report?.total_income ?? 0) }}</p>
                <p class="mt-1 text-[11px] text-muted-foreground">Target RAB: {{ formatRp(report?.planned_income ?? 0) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs text-muted-foreground">Total Kas Keluar (Belanja)</p>
                <p class="mt-1 font-mono text-xl font-bold text-destructive">{{ formatRp(report?.total_expense ?? 0) }}</p>
                <p class="mt-1 text-[11px] text-muted-foreground">Pagu RAB: {{ formatRp(report?.planned_expense ?? 0) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs text-muted-foreground">Saldo Bersih (Surplus / Defisit)</p>
                <p class="mt-1 font-mono text-xl font-bold" :class="(report?.net_balance ?? 0) >= 0 ? 'text-emerald-600' : 'text-destructive'">
                    {{ formatRp(report?.net_balance ?? 0) }}
                </p>
            </div>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Rekapitulasi Kas Bulanan</h2>
                <button type="button" class="inline-flex h-8 items-center gap-1 rounded-lg border px-2.5 text-xs font-medium hover:bg-muted print:hidden" @click="printReport">
                    <Printer class="h-3.5 w-3.5" /> Cetak Laporan
                </button>
            </div>
            <div v-if="report?.monthly && report.monthly.length > 0" class="divide-y divide-border overflow-hidden rounded-xl border bg-card text-xs">
                <div v-for="m in report.monthly" :key="m.month" class="grid grid-cols-4 items-center px-4 py-2.5 font-mono">
                    <span class="font-bold">{{ m.month }}</span>
                    <span class="text-emerald-600">+{{ formatRp(m.income) }}</span>
                    <span class="text-destructive">-{{ formatRp(m.expense) }}</span>
                    <span class="text-right font-bold">{{ formatRp(m.income - m.expense) }}</span>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Belum ada transaksi keuangan pada tahun ajaran ini.</p>
        </div>
    </div>
</template>
