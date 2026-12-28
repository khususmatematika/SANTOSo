<script setup>
defineProps({
    name: String,
    filled: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <span class="material-symbols-outlined" :style="filled ? { fontVariationSettings: `'FILL' 1` } : {}">{{ name }}</span>
</template>
