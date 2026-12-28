<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FormModal from '@/Components/MataPelajaran/FormModal.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    mataPelajarans: Array,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showFormModal = ref(false);
const editing = ref(null);
const showImportModal = ref(false);

function openCreate() {
    editing.value = null;
    showFormModal.value = true;
}

function openEdit(mp) {
    editing.value = mp;
    showFormModal.value = true;
}

function hapus(mp) {
    if (!confirm(`Hapus mata pelajaran "${mp.nama}"?`)) return;
    router.delete(route('admin.mata-pelajaran.destroy', mp.id));
}

const pencarian = ref('');
const mataPelajaranTersaring = computed(() => {
    if (!pencarian.value.trim()) return props.mataPelajarans;
    const kata = pencarian.value.toLowerCase();
    return props.mataPelajarans.filter((mp) => mp.nama.toLowerCase().includes(kata) || mp.nama_singkat.toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Data Mata Pelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Data Mata Pelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ mataPelajarans.length }} mata pelajaran terdaftar.</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.mata-pelajaran.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="showImportModal = true" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="upload" class="text-lg" />
                        <span>Impor</span>
                    </button>
                    <button @click="openCreate" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} baris berhasil diimpor.</p>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                        <li v-for="(pesan, i) in importResult.gagal" :key="i">{{ pesan }}</li>
                    </ul>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                    <div class="relative max-w-md">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="pencarian" type="text" placeholder="Cari mata pelajaran..." class="input-field pl-10" />
                    </div>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="mp in mataPelajaranTersaring" :key="mp.id" class="rounded-lg border border-neutral-200 p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-neutral-800">{{ mp.nama }}</span>
                            <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-500">{{ mp.nama_singkat }}</span>
                        </div>
                        <div class="mt-3 flex gap-3 text-sm">
                            <button @click="openEdit(mp)" class="text-primary-700 hover:underline">Edit</button>
                            <button @click="hapus(mp)" class="text-danger hover:underline">Hapus</button>
                        </div>
                    </div>
                    <p v-if="mataPelajaranTersaring.length === 0" class="text-center text-sm text-neutral-400">Belum ada data mata pelajaran.</p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="w-14 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">No</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama Singkat</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(mp, i) in mataPelajaranTersaring" :key="mp.id" class="transition-colors hover:bg-neutral-50">
                                <td class="px-4 py-3 text-neutral-500">{{ i + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ mp.nama }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ mp.nama_singkat }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-1">
                                        <button @click="openEdit(mp)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-lg" /></button>
                                        <button @click="hapus(mp)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="mataPelajaranTersaring.length === 0">
                                <td colspan="4" class="px-4 py-6 text-center text-neutral-400">Belum ada data mata pelajaran.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <FormModal :show="showFormModal" :editing="editing" @close="showFormModal = false" />
        <ImportFileModal
            :show="showImportModal"
            title="Impor Data Mata Pelajaran"
            import-route="admin.mata-pelajaran.import"
            @close="showImportModal = false"
        />
    </AppLayout>
</template>
