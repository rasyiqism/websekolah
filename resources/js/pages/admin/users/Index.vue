<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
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
            { title: 'Manajemen User', href: '/admin/users' },
        ],
    },
});

interface UserItem {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    roles: Array<{ name: string }>;
    children?: Array<{ id: number; nisn: string; user?: { name: string } }>;
}

const props = defineProps<{
    users: { data: UserItem[]; links?: PaginationLink[] };
    roles: string[];
    students: Array<{ id: number; nisn: string; user?: { name: string } }>;
    filters?: { search?: string };
}>();

const showModal = ref(false);
const editingId = ref<number | null>(null);
const search = ref(props.filters?.search ?? '');

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    role: 'operator',
    is_active: true,
    student_ids: [] as number[],
});

const applySearch = () => {
    router.get('/admin/users', { search: search.value || undefined }, { preserveState: true });
};

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.role = 'operator';
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (u: UserItem) => {
    editingId.value = u.id;
    form.name = u.name;
    form.email = u.email;
    form.phone = u.phone ?? '';
    form.password = '';
    form.role = u.roles?.[0]?.name ?? 'operator';
    form.is_active = u.is_active;
    form.student_ids = u.children?.map((c) => c.id) ?? [];
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/users/${editingId.value}`, {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post('/admin/users', {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const userColumns: TableColumn[] = [
    { key: 'name', label: 'Nama', headerClass: 'sm:pl-4', cellClass: 'sm:pl-4' },
    { key: 'email', label: 'Email' },
    { key: 'role', label: 'Role' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right', headerClass: 'sm:pr-4', cellClass: 'sm:pr-4' },
];

const stats = computed<StatItem[]>(() => [
    { label: 'Total Pengguna', value: props.users.data.length },
    { label: 'Akun Aktif', value: props.users.data.filter((u) => u.is_active).length, tone: 'emerald' },
    { label: 'Nonaktif', value: props.users.data.filter((u) => !u.is_active).length, tone: 'amber' },
    { label: 'Admin / Operator', value: props.users.data.filter((u) => ['super-admin', 'operator'].includes(u.roles?.[0]?.name ?? '')).length },
    { label: 'Guru / Siswa / Wali', value: props.users.data.filter((u) => !['super-admin', 'operator'].includes(u.roles?.[0]?.name ?? '')).length },
]);
</script>

<template>
    <Head title="Manajemen User" />

    <PageHeaderActions>
        <button
            type="button"
            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-foreground px-3 text-xs font-medium text-background"
            @click="openCreate"
        >
            <Plus class="h-3.5 w-3.5" /> Tambah User
        </button>
    </PageHeaderActions>

    <div class="flex w-full flex-1 flex-col divide-y divide-border">
        <StatsRail :items="stats" />

        <form class="flex items-center bg-card px-4 py-3 sm:px-6" @submit.prevent="applySearch">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama atau email..."
                    class="h-9 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-xs shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>
        </form>

        <AppTable :columns="userColumns" :items="users.data" empty-text="Belum ada pengguna.">
            <template #cell-name="{ item }">
                <p class="text-[13px] font-medium">{{ item.name }}</p>
                <p v-if="item.children && item.children.length > 0" class="text-[11px] text-muted-foreground">
                    Wali dari: {{ item.children.map((c) => c.user?.name).join(', ') }}
                </p>
            </template>
            <template #cell-role="{ item }">
                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[10px] font-semibold">
                    {{ item.roles?.[0]?.name || '-' }}
                </span>
            </template>
            <template #cell-status="{ item }">{{ item.is_active ? 'Aktif' : 'Nonaktif' }}</template>
            <template #cell-actions="{ item }">
                <div class="inline-flex items-center gap-0.5">
                    <button type="button" aria-label="Edit pengguna" class="inline-flex h-7 w-7 items-center justify-center rounded-md hover:bg-muted" @click="openEdit(item)">
                        <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                    <button type="button" aria-label="Hapus pengguna" class="inline-flex h-7 w-7 items-center justify-center rounded-md text-destructive hover:bg-destructive/10" @click="router.delete(`/admin/users/${item.id}`)">
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                </div>
            </template>
        </AppTable>
        <Pagination :links="users.links" />
    </div>

    <AppModal :open="showModal" :title="editingId ? 'Edit User' : 'Tambah User'" @close="showModal = false">
        <form class="space-y-3" @submit.prevent="submit">
            <input v-model="form.name" type="text" placeholder="Nama Lengkap" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" spellcheck="false" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <input v-model="form.phone" type="tel" placeholder="No. HP / WA (Opsional)" class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <input v-if="!editingId" v-model="form.password" type="password" placeholder="Password (min. 8 karakter)" autocomplete="new-password" required class="h-9 w-full rounded-lg border bg-background px-3 text-sm" />
            <div class="grid grid-cols-2 gap-3">
                <select v-model="form.role" class="h-9 rounded-lg border bg-background px-3 text-sm">
                    <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                </select>
                <select v-if="editingId" v-model="form.is_active" class="h-9 rounded-lg border bg-background px-3 text-sm">
                    <option :value="true">Aktif</option>
                    <option :value="false">Nonaktif</option>
                </select>
            </div>
            <div v-if="form.role === 'orang-tua'" class="space-y-1">
                <label for="user-children" class="block text-xs font-medium">Tautkan ke Siswa (tahan Ctrl untuk pilih lebih dari satu)</label>
                <select id="user-children" v-model="form.student_ids" multiple class="h-28 w-full rounded-lg border bg-background p-2 text-xs">
                    <option v-for="s in students" :key="s.id" :value="s.id">{{ s.user?.name }} ({{ s.nisn }})</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="h-9 rounded-lg border px-4 text-xs" @click="showModal = false">Batal</button>
                <button type="submit" :disabled="form.processing" class="h-9 rounded-lg bg-foreground px-4 text-xs font-medium text-background">Simpan</button>
            </div>
        </form>
    </AppModal>
</template>
