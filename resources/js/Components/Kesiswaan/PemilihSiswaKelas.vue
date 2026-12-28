<script setup>
import { ref, watch } from 'vue';

/**
 * Pemilih "klik kelas -> klik siswa". Daftar siswa diambil lewat JSON dari
 * route kelas-reguler.siswa. v-model = array id siswa terpilih.
 */
const props = defineProps({
    kelasList: { type: Array, default: () => [] }, // [{id, nama, jumlah?}]
    modelValue: { type: Array, default: () => [] },
    kelasId: { type: [Number, String, null], default: null },
});

const emit = defineEmits(['update:modelValue', 'update:kelasId']);

const siswa = ref([]);
const memuat = ref(false);
const galat = ref('');

async function pilihKelas(id) {
    emit('update:kelasId', id);
    emit('update:modelValue', []);
    siswa.value = [];
    galat.value = '';
    memuat.value = true;

    try {
        const res = await window.axios.get(route('kelas-reguler.siswa', id));
        siswa.value = res.data.siswa;
    } catch (e) {
        galat.value = 'Gagal memuat daftar siswa.';
    } finally {
        memuat.value = false;
    }
}

function toggle(id) {
    const ada = props.modelValue.includes(id);
    emit('update:modelValue', ada ? props.modelValue.filter((x) => x !== id) : [...props.modelValue, id]);
}

function pilihSemua() {
    const semua = siswa.value.map((s) => s.id);
    emit('update:modelValue', props.modelValue.length === semua.length ? [] : semua);
}

watch(
    () => props.kelasId,
    (v) => {
        if (v === null) siswa.value = [];
    }
);
</script>

<template>
    <div>
        <p class="text-sm font-medium text-neutral-700">1. Klik kelas</p>
        <div class="mt-2 flex flex-wrap gap-2">
            <button
                v-for="k in kelasList"
                :key="k.id"
                type="button"
                @click="pilihKelas(k.id)"
                class="rounded-md border px-3 py-1.5 text-sm font-medium"
                :class="Number(kelasId) === k.id ? 'border-primary-700 bg-primary-700 text-white' : 'border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50'"
            >
                {{ k.nama }}<span v-if="k.jumlah !== undefined" class="ml-1 text-xs opacity-70">({{ k.jumlah }})</span>
            </button>
            <p v-if="!kelasList.length" class="text-sm text-neutral-400">Belum ada kelas reguler pada tahun ajaran aktif.</p>
        </div>

        <div v-if="kelasId" class="mt-4">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-neutral-700">2. Klik siswa <span class="text-neutral-400">({{ modelValue.length }} dipilih)</span></p>
                <button v-if="siswa.length" type="button" @click="pilihSemua" class="text-sm text-primary-700 hover:underline">{{ modelValue.length === siswa.length ? 'Batal pilih semua' : 'Pilih semua' }}</button>
            </div>

            <p v-if="memuat" class="mt-2 text-sm text-neutral-500">Memuat siswa...</p>
            <p v-if="galat" class="mt-2 text-sm text-red-600">{{ galat }}</p>
            <p v-if="!memuat && !siswa.length && !galat" class="mt-2 text-sm text-neutral-400">Tidak ada siswa aktif pada kelas ini.</p>

            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <button
                    v-for="s in siswa"
                    :key="s.id"
                    type="button"
                    @click="toggle(s.id)"
                    class="flex items-center justify-between rounded-md border px-3 py-2 text-left text-sm"
                    :class="modelValue.includes(s.id) ? 'border-primary-600 bg-primary-50' : 'border-neutral-200 bg-white hover:bg-neutral-50'"
                >
                    <span class="min-w-0">
                        <span class="block truncate font-medium text-neutral-800">{{ s.nama }}</span>
                        <span class="text-xs text-neutral-400">{{ s.nis }}</span>
                    </span>
                    <span v-if="s.sedang_dipanggil" class="ml-2 shrink-0 rounded-full bg-orange-100 px-2 py-0.5 text-xs text-orange-700">dipanggil</span>
                    <span v-else-if="modelValue.includes(s.id)" class="ml-2 shrink-0 text-primary-700">&#10003;</span>
                </button>
            </div>
        </div>
    </div>
</template>
