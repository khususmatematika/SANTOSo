<script setup>
defineProps({
    modelValue: Boolean,
    label: {
        type: String,
        default: '',
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <button type="button" role="switch" :aria-checked="modelValue" @click="$emit('update:modelValue', !modelValue)" class="inline-flex items-center gap-2 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-700/40">
        <span
            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
            :class="modelValue ? 'bg-success' : 'bg-neutral-300'"
        >
            <span
                class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                :class="modelValue ? 'translate-x-4' : 'translate-x-0.5'"
            />
        </span>
        <span v-if="label" class="text-xs font-medium text-neutral-600">{{ label }}</span>
    </button>
</template>
