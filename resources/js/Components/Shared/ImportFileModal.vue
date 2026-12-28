<script setup>
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import ImportLoading from '@/Components/UI/ImportLoading.vue';

const props = defineProps({
    show: Boolean,
    title: String,
    importRoute: String,
    importRouteParams: {
        type: [Object, Array, Number, String],
        default: () => ({}),
    },
    accept: {
        type: String,
        default: '.xlsx',
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    file: null,
});

function submit() {
    form.post(route(props.importRoute, props.importRouteParams), {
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
        <div class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-md">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="upload_file" />
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-neutral-900">{{ title }}</h2>
                    </div>
                </div>
                <button type="button" @click="$emit('close')" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                    <MaterialIcon name="close" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5">
                <p class="text-sm text-neutral-500">Format file: .xlsx, maksimal 5MB.</p>
                <div>
                    <input type="file" :accept="accept" @change="onFileChange" class="block w-full rounded-lg border border-dashed border-neutral-300 bg-neutral-50 p-3 text-sm text-neutral-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-primary-900 hover:file:bg-primary-100" />
                    <p v-if="form.errors.file" class="mt-1 text-xs text-danger">{{ form.errors.file }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-100 bg-neutral-50 px-5 py-3">
                <button type="button" @click="$emit('close')" :disabled="form.processing" class="btn-secondary">Batal</button>
                <button type="button" @click="submit" :disabled="form.processing || !form.file" class="btn-primary">
                    <MaterialIcon name="upload" class="text-lg" />
                    {{ form.processing ? 'Memproses...' : 'Upload &amp; Import' }}
                </button>
            </div>
            <ImportLoading :show="form.processing" :progress="form.progress ? form.progress.percentage : null" />
        </div>
    </div>
</template>
