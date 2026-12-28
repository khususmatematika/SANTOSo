<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    total: { type: Number, default: 0 },
    tahunAjaran: { type: String, default: '-' },
    semester: { type: [String, Number], default: '-' },
});

const emit = defineEmits(['close']);

const form = useForm({ konfirmasi: '' });
const kataKunci = 'HAPUS';
const cocok = computed(() => form.konfirmasi.trim().toUpperCase() === kataKunci);

watch(
    () => props.show,
    (v) => {
        if (v) form.reset();
    }
);

function submit() {
    if (!cocok.value) return;
    form.delete(route('admin.jadwal.destroy-all'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:max-w-md sm:rounded-2xl">
            <div class="flex flex-col items-center px-6 pt-7 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-danger">
                    <MaterialIcon name="warning" class="text-3xl" />
                </span>
                <h2 class="mt-4 text-lg font-semibold tracking-tight text-neutral-900">Hapus semua jadwal?</h2>
                <p class="mt-2 text-sm text-neutral-500">
                    <span class="font-semibold text-neutral-800">{{ total }} sesi jadwal</span>
                    pada tahun ajaran {{ tahunAjaran }} semester {{ semester }} akan dihapus. Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>

            <div class="space-y-4 px-6 py-5">
                <div class="flex gap-2 rounded-xl bg-neutral-50 p-3 text-xs text-neutral-600">
                    <MaterialIcon name="info" class="shrink-0 text-base text-primary-700" />
                    <p>Jadwal yang sudah memiliki jurnal mengajar tidak ikut dihapus, supaya jurnal guru tetap aman. Semester lain tidak terpengaruh.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-neutral-700">
                        Ketik <span class="rounded bg-red-50 px-1.5 py-0.5 font-mono text-danger">{{ kataKunci }}</span> untuk melanjutkan
                    </label>
                    <input v-model="form.konfirmasi" type="text" autocomplete="off" class="input-field" placeholder="HAPUS" @keyup.enter="submit" />
                    <p v-if="form.errors.konfirmasi" class="mt-1 text-xs text-danger">{{ form.errors.konfirmasi }}</p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-neutral-100 bg-neutral-50 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" @click="$emit('close')" class="btn-secondary">Batal</button>
                <button type="button" @click="submit" :disabled="!cocok || form.processing" class="btn-danger inline-flex items-center justify-center gap-1.5 disabled:cursor-not-allowed disabled:opacity-40">
                    <MaterialIcon name="delete_forever" class="text-lg" />
                    {{ form.processing ? 'Menghapus...' : 'Hapus Semua' }}
                </button>
            </div>
        </div>
    </div>
</template>
