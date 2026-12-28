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
});

const emit = defineEmits(['close']);

const form = useForm({
    nis_list: '',
});

function submit() {
    form.post(route(props.importRoute, props.importRouteParams), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl sm:max-w-lg">
            <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="person_add" />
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
                <p class="text-sm text-neutral-500">Tempel (paste) daftar NIS, satu NIS per baris, boleh juga dipisah koma.</p>
                <div>
                    <textarea v-model="form.nis_list" rows="8" placeholder="2025001&#10;2025002&#10;2025003" class="input-field font-mono"></textarea>
                    <p v-if="form.errors.nis_list" class="mt-1 text-xs text-danger">{{ form.errors.nis_list }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-100 bg-neutral-50 px-5 py-3">
                <button type="button" @click="$emit('close')" :disabled="form.processing" class="btn-secondary">Batal</button>
                <button type="button" @click="submit" :disabled="form.processing || !form.nis_list.trim()" class="btn-primary">
                    <MaterialIcon name="person_add" class="text-lg" />
                    {{ form.processing ? 'Memproses...' : 'Tambahkan Anggota' }}
                </button>
            </div>
            <ImportLoading :show="form.processing" title="Menambahkan anggota..." hint="Mohon tunggu sebentar." />
        </div>
    </div>
</template>
