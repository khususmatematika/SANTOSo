<script setup>
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    label: String,
    value: [String, Number],
    icon: String,
    accent: {
        type: String,
        default: 'primary',
    },
    hint: String,
});

const accentMap = {
    primary: 'bg-primary-50 text-primary-700',
    green: 'bg-green-50 text-success',
    success: 'bg-green-50 text-success',
    yellow: 'bg-yellow-50 text-warning',
    warning: 'bg-yellow-50 text-warning',
    red: 'bg-red-50 text-danger',
    danger: 'bg-red-50 text-danger',
    purple: 'bg-purple-50 text-purple-600',
    neutral: 'bg-neutral-100 text-neutral-600',
};

// Nama ikon lama dipetakan ke nama Material Symbols.
const iconMap = {
    users: 'group',
    cap: 'school',
    building: 'apartment',
};
</script>

<template>
    <div class="card flex items-center gap-4 p-5">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl" :class="accentMap[accent] ?? accentMap.primary">
            <MaterialIcon v-if="icon" :name="iconMap[icon] ?? icon" class="text-2xl" />
        </div>
        <div class="min-w-0">
            <p class="truncate text-xs font-medium text-neutral-500">{{ label }}</p>
            <p class="mt-0.5 text-2xl font-bold tracking-tight text-neutral-900">{{ value }}</p>
            <p v-if="hint" class="truncate text-xs text-neutral-400">{{ hint }}</p>
        </div>
    </div>
</template>
