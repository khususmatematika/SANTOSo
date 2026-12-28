<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    editing: Object,
});

const emit = defineEmits(['close']);

const form = useForm({
    nama: '',
    nis: '',
    nisn: '',
    jenis_kelamin: 'L',
    agama: '',
    no_whatsapp: '',
    status: 'aktif',
});

watch(
    () => props.show,
    (val) => {
        if (val) {
            form.clearErrors();
            if (props.editing) {
                form.nama = props.editing.nama;
                form.nis = props.editing.nis;
                form.nisn = props.editing.nisn;
                form.jenis_kelamin = props.editing.jenis_kelamin;
                form.agama = props.editing.agama;
                form.no_whatsapp = props.editing.no_whatsapp ?? '';
                form.status = props.editing.status;
            } else {
                form.reset();
                form.jenis_kelamin = 'L';
                form.status = 'aktif';
            }
        }
    }
);

function submit() {
    if (props.editing) {
        form.put(route('admin.siswa.update', props.editing.id), { onSuccess: () => emit('close') });
    } else {
        form.post(route('admin.siswa.store'), { onSuccess: () => emit('close') });
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-lg">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="school" />
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-neutral-900">{{ editing ? 'Edit Siswa' : 'Tambah Siswa' }}</h2>
                    </div>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                    <MaterialIcon name="close" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Nama</label>
                    <input v-model="form.nama" type="text" class="input-field mt-1" />
                    <p v-if="form.errors.nama" class="mt-1 text-xs text-danger">{{ form.errors.nama }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">NIS</label>
                    <input v-model="form.nis" type="text" class="input-field mt-1" />
                    <p v-if="form.errors.nis" class="mt-1 text-xs text-danger">{{ form.errors.nis }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">NISN</label>
                    <input v-model="form.nisn" type="text" class="input-field mt-1" />
                    <p v-if="form.errors.nisn" class="mt-1 text-xs text-danger">{{ form.errors.nisn }}</p>
                </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Jenis Kelamin</label>
                    <select v-model="form.jenis_kelamin" class="input-field mt-1">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                    <p v-if="form.errors.jenis_kelamin" class="mt-1 text-xs text-danger">{{ form.errors.jenis_kelamin }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Status</label>
                    <select v-model="form.status" class="input-field mt-1">
                        <option value="aktif">Aktif</option>
                        <option value="lulus">Lulus</option>
                        <option value="pindah">Pindah</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    <p v-if="form.errors.status" class="mt-1 text-xs text-danger">{{ form.errors.status }}</p>
                </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Agama</label>
                        <input v-model="form.agama" type="text" class="input-field mt-1" />
                        <p v-if="form.errors.agama" class="mt-1 text-xs text-danger">{{ form.errors.agama }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nomor WhatsApp</label>
                        <input v-model="form.no_whatsapp" type="tel" placeholder="Diisi siswa saat login pertama" class="input-field mt-1" />
                        <p v-if="form.errors.no_whatsapp" class="mt-1 text-xs text-danger">{{ form.errors.no_whatsapp }}</p>
                    </div>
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
