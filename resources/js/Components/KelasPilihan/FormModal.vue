<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    editing: Object,
    gurus: Array,
});

const emit = defineEmits(['close']);

const form = useForm({
    nama_kelas: '',
    tingkat: '10',
    guru_pengajar_id: '',
});

watch(
    () => props.show,
    (val) => {
        if (val) {
            form.clearErrors();
            if (props.editing) {
                form.nama_kelas = props.editing.nama_kelas;
                form.tingkat = props.editing.tingkat;
                form.guru_pengajar_id = props.editing.guru_pengajar_id ?? '';
            } else {
                form.reset();
                form.tingkat = '10';
            }
        }
    }
);

function submit() {
    if (props.editing) {
        form.put(route('admin.kelas-pilihan.update', props.editing.id), { onSuccess: () => emit('close') });
    } else {
        form.post(route('admin.kelas-pilihan.store'), { onSuccess: () => emit('close') });
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-md">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="groups" />
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-neutral-900">{{ editing ? 'Edit Kelas Pilihan' : 'Tambah Kelas Pilihan' }}</h2>
                    </div>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                    <MaterialIcon name="close" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Nama Kelas</label>
                    <input v-model="form.nama_kelas" type="text" placeholder="contoh: Lintas Minat Ekonomi" class="input-field mt-1" />
                    <p v-if="form.errors.nama_kelas" class="mt-1 text-xs text-danger">{{ form.errors.nama_kelas }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Tingkat</label>
                    <select v-model="form.tingkat" class="input-field mt-1">
                        <option value="10">10</option>
                        <option value="11">11</option>
                        <option value="12">12</option>
                    </select>
                    <p v-if="form.errors.tingkat" class="mt-1 text-xs text-danger">{{ form.errors.tingkat }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Guru Pengajar</label>
                    <select v-model="form.guru_pengajar_id" class="input-field mt-1">
                        <option value="">- Belum ditentukan -</option>
                        <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
                    </select>
                    <p v-if="form.errors.guru_pengajar_id" class="mt-1 text-xs text-danger">{{ form.errors.guru_pengajar_id }}</p>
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
