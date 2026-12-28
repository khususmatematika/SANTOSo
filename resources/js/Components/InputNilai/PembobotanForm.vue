<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    pembelajaran: Object,
    tujuanPembelajarans: Array,
    existingPembobotan: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['saved', 'cancel']);

const existingBobotMap = {};
if (props.existingPembobotan) {
    (props.existingPembobotan.pembobotan_tp ?? []).forEach((bt) => {
        existingBobotMap[bt.tujuan_pembelajaran_id] = Number(bt.bobot);
    });
}

const form = useForm({
    bobot_ujian_akhir: props.existingPembobotan ? Number(props.existingPembobotan.bobot_ujian_akhir) : 0,
    items: props.tujuanPembelajarans.map((tp) => ({
        tujuan_pembelajaran_id: tp.id,
        bobot: existingBobotMap[tp.id] ?? 0,
    })),
});

const totalBobot = computed(() => {
    const totalTp = form.items.reduce((sum, item) => sum + (Number(item.bobot) || 0), 0);
    return totalTp + (Number(form.bobot_ujian_akhir) || 0);
});

function submit() {
    form.post(route('guru.input-nilai.pembobotan.store', props.pembelajaran.id), {
        preserveScroll: true,
        onSuccess: () => emit('saved'),
    });
}
</script>

<template>
    <div class="card p-4">
        <div class="flex items-center justify-between">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-neutral-800">
                <MaterialIcon name="balance" class="text-base" />
                {{ existingPembobotan ? 'Edit Pembobotan Nilai (%)' : 'Pembobotan Nilai (%)' }}
            </h3>
            <span class="rounded-md px-2 py-1 text-xs font-medium" :class="totalBobot === 100 ? 'bg-green-50 text-success' : 'bg-red-50 text-danger'">
                Total: {{ totalBobot }}%
            </span>
        </div>

        <div v-if="tujuanPembelajarans.length === 0" class="mt-4 rounded-md bg-yellow-50 p-3 text-sm text-warning">
            Belum ada Tujuan Pembelajaran untuk mapel/tingkat/semester ini. Hubungi koordinator mapel untuk menambahkan TP terlebih dahulu.
        </div>

        <div v-else class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-5">
            <div v-for="(item, index) in form.items" :key="item.tujuan_pembelajaran_id">
                <label class="mb-1 block truncate text-xs text-neutral-500" :title="tujuanPembelajarans[index].deskripsi">TP {{ index + 1 }}</label>
                <input v-model.number="item.bobot" type="number" min="0" max="100" step="0.5" class="input-field text-right" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-primary-700">ASAS</label>
                <input v-model.number="form.bobot_ujian_akhir" type="number" min="0" max="100" step="0.5" class="input-field border-primary-300 bg-primary-50 text-right" />
            </div>
        </div>

        <p v-if="form.errors.bobot" class="mt-2 text-xs text-red-600">{{ form.errors.bobot }}</p>
        <p v-if="existingPembobotan" class="mt-3 text-xs italic text-neutral-400">
            Mengubah bobot akan menghitung ulang otomatis nilai akhir siswa yang sudah pernah diisi.
        </p>
        <p v-else class="mt-3 text-xs italic text-neutral-400">*Pastikan total pembobotan mencapai 100% sebelum menyimpan nilai.</p>

        <div class="mt-4 flex gap-2">
            <button v-if="existingPembobotan" @click="$emit('cancel')" class="btn-secondary flex-1">Batal</button>
            <button @click="submit" :disabled="totalBobot !== 100 || form.processing" class="btn-primary flex-1 disabled:opacity-50">
                Simpan Pembobotan
            </button>
        </div>
    </div>
</template>
