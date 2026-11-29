<script setup lang="ts" generic="T extends Record<string, any>">
import { computed } from 'vue';

export interface TableColumn {
    key: string;
    label: string;
    align?: 'left' | 'center' | 'right';
    headerClass?: string;
    cellClass?: string;
}

const props = withDefaults(
    defineProps<{
        columns: TableColumn[];
        items: T[];
        rowKey?: string;
        emptyText?: string;
        selectable?: boolean;
        selectedIds?: Array<string | number>;
        bordered?: boolean;
    }>(),
    {
        rowKey: 'id',
        emptyText: 'Belum ada data.',
        selectable: false,
        selectedIds: () => [],
        bordered: false,
    },
);

const emit = defineEmits<{
    'update:selectedIds': [value: Array<string | number>];
}>();

const getRowId = (item: T, index: number): string | number => {
    return (item?.[props.rowKey] as string | number | undefined) ?? index;
};

const allSelected = computed(
    () =>
        props.selectable &&
        props.items.length > 0 &&
        props.items.every((item, idx) => props.selectedIds.includes(getRowId(item, idx))),
);

const toggleAll = () => {
    if (!props.selectable) return;
    if (allSelected.value) {
        emit('update:selectedIds', []);
    } else {
        emit(
            'update:selectedIds',
            props.items.map((item, idx) => getRowId(item, idx)),
        );
    }
};

const toggleRow = (id: string | number) => {
    if (!props.selectable) return;
    if (props.selectedIds.includes(id)) {
        emit(
            'update:selectedIds',
            props.selectedIds.filter((item) => item !== id),
        );
    } else {
        emit('update:selectedIds', [...props.selectedIds, id]);
    }
};

const alignClass = (align?: 'left' | 'center' | 'right') => {
    if (align === 'center') return 'text-center';
    if (align === 'right') return 'text-right';
    return 'text-left';
};
</script>

<template>
    <div :class="bordered ? 'overflow-x-auto rounded-xl border bg-card' : 'flex-1 overflow-x-auto bg-card'">
        <slot name="top" />
        <table class="w-full text-left text-xs">
            <thead class="border-b bg-muted/40 text-[11px] uppercase text-muted-foreground">
                <tr>
                    <th v-if="selectable" class="w-9 px-3 py-2 sm:pl-4">
                        <input
                            type="checkbox"
                            :checked="allSelected"
                            aria-label="Pilih semua baris"
                            class="rounded border-border"
                            @change="toggleAll"
                        />
                    </th>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        class="px-3 py-2"
                        :class="[alignClass(col.align), col.headerClass]"
                    >
                        <slot :name="`head-${col.key}`" :column="col">
                            {{ col.label }}
                        </slot>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr v-for="(item, index) in items" :key="getRowId(item, index)" class="hover:bg-muted/30">
                    <td v-if="selectable" class="px-3 py-1.5 sm:pl-4">
                        <input
                            type="checkbox"
                            :checked="selectedIds.includes(getRowId(item, index))"
                            aria-label="Pilih baris"
                            class="rounded border-border"
                            @change="toggleRow(getRowId(item, index))"
                        />
                    </td>
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        class="px-3 py-1.5"
                        :class="[alignClass(col.align), col.cellClass]"
                    >
                        <slot :name="`cell-${col.key}`" :item="item" :index="index">
                            {{ item[col.key] ?? '-' }}
                        </slot>
                    </td>
                </tr>
                <tr v-if="items.length === 0">
                    <td
                        :colspan="columns.length + (selectable ? 1 : 0)"
                        class="px-4 py-8 text-center text-xs text-muted-foreground"
                    >
                        {{ emptyText }}
                    </td>
                </tr>
            </tbody>
        </table>
        <slot name="bottom" />
    </div>
</template>
