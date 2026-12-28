<script setup>
defineProps({
    variant: {
        type: String,
        default: 'neutral',
    },
});

const variantMap = {
    neutral: 'bg-neutral-100 text-neutral-600',
    green: 'bg-green-100 text-green-700',
    success: 'bg-green-100 text-green-700',
    yellow: 'bg-yellow-100 text-yellow-700',
    warning: 'bg-yellow-100 text-yellow-700',
    red: 'bg-red-100 text-red-700',
    danger: 'bg-red-100 text-red-700',
    primary: 'bg-primary-50 text-primary-700',
};
</script>

<template>
    <span class="badge" :class="variantMap[variant] ?? variantMap.neutral">
        <slot />
    </span>
</template>
