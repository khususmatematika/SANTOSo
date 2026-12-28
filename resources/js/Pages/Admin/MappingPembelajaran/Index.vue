<script setup>
import { watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    tingkat: String,
    data: Array,
    tahunAjaranAktif: Object,
});

function pindahTingkat(t) {
    router.get(route('admin.mapping-pembelajaran.index'), { tingkat: t }, { preserveState: true });
}

const form = useForm({
    tingkat: props.tingkat,
    items: props.data.map((d) => ({
        mata_pelajaran_id: d.mata_pelajaran_id,
        kelompok: d.kelompok,
        nomor_urut: d.nomor_urut,
    })),
});

watch(
    () => props.data,
    (newData) => {
        form.items = newData.map((d) => ({
            mata_pelajaran_id: d.mata_pelajaran_id,
            kelompok: d.kelompok,
            nomor_urut: d.nomor_urut,
        }));
    }
);

function submit() {
    form.tingkat = props.tingkat;
    form.post(route('admin.mapping-pembelajaran.store'), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Mapping Pembelajaran">
        <div class="p-4 md:p-6">
            <h1 class="text-xl md:text-2xl font-semibold text-neutral-800">Mapping Pembelajaran</h1>
            <p class="mt-1 text-sm text-neutral-500">
                Menentukan kelompok & urutan cetak leger per tingkat. Tahun ajaran aktif:
                <span class="font-medium">{{ tahunAjaranAktif?.nama ?? '-' }}</span>
            </p>

            <div class="mt-4 flex gap-2">
                <button
                    v-for="t in ['10', '11', '12']"
                    :key="t"
                    @click="pindahTingkat(t)"
                    class="rounded-md px-4 py-2 text-sm font-medium"
                    :class="tingkat === t ? 'bg-primary-700 text-white' : 'bg-neutral-100 text-neutral-600 hover:bg-neutral-200'"
                >
                    Tingkat {{ t }}
                </button>
            </div>

            <div class="mt-4 overflow-x-auto rounded-lg border bg-white shadow-sm">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Mata Pelajaran</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Kelompok</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Nomor Urut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="(item, index) in form.items" :key="item.mata_pelajaran_id">
                            <td class="px-4 py-3 font-medium text-neutral-800">
                                {{ data[index]?.nama_mapel }}
                            </td>
                            <td class="px-4 py-3">
                                <input
                                    v-model="item.kelompok"
                                    type="text"
                                    placeholder="contoh: Kelompok A"
                                    class="w-full rounded-md border-neutral-300 text-sm"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <input
                                    v-model.number="item.nomor_urut"
                                    type="number"
                                    min="1"
                                    class="w-24 rounded-md border-neutral-300 text-sm"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end">
                <button
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50"
                >
                    Simpan Mapping
                </button>
            </div>
        </div>
    </AppLayout>
</template>
