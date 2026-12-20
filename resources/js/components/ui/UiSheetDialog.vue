<script setup>
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { X } from 'lucide-vue-next';

defineProps({
    open: Boolean,
    title: { type: String, required: true },
    description: { type: String, default: '' },
});

const emit = defineEmits(['update:open']);
</script>

<template>
    <DialogRoot :open="open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-deep/55 backdrop-blur-[2px]" />
            <DialogContent
                class="fixed inset-x-0 bottom-0 z-50 max-h-[82vh] overflow-y-auto rounded-t-3xl border-t border-forest/10 bg-canvas p-5 shadow-2xl focus:outline-none sm:inset-auto sm:left-1/2 sm:top-1/2 sm:w-full sm:max-w-lg sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-3xl sm:border"
            >
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <DialogTitle class="font-display text-lg font-bold text-deep">{{ title }}</DialogTitle>
                        <DialogDescription v-if="description" class="mt-0.5 text-xs text-sage">{{ description }}</DialogDescription>
                    </div>
                    <DialogClose
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white text-deep border border-forest/10 hover:bg-sage-soft"
                        aria-label="Close"
                    >
                        <X class="h-4 w-4" />
                    </DialogClose>
                </div>
                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
