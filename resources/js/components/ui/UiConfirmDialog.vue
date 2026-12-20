<script setup>
import {
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
} from 'reka-ui';

defineProps({
    open: Boolean,
    title: { type: String, required: true },
    description: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Continue' },
    cancelLabel: { type: String, default: 'Cancel' },
    destructive: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['update:open', 'confirm']);
</script>

<template>
    <AlertDialogRoot :open="open" @update:open="emit('update:open', $event)">
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-50 bg-deep/55 backdrop-blur-[2px]" />
            <AlertDialogContent
                class="fixed left-1/2 top-1/2 z-50 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-3xl border border-forest/12 bg-white p-6 shadow-xl focus:outline-none"
            >
                <AlertDialogTitle class="font-display text-xl font-bold text-deep">
                    {{ title }}
                </AlertDialogTitle>
                <AlertDialogDescription v-if="description" class="mt-2 text-sm leading-relaxed text-sage">
                    {{ description }}
                </AlertDialogDescription>
                <slot />
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <AlertDialogCancel
                        class="inline-flex h-11 items-center justify-center rounded-full border border-forest/15 bg-white px-5 text-sm font-semibold text-deep hover:bg-canvas"
                        :disabled="loading"
                    >
                        {{ cancelLabel }}
                    </AlertDialogCancel>
                    <AlertDialogAction
                        class="inline-flex h-11 items-center justify-center rounded-full px-5 text-sm font-semibold transition disabled:opacity-50"
                        :class="destructive ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-forest text-canvas hover:bg-forest-hover'"
                        :disabled="loading"
                        @click.prevent="emit('confirm')"
                    >
                        {{ loading ? 'Processing...' : confirmLabel }}
                    </AlertDialogAction>
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
