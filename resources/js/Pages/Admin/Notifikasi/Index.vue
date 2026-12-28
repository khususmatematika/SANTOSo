<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    gurus: Array,
    ambangBatas: Number,
});

const ambangForm = useForm({
    ambang_batas_notifikasi: props.ambangBatas,
});

function simpanAmbang() {
    ambangForm.post(route('admin.notifikasi.ambang-batas'), { preserveScroll: true });
}

const selected = ref([]);

function toggleSelect(id) {
    const index = selected.value.indexOf(id);
    if (index === -1) {
        selected.value.push(id);
    } else {
        selected.value.splice(index, 1);
    }
}

function pilihSemuaDiBawahAmbang() {
    selected.value = props.gurus
        .filter((g) => g.progress < ambangForm.ambang_batas_notifikasi)
        .map((g) => g.id);
}

const kirimForm = useForm({
    guru_ids: [],
});

function kirimNotifikasi() {
    kirimForm.guru_ids = selected.value;
    kirimForm.post(route('admin.notifikasi.kirim'), {
        preserveScroll: true,
        onSuccess: () => (selected.value = []),
    });
}
</script>

<template>
    <AppLayout title="Notifikasi Guru">
        <div class="p-4 md:p-6">
            <h1 class="text-xl md:text-2xl font-semibold text-neutral-800">Notifikasi Guru</h1>
            <p class="mt-1 text-sm text-neutral-500">Kirim pengingat email ke guru yang progress pengisian nilainya masih rendah.</p>

            <div class="mt-4 flex flex-col gap-3 rounded-lg border bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Ambang Batas Progress (%)</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input v-model.number="ambangForm.ambang_batas_notifikasi" type="number" min="0" max="100" class="w-24 rounded-md border-neutral-300 text-sm" />
                        <button @click="simpanAmbang" :disabled="ambangForm.processing" class="rounded-md border border-primary-700 px-3 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 disabled:opacity-50">Simpan</button>
                    </div>
                </div>
                <button @click="pilihSemuaDiBawahAmbang" class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-600 hover:bg-neutral-50">Pilih Semua di Bawah Ambang Batas</button>
            </div>

            <div class="mt-4 space-y-2">
                <div v-for="g in gurus" :key="g.id" class="flex items-center justify-between rounded-lg border bg-white p-4 shadow-sm" :class="g.progress < ambangBatas ? 'border-yellow-300' : ''">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" :checked="selected.includes(g.id)" @change="toggleSelect(g.id)" class="rounded border-neutral-300" />
                        <div>
                            <p class="font-medium text-neutral-800">{{ g.nama }}</p>
                            <p class="text-xs text-neutral-500">{{ g.email }}</p>
                            <p v-if="g.terakhir_dikirim" class="text-xs text-neutral-400">Terakhir dikirim: {{ g.terakhir_dikirim }}</p>
                        </div>
                    </div>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="g.progress < ambangBatas ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700'"
                    >
                        {{ g.progress }}%
                    </span>
                </div>

                <p v-if="gurus.length === 0" class="text-center text-sm text-neutral-400">Belum ada data guru.</p>
            </div>

            <div class="mt-4 flex justify-end">
                <button
                    @click="kirimNotifikasi"
                    :disabled="selected.length === 0 || kirimForm.processing"
                    class="rounded-md bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50"
                >
                    Kirim Notifikasi ke {{ selected.length }} Guru Terpilih
                </button>
            </div>
        </div>
    </AppLayout>
</template>
