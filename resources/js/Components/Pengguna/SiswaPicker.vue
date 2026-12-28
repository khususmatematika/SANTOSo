<script setup>
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { computed, ref } from 'vue';

const props = defineProps({
    options: { type: Array, default: () => [] }, // [{id, nama, nis}]
    modelValue: { type: Array, default: () => [] },
    single: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const cari = ref('');

const terpilih = computed(() => props.options.filter((o) => props.modelValue.includes(o.id)));

const hasilCari = computed(() => {
    const k = cari.value.trim().toLowerCase();
    if (!k) return [];
    return props.options
        .filter((o) => !props.modelValue.includes(o.id) && (o.nama.toLowerCase().includes(k) || String(o.nis).includes(k)))
        .slice(0, 8);
});

function tambah(o) {
    emit('update:modelValue', props.single ? [o.id] : [...props.modelValue, o.id]);
    cari.value = '';
}

function hapus(id) {
    emit('update:modelValue', props.modelValue.filter((x) => x !== id));
}
</script>

<template>
    <div>
        <div v-if="terpilih.length" class="mb-2 flex flex-wrap gap-1.5">
            <span v-for="o in terpilih" :key="o.id" class="badge gap-1 bg-primary-50 !py-1 text-primary-800">
                {{ o.nama }} ({{ o.nis }})
                <button type="button" class="flex items-center text-primary-500 hover:text-danger" aria-label="Hapus" @click="hapus(o.id)"><MaterialIcon name="close" class="!text-[14px]" /></button>
            </span>
        </div>

        <div v-if="!(single && terpilih.length)" class="relative">
            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
            <input v-model="cari" type="text" placeholder="Cari nama atau NIS siswa..." class="input-field pl-10" />
        </div>

        <ul v-if="hasilCari.length" class="mt-1 max-h-48 overflow-y-auto rounded-lg border border-neutral-200 bg-white text-sm shadow-card">
            <li v-for="o in hasilCari" :key="o.id">
                <button type="button" class="block w-full px-3 py-2 text-left text-neutral-800 hover:bg-primary-50" @click="tambah(o)">
                    {{ o.nama }} <span class="text-neutral-400">&middot; {{ o.nis }}</span>
                </button>
            </li>
        </ul>
    </div>
</template>
