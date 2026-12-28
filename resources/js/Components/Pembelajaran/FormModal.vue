<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    mataPelajarans: Array,
    kelasList: Array,
    gurus: Array,
});

const emit = defineEmits(['close']);

const form = useForm({
    mata_pelajaran_id: '',
    kelas_pilihan: '',
    guru_id: '',
});

watch(
    () => props.show,
    (val) => {
        if (val) {
            form.reset();
            form.clearErrors();
        }
    }
);

function submit() {
    const [kelasType, kelasId] = form.kelas_pilihan.split(':');

    form.transform((data) => ({
        mata_pelajaran_id: data.mata_pelajaran_id,
        kelas_type: kelasType,
        kelas_id: kelasId,
        guru_id: data.guru_id,
    })).post(route('admin.pembelajaran.store'), {
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-md">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="auto_stories" />
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-neutral-900">Tambah Data Pembelajaran</h2>
                    </div>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                    <MaterialIcon name="close" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Mata Pelajaran</label>
                    <select v-model="form.mata_pelajaran_id" class="input-field mt-1">
                        <option value="" disabled>Pilih mata pelajaran</option>
                        <option v-for="mp in mataPelajarans" :key="mp.id" :value="mp.id">{{ mp.nama }}</option>
                    </select>
                    <p v-if="form.errors.mata_pelajaran_id" class="mt-1 text-xs text-danger">{{ form.errors.mata_pelajaran_id }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Kelas</label>
                    <select v-model="form.kelas_pilihan" class="input-field mt-1">
                        <option value="" disabled>Pilih kelas</option>
                        <option v-for="k in kelasList" :key="`${k.type}-${k.id}`" :value="`${k.type}:${k.id}`">{{ k.label }}</option>
                    </select>
                    <p v-if="form.errors.kelas_id" class="mt-1 text-xs text-danger">{{ form.errors.kelas_id }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Guru Pengampu</label>
                    <select v-model="form.guru_id" class="input-field mt-1">
                        <option value="" disabled>Pilih guru</option>
                        <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
                    </select>
                    <p v-if="form.errors.guru_id" class="mt-1 text-xs text-danger">{{ form.errors.guru_id }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-100 bg-neutral-50 px-5 py-3">
                <button type="button" @click="$emit('close')" class="btn-secondary">Batal</button>
                <button type="button" @click="submit" :disabled="form.processing" class="btn-primary">
                    <MaterialIcon name="check" class="text-lg" />
                    Simpan
                </button>
            </div>
        </div>
    </div>
</template>
