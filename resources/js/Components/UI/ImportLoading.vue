<script setup>
import { computed } from 'vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    progress: { type: Number, default: null },
    title: { type: String, default: 'Mengimpor data...' },
    hint: { type: String, default: 'Mohon tunggu dan jangan tutup halaman ini. Proses bisa memakan waktu beberapa saat untuk data yang banyak.' },
});

const sedangUnggah = computed(() => props.progress !== null && props.progress < 100);
</script>

<template>
    <transition
        enter-active-class="transition duration-150"
        enter-from-class="opacity-0"
        leave-active-class="transition duration-150"
        leave-to-class="opacity-0"
    >
        <div v-if="show" class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-4 rounded-[inherit] bg-white/90 px-8 text-center backdrop-blur-sm" role="status" aria-live="polite">
            <span class="relative flex h-16 w-16 items-center justify-center">
                <span class="absolute inset-0 rounded-full border-4 border-primary-100"></span>
                <span class="absolute inset-0 animate-spin rounded-full border-4 border-primary-900 border-t-transparent"></span>
                <MaterialIcon name="upload_file" class="text-2xl text-primary-900" />
            </span>
            <div>
                <p class="text-base font-semibold text-neutral-900">{{ sedangUnggah ? 'Mengunggah berkas...' : title }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ hint }}</p>
            </div>
            <div class="h-2 w-full max-w-xs overflow-hidden rounded-full bg-neutral-100">
                <div v-if="sedangUnggah" class="h-full rounded-full bg-primary-900 transition-all" :style="{ width: progress + '%' }"></div>
                <div v-else class="loading-bar h-full w-1/3 rounded-full bg-primary-900"></div>
            </div>
            <p v-if="sedangUnggah" class="text-xs font-semibold text-primary-900">{{ progress }}%</p>
        </div>
    </transition>
</template>

<style scoped>
.loading-bar {
    animation: loading-slide 1.2s ease-in-out infinite;
}
@keyframes loading-slide {
    0% { transform: translateX(-120%); }
    100% { transform: translateX(320%); }
}
</style>
