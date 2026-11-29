<script setup lang="ts">
import { BookOpen } from '@lucide/vue';

defineProps<{
    libraryLoans?: Array<{
        id: number;
        loan_code: string;
        loan_date: string;
        due_date: string;
        returned_at: string | null;
        status: string;
        fine_amount: number;
        book?: { code: string; title: string; author: string };
    }>;
    libraryBooks?: Array<{
        id: number;
        code: string;
        title: string;
        author: string;
        category: string;
        available_stock: number;
    }>;
}>();
</script>

<template>
    <div class="grid flex-1 divide-y divide-border bg-card lg:grid-cols-2 lg:divide-x lg:divide-y-0">
        <div class="space-y-4 p-4 sm:p-6">
            <div class="flex items-center gap-2 text-sm font-bold">
                <BookOpen class="h-4 w-4 text-emerald-600" />
                <h2>Pinjaman Buku Saya</h2>
            </div>
            <div v-if="libraryLoans && libraryLoans.length > 0" class="divide-y divide-border rounded-xl border text-xs">
                <div v-for="loan in libraryLoans" :key="loan.id" class="flex items-center justify-between gap-3 p-3">
                    <div>
                        <p class="font-semibold">{{ loan.book?.title }}</p>
                        <p class="font-mono text-[11px] text-muted-foreground">{{ loan.loan_code }} &middot; Tempo: {{ loan.due_date }}</p>
                    </div>
                    <span
                        class="rounded px-2 py-0.5 font-mono text-[10px] font-semibold uppercase"
                        :class="loan.status === 'returned' ? 'bg-emerald-500/15 text-emerald-700' : 'bg-amber-500/15 text-amber-700'"
                    >
                        {{ loan.status === 'returned' ? 'Kembali' : 'Dipinjam' }}
                    </span>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Tidak ada riwayat peminjaman buku.</p>
        </div>

        <div class="space-y-4 p-4 sm:p-6">
            <h2 class="text-sm font-bold">Koleksi Buku Tersedia</h2>
            <div v-if="libraryBooks && libraryBooks.length > 0" class="max-h-96 divide-y divide-border overflow-y-auto rounded-xl border text-xs">
                <div v-for="b in libraryBooks" :key="b.id" class="flex items-center justify-between gap-3 px-3 py-2">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ b.title }}</p>
                        <p class="text-[11px] text-muted-foreground">{{ b.author }} &middot; {{ b.category }}</p>
                    </div>
                    <span class="shrink-0 font-mono text-[11px] text-emerald-700">Stok: {{ b.available_stock }}</span>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">Belum ada koleksi buku tersedia.</p>
        </div>
    </div>
</template>
