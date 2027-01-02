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
    tanggal_mulai: '',
    tanggal_selesai: '',
    ganjil_mulai: '',
    ganjil_selesai: '',
    genap_mulai: '',
    genap_selesai: '',
});
const KOLOM_SEMESTER = ['ganjil_mulai', 'ganjil_selesai', 'genap_mulai', 'genap_selesai'];

watch(
    () => props.show,
    (val) => {
        if (val) {
            form.clearErrors();
            if (props.editing) {
                form.nama = props.editing.nama;
                form.tanggal_mulai = props.editing.tanggal_mulai;
                form.tanggal_selesai = props.editing.tanggal_selesai;
                KOLOM_SEMESTER.forEach((k) => { form[k] = props.editing[k] ?? ''; });
            } else {
                form.reset();
            }
        }
    }
);

function submit() {
    if (props.editing) {
        form.put(route('admin.tahun-ajaran.update', props.editing.id), {
            onSuccess: () => emit('close'),
        });
    } else {
        form.post(route('admin.tahun-ajaran.store'), {
            onSuccess: () => emit('close'),
        });
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-md">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="calendar_month" />
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-neutral-900">{{ editing ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran' }}</h2>
                    </div>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                    <MaterialIcon name="close" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Nama</label>
                    <input v-model="form.nama" type="text" placeholder="contoh: 2025/2026" class="input-field mt-1" />
                    <p v-if="form.errors.nama" class="mt-1 text-xs text-danger">{{ form.errors.nama }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Tanggal Mulai</label>
                    <input v-model="form.tanggal_mulai" type="date" class="input-field mt-1" />
                    <p v-if="form.errors.tanggal_mulai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_mulai }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Tanggal Selesai</label>
                    <input v-model="form.tanggal_selesai" type="date" class="input-field mt-1" />
                    <p v-if="form.errors.tanggal_selesai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_selesai }}</p>
                </div>
                </div>

                <div v-for="s in [{ k: 'ganjil', n: 'Semester Ganjil' }, { k: 'genap', n: 'Semester Genap' }]" :key="s.k" class="rounded-xl border border-neutral-200 p-3">
                    <p class="text-sm font-semibold text-neutral-800">{{ s.n }} <span class="text-xs font-normal text-neutral-400">(boleh dikosongkan)</span></p>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Mulai</label>
                            <input v-model="form[s.k + '_mulai']" type="date" class="input-field mt-1" />
                            <p v-if="form.errors[s.k + '_mulai']" class="mt-1 text-xs text-danger">{{ form.errors[s.k + '_mulai'] }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Selesai</label>
                            <input v-model="form[s.k + '_selesai']" type="date" class="input-field mt-1" />
                            <p v-if="form.errors[s.k + '_selesai']" class="mt-1 text-xs text-danger">{{ form.errors[s.k + '_selesai'] }}</p>
                        </div>
                    </div>
                </div>
                <p class="text-xs text-neutral-500">Tanggal semester hanya sebagai informasi dan peringatan. Semester aktif tetap diganti manual.</p>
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
