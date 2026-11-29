<script setup lang="ts">
import { X } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        maxWidthClass?: string;
    }>(),
    {
        maxWidthClass: 'sm:max-w-lg',
    },
);

const emit = defineEmits<{
    close: [];
}>();

const dialogRef = ref<HTMLDialogElement | null>(null);
const titleId = useId();
let pressedOutside = false;

const syncDialog = (isOpen: boolean) => {
    const el = dialogRef.value;
    if (!el) return;
    if (isOpen && !el.open) {
        el.showModal();
    } else if (!isOpen && el.open) {
        el.close();
    }
};

watch(
    () => props.open,
    (val) => syncDialog(val),
);

const isOutside = (e: PointerEvent, dialog: HTMLDialogElement) => {
    const r = dialog.getBoundingClientRect();
    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
};

const onPointerDown = (e: PointerEvent) => {
    if (!dialogRef.value) return;
    pressedOutside = isOutside(e, dialogRef.value);
};

const onPointerUp = (e: PointerEvent) => {
    if (!dialogRef.value) return;
    if (pressedOutside && isOutside(e, dialogRef.value)) {
        emit('close');
    }
    pressedOutside = false;
};

const onCancel = (e: Event) => {
    e.preventDefault();
    emit('close');
};

onMounted(() => {
    syncDialog(props.open);
});

onBeforeUnmount(() => {
    if (dialogRef.value?.open) {
        dialogRef.value.close();
    }
});
</script>

<template>
    <dialog
        ref="dialogRef"
        :aria-labelledby="titleId"
        closedby="any"
        class="m-0 max-h-[90dvh] w-full max-w-none overflow-y-auto bg-card p-0 text-foreground shadow-xl backdrop:bg-black/50 backdrop:backdrop-blur-[1px] max-sm:fixed max-sm:inset-x-0 max-sm:top-auto max-sm:bottom-0 max-sm:rounded-t-2xl sm:m-auto sm:rounded-xl sm:border"
        :class="maxWidthClass"
        @cancel="onCancel"
        @pointerdown="onPointerDown"
        @pointerup="onPointerUp"
    >
        <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden" aria-hidden="true" />
        <div class="sticky top-0 z-10 flex items-center justify-between border-b bg-card px-5 py-3.5">
            <h2 :id="titleId" class="text-sm font-bold tracking-tight">{{ title }}</h2>
            <button
                type="button"
                aria-label="Tutup dialog"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                @click="emit('close')"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
        <div class="p-5 max-sm:pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
            <slot />
        </div>
    </dialog>
</template>
