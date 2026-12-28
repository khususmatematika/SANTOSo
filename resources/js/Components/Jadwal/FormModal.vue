<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    editing: Object,
    pembelajaranOptions: Array,
    hariList: Object,
});

const emit = defineEmits(['close']);

const form = useForm({
    pembelajaran_id: '',
    hari: 1,
    jam_mulai: '07:00',
    jam_selesai: '07:45',
    ruang: '',
});

watch(
    () => props.show,
    (val) => {
        if (!val) return;
        form.clearErrors();
        if (props.editing) {
            form.pembelajaran_id = props.editing.pembelajaran_id;
            form.hari = props.editing.hari;
            form.jam_mulai = props.editing.jam_mulai;
            form.jam_selesai = props.editing.jam_selesai;
            form.ruang = props.editing.ruang ?? '';
        } else {
            form.reset();
        }
    }
);

function submit() {
    const opts = { preserveScroll: true, onSuccess: () => emit('close') };
    if (props.editing) {
        form.put(route('admin.jadwal.update', props.editing.id), opts);
    } else {
        form.post(route('admin.jadwal.store'), opts);
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="card flex max-h-[92vh] w-full flex-col rounded-b-none shadow-xl sm:max-w-md sm:rounded-b-xl">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="calendar_month" /></span>
                    <h2 class="text-lg font-semibold text-neutral-900">{{ editing ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h2>
                </div>
                <button type="button" class="btn-ghost !px-2" aria-label="Tutup" @click="$emit('close')"><MaterialIcon name="close" /></button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4">
                <div v-if="form.errors.bentrok" class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    <MaterialIcon name="error" class="mt-0.5" />
                    <span>{{ form.errors.bentrok }}</span>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Pembelajaran (Kelas - Mapel - Guru)</label>
                        <select v-model="form.pembelajaran_id" class="input-field mt-1">
                            <option value="" disabled>Pilih pembelajaran</option>
                            <option v-for="o in pembelajaranOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                        <p v-if="form.errors.pembelajaran_id" class="mt-1 text-xs text-red-600">{{ form.errors.pembelajaran_id }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Hari</label>
                        <select v-model="form.hari" class="input-field mt-1">
                            <option v-for="(nama, no) in hariList" :key="no" :value="Number(no)">{{ nama }}</option>
                        </select>
                        <p v-if="form.errors.hari" class="mt-1 text-xs text-red-600">{{ form.errors.hari }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Jam Mulai</label>
                            <input v-model="form.jam_mulai" type="time" class="input-field mt-1" />
                            <p v-if="form.errors.jam_mulai" class="mt-1 text-xs text-red-600">{{ form.errors.jam_mulai }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Jam Selesai</label>
                            <input v-model="form.jam_selesai" type="time" class="input-field mt-1" />
                            <p v-if="form.errors.jam_selesai" class="mt-1 text-xs text-red-600">{{ form.errors.jam_selesai }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Ruang <span class="font-normal text-neutral-400">(opsional)</span></label>
                        <input v-model="form.ruang" type="text" class="input-field mt-1" />
                        <p v-if="form.errors.ruang" class="mt-1 text-xs text-red-600">{{ form.errors.ruang }}</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-200 bg-neutral-50/60 px-5 py-3">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="button" class="btn-primary" :disabled="form.processing" @click="submit">Simpan</button>
            </div>
        </div>
    </div>
</template>
