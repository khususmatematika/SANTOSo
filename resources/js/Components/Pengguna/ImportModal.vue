<script setup>
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import ImportLoading from '@/Components/UI/ImportLoading.vue';
import { useForm } from '@inertiajs/vue3';

defineProps({
    show: Boolean,
});

const emit = defineEmits(['close']);

const form = useForm({
    file: null,
});

function submit() {
    form.post(route('admin.pengguna.import'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}

function onFileChange(e) {
    form.file = e.target.files[0];
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="card relative flex max-h-[92vh] w-full flex-col rounded-b-none shadow-xl sm:max-w-md sm:rounded-b-xl">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="upload_file" /></span>
                    <div>
                        <h2 class="text-lg font-semibold text-neutral-900">Import Data Pengguna</h2>
                        <p class="text-sm text-neutral-500">Format file: .xlsx, maksimal 5MB.</p>
                    </div>
                </div>
                <button type="button" class="btn-ghost !px-2" aria-label="Tutup" @click="$emit('close')"><MaterialIcon name="close" /></button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4">
                <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-neutral-300 bg-neutral-50 px-4 py-6 text-center transition-colors hover:border-primary-300 hover:bg-primary-50/50">
                    <MaterialIcon name="description" class="text-neutral-400" />
                    <span class="break-all text-sm font-medium text-neutral-700">{{ form.file ? form.file.name : 'Pilih file .xlsx' }}</span>
                    <span class="text-xs text-neutral-400">Klik untuk memilih file</span>
                    <input type="file" accept=".xlsx" class="sr-only" @change="onFileChange" />
                </label>
                <p v-if="form.errors.file" class="mt-2 text-xs text-red-600">{{ form.errors.file }}</p>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-200 bg-neutral-50/60 px-5 py-3">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="button" class="btn-primary" :disabled="form.processing || !form.file" @click="submit">
                    <MaterialIcon name="upload" />
                    {{ form.processing ? 'Memproses...' : 'Upload &amp; Import' }}
                </button>
            </div>
            <ImportLoading :show="form.processing" :progress="form.progress ? form.progress.percentage : null" title="Mengimpor data pengguna..." />
        </div>
    </div>
</template>
