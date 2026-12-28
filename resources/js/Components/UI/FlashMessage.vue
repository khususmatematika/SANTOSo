<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const page = usePage();
const tampil = ref(true);

const sukses = computed(() => page.props.flash?.success);
const galat = computed(() => {
    const e = page.props.errors ?? {};
    // Pesan galat umum dari controller (bukan galat field form di modal).
    return ['bentrok', 'jadwal', 'jurnal', 'jenis', 'sp', 'pengguna', 'piket'].map((k) => e[k]).filter(Boolean);
});

watch(
    () => [sukses.value, galat.value.length],
    () => {
        tampil.value = true;
    }
);
</script>

<template>
    <div v-if="tampil && (sukses || galat.length)" class="space-y-2 px-4 pt-4 md:px-6">
        <div v-if="sukses" class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 shadow-sm">
            <MaterialIcon name="check_circle" filled class="mt-0.5 text-success" />
            <span class="flex-1">{{ sukses }}</span>
            <button type="button" class="rounded-md p-0.5 text-green-700 hover:bg-green-100" title="Tutup" @click="tampil = false">
                <MaterialIcon name="close" class="text-lg" />
            </button>
        </div>
        <div v-for="(g, i) in galat" :key="i" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-sm">
            <MaterialIcon name="error" filled class="mt-0.5 text-danger" />
            <span class="flex-1">{{ g }}</span>
            <button type="button" class="rounded-md p-0.5 text-red-600 hover:bg-red-100" title="Tutup" @click="tampil = false">
                <MaterialIcon name="close" class="text-lg" />
            </button>
        </div>
    </div>
</template>
