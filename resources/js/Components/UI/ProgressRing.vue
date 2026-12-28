<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: {
        type: Number,
        default: 0,
    },
    size: {
        type: Number,
        default: 56,
    },
});

const radius = 40;
const circumference = 2 * Math.PI * radius;
const persen = computed(() => Math.min(Math.max(props.value ?? 0, 0), 100));
const offset = computed(() => circumference * (1 - persen.value / 100));
const warna = computed(() => {
    if (persen.value >= 100) return 'text-success';
    if (persen.value > 0) return 'text-primary-700';
    return 'text-neutral-300';
});
</script>

<template>
    <div class="relative inline-flex shrink-0 items-center justify-center" :style="{ width: size + 'px', height: size + 'px' }">
        <svg :width="size" :height="size" viewBox="0 0 100 100" class="-rotate-90">
            <circle cx="50" cy="50" :r="radius" fill="none" stroke-width="10" class="text-neutral-100" stroke="currentColor" />
            <circle
                cx="50"
                cy="50"
                :r="radius"
                fill="none"
                stroke="currentColor"
                stroke-width="10"
                stroke-linecap="round"
                :stroke-dasharray="circumference"
                :stroke-dashoffset="offset"
                class="transition-all duration-700"
                :class="warna"
            />
        </svg>
        <div class="absolute inset-0 flex items-center justify-center">
            <slot />
        </div>
    </div>
</template>
