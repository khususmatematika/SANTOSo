<script setup>
import { watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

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
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Mapping Pembelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Menentukan kelompok dan urutan cetak leger per tingkat. Tahun ajaran aktif:
                        <span class="font-medium text-neutral-700">{{ tahunAjaranAktif?.nama ?? '-' }}</span>
                    </p>
                </div>
                <button @click="submit" :disabled="form.processing" class="btn-primary inline-flex shrink-0 items-center gap-1.5 disabled:opacity-50">
                    <MaterialIcon name="save" class="text-lg" />
                    <span>Simpan Mapping</span>
                </button>
            </div>

            <div class="inline-flex gap-1 rounded-lg bg-neutral-100 p-1">
                <button
                    v-for="t in ['10', '11', '12']"
                    :key="t"
                    @click="pindahTingkat(t)"
                    class="rounded-md px-4 py-1.5 text-sm font-medium transition-colors"
                    :class="tingkat === t ? 'bg-white text-primary-700 shadow-sm' : 'text-neutral-500 hover:text-neutral-700'"
                >
                    Tingkat {{ t }}
                </button>
            </div>

            <div class="card overflow-hidden">
                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="(item, index) in form.items" :key="item.mata_pelajaran_id" class="rounded-lg border border-neutral-200 p-4">
                        <p class="font-semibold text-neutral-800">{{ data[index]?.nama_mapel }}</p>
                        <div class="mt-3 grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-neutral-500">Kelompok</label>
                                <input v-model="item.kelompok" type="text" placeholder="contoh: Kelompok A" class="input-field mt-1" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-neutral-500">Urut</label>
                                <input v-model.number="item.nomor_urut" type="number" min="1" class="input-field mt-1" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Mata Pelajaran</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kelompok</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nomor Urut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(item, index) in form.items" :key="item.mata_pelajaran_id" class="transition-colors hover:bg-neutral-50">
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ data[index]?.nama_mapel }}</td>
                                <td class="px-4 py-3">
                                    <input v-model="item.kelompok" type="text" placeholder="contoh: Kelompok A" class="input-field" />
                                </td>
                                <td class="px-4 py-3">
                                    <input v-model.number="item.nomor_urut" type="number" min="1" class="input-field w-24" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end">
                <button @click="submit" :disabled="form.processing" class="btn-primary inline-flex items-center gap-1.5 disabled:opacity-50">
                    <MaterialIcon name="save" class="text-lg" />
                    <span>Simpan Mapping</span>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
