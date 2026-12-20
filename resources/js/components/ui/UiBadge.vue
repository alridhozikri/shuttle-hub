<script setup>
import { computed } from 'vue';
import { cn } from './utils';

const props = defineProps({
    variant: {
        type: String,
        default: 'soft', // lime | forest | soft | warning | info | danger | muted
    },
    class: {
        type: [String, Array, Object],
        default: '',
    },
});

const styles = {
    lime: 'bg-lime text-deep font-semibold',
    forest: 'bg-forest text-canvas font-semibold',
    soft: 'bg-canvas text-deep border border-forest/10 font-medium',
    warning: 'bg-amber-100 text-amber-900 font-semibold',
    info: 'bg-sky-100 text-sky-900 font-semibold',
    danger: 'bg-red-100 text-red-800 font-semibold',
    muted: 'bg-sage-soft text-sage font-medium',
};

const cls = computed(() =>
    cn('inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs leading-none', styles[props.variant] ?? styles.soft, props.class),
);
</script>

<template>
    <span :class="cls"><slot /></span>
</template>
