<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FormModal from '@/Components/Pembelajaran/FormModal.vue';
import EditGuruModal from '@/Components/Pembelajaran/EditGuruModal.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    pembelajarans: Array,
    mataPelajarans: Array,
    kelasList: Array,
    gurus: Array,
    tahunAjaranAktif: Object,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showFormModal = ref(false);
const showEditModal = ref(false);
const showImportModal = ref(false);
const editing = ref(null);

function openEdit(p) {
    editing.value = p;
    showEditModal.value = true;
}

function hapus(p) {
    if (!confirm(`Hapus data pembelajaran "${p.mata_pelajaran} - ${p.kelas_nama}"?`)) return;
    router.delete(route('admin.pembelajaran.destroy', p.id));
}

const pencarian = ref('');
const pembelajaranTersaring = computed(() => {
    if (!pencarian.value.trim()) return props.pembelajarans;
    const kata = pencarian.value.toLowerCase();
    return props.pembelajarans.filter((p) => p.mata_pelajaran.toLowerCase().includes(kata) || p.kelas_nama.toLowerCase().includes(kata) || p.guru_nama.toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Data Pembelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Data Pembelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Tahun ajaran aktif: <span class="font-medium text-neutral-700">{{ tahunAjaranAktif?.nama ?? '-' }}</span>
                        (Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }}). Kolom template: nama_mapel, nama_kelas, tipe_kelas, username_guru.
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.pembelajaran.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="showImportModal = true" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="upload" class="text-lg" />
                        <span>Impor</span>
                    </button>
                    <button @click="showFormModal = true" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} baris berhasil diimpor.</p>
                <p class="mt-1 text-xs text-neutral-500">Isi tipe_kelas dengan kata reguler atau pilihan. Nama kelas dan mata pelajaran harus sudah terdaftar di sistem.</p>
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
                        <input v-model="pencarian" type="text" placeholder="Cari mapel, kelas, atau guru..." class="input-field pl-10" />
                    </div>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="p in pembelajaranTersaring" :key="p.id" class="rounded-lg border border-neutral-200 p-4">
                        <p class="font-semibold text-neutral-800">{{ p.mata_pelajaran }}</p>
                        <p class="mt-1 text-xs text-neutral-500">{{ p.kelas_nama }} ({{ p.kelas_type }}) - Guru: {{ p.guru_nama }}</p>
                        <div class="mt-3 flex gap-3 text-sm">
                            <button @click="openEdit(p)" class="text-primary-700 hover:underline">Edit Guru</button>
                            <button @click="hapus(p)" class="text-danger hover:underline">Hapus</button>
                        </div>
                    </div>
                    <p v-if="pembelajaranTersaring.length === 0" class="text-center text-sm text-neutral-400">Belum ada data pembelajaran.</p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Mata Pelajaran</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kelas</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Guru Pengampu</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="p in pembelajaranTersaring" :key="p.id" class="transition-colors hover:bg-neutral-50">
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ p.mata_pelajaran }}</td>
                                <td class="px-4 py-3 text-neutral-600">
                                    {{ p.kelas_nama }}
                                    <span class="ml-1 rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-500">{{ p.kelas_type }}</span>
                                </td>
                                <td class="px-4 py-3 text-neutral-600">{{ p.guru_nama }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-1">
                                        <button @click="openEdit(p)" class="btn-icon btn-icon-edit" title="Edit Guru"><MaterialIcon name="edit" class="text-lg" /></button>
                                        <button @click="hapus(p)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="pembelajaranTersaring.length === 0">
                                <td colspan="4" class="px-4 py-6 text-center text-neutral-400">Belum ada data pembelajaran.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <FormModal
            :show="showFormModal"
            :mata-pelajarans="mataPelajarans"
            :kelas-list="kelasList"
            :gurus="gurus"
            @close="showFormModal = false"
        />
        <EditGuruModal :show="showEditModal" :editing="editing" :gurus="gurus" @close="showEditModal = false" />
        <ImportFileModal
            :show="showImportModal"
            title="Impor Data Pembelajaran"
            import-route="admin.pembelajaran.import"
            @close="showImportModal = false"
        />
    </AppLayout>
</template>
