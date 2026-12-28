<script setup>
import { router } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    anak: Array,
    siswaId: [Number, null],
    routeName: String,
    extra: { type: Object, default: () => ({}) },
});

function ganti(id) {
    router.get(route(props.routeName), { ...props.extra, siswa_id: id }, { preserveScroll: true });
}
</script>

<template>
    <div v-if="anak.length > 1" class="mb-5 flex flex-wrap items-center gap-2">
        <span class="flex items-center gap-1 text-xs font-medium text-neutral-500">
            <MaterialIcon name="family_restroom" class="text-base" /> Anak:
        </span>
        <button
            v-for="a in anak"
            :key="a.id"
            @click="ganti(a.id)"
            class="rounded-full border px-3 py-1.5 text-sm font-medium transition-colors"
            :class="a.id === siswaId ? 'border-primary-700 bg-primary-700 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:border-primary-200 hover:text-primary-700'"
        >
            {{ a.nama }}
        </button>
    </div>
</template>
