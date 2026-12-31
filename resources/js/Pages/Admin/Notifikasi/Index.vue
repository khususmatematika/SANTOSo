<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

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
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Notifikasi Guru</h1>
                    <p class="mt-1 text-sm text-neutral-500">Kirim pengingat email ke guru yang progress pengisian nilainya masih rendah.</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button @click="kirimNotifikasi" :disabled="selected.length === 0 || kirimForm.processing" class="btn-primary">
                        <MaterialIcon name="send" class="text-lg" />
                        <span>Kirim ke {{ selected.length }} Guru Terpilih</span>
                    </button>
                </div>
            </div>

            <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Ambang Batas Progress (%)</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input v-model.number="ambangForm.ambang_batas_notifikasi" type="number" min="0" max="100" class="input-field w-24" />
                        <button @click="simpanAmbang" :disabled="ambangForm.processing" class="btn-secondary">Simpan</button>
                    </div>
                </div>
                <button @click="pilihSemuaDiBawahAmbang" class="btn-secondary">
                    <MaterialIcon name="checklist" class="text-lg" />
                    <span>Pilih Semua di Bawah Ambang Batas</span>
                </button>
            </div>

            <div class="grid gap-3 lg:grid-cols-2">
                <label
                    v-for="g in gurus"
                    :key="g.id"
                    class="card flex cursor-pointer items-center justify-between gap-3 p-4 transition-colors hover:bg-neutral-50"
                    :class="[g.progress < ambangBatas ? 'border-yellow-300' : '', selected.includes(g.id) ? 'ring-2 ring-primary-700/30' : '']"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <input type="checkbox" :checked="selected.includes(g.id)" @change="toggleSelect(g.id)" class="rounded border-neutral-300 text-primary-700 focus:ring-primary-700/30" />
                        <div class="min-w-0">
                            <p class="truncate font-medium text-neutral-800">{{ g.nama }}</p>
                            <p class="truncate text-xs text-neutral-500">{{ g.email }}</p>
                            <p v-if="g.terakhir_dikirim" class="text-xs text-neutral-400">Terakhir dikirim: {{ g.terakhir_dikirim }}</p>
                        </div>
                    </div>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="g.progress < ambangBatas ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700'"
                    >
                        {{ g.progress }}%
                    </span>
                </label>
            </div>

            <div v-if="gurus.length === 0" class="card flex flex-col items-center gap-2 py-12 text-center">
                <MaterialIcon name="groups" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada data guru.</p>
            </div>
        </div>
    </AppLayout>
</template>
