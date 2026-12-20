<script setup>
import { computed } from 'vue';
import { cn } from './utils';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary', // primary | lime | surface | ghost | danger
    },
    size: {
        type: String,
        default: 'md', // sm | md | lg | icon
    },
    as: {
        type: String,
        default: 'button',
    },
    class: {
        type: [String, Array, Object],
        default: '',
    },
});

const variantClasses = {
    primary: 'bg-forest text-canvas hover:bg-forest-hover active:scale-[0.99]',
    lime: 'bg-lime text-deep hover:bg-lime-hover active:scale-[0.99]',
    surface: 'bg-white text-deep border border-forest/12 hover:bg-canvas active:scale-[0.99]',
    ghost: 'bg-transparent text-deep hover:bg-forest/8',
    danger: 'bg-red-50 text-red-700 border border-red-200 hover:bg-red-100',
};

const sizeClasses = {
    sm: 'h-9 rounded-full px-4 text-xs font-semibold',
    md: 'h-11 rounded-full px-5 text-sm font-semibold',
    lg: 'h-13 rounded-full px-6 text-[15px] font-semibold',
    icon: 'h-10 w-10 rounded-full p-0',
};

const classes = computed(() =>
    cn(
        'inline-flex items-center justify-center gap-2 transition duration-150 cursor-pointer select-none disabled:opacity-45 disabled:pointer-events-none',
        variantClasses[props.variant] ?? variantClasses.primary,
        sizeClasses[props.size] ?? sizeClasses.md,
        props.class,
    ),
);
</script>

<template>
    <component :is="as" :class="classes">
        <slot />
    </component>
</template>
