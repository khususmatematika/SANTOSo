<script setup>
import { computed } from 'vue';

const props = defineProps({ values: { type: Array, required: true }, warna: { type: String, default: '#059669' } });
const W = 110;
const H = 28;
const ada = computed(() => props.values.filter((v) => v !== null && v !== undefined));
const titik = computed(() => {
    if (ada.value.length < 2) return [];
    const lo = Math.min(...ada.value);
    const hi = Math.max(...ada.value);
    const n = props.values.length;
    return props.values
        .map((v, i) => (v === null || v === undefined ? null : [3 + (i * (W - 6)) / Math.max(1, n - 1), H - 3 - ((v - lo) / Math.max(1, hi - lo)) * (H - 6)]))
        .filter(Boolean);
});
</script>

<template>
    <svg v-if="titik.length" :viewBox="`0 0 ${W} ${H}`" class="h-7 w-[110px]">
        <polyline :points="titik.map((t) => t.join(',')).join(' ')" fill="none" :stroke="warna" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        <circle :cx="titik[titik.length - 1][0]" :cy="titik[titik.length - 1][1]" r="2.8" :fill="warna" />
    </svg>
</template>
