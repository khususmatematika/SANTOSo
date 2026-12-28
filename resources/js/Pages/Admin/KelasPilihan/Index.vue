<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FormModal from '@/Components/KelasPilihan/FormModal.vue';
import ImportNisModal from '@/Components/Shared/ImportNisModal.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    kelasPilihan: Array,
    gurus: Array,
    tahunAjaranAktif: Object,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showFormModal = ref(false);
const editing = ref(null);
const expanded = ref({});
const showImportAnggotaModal = ref(false);
const kelasDiimport = ref(null);
const showImportKelasModal = ref(false);

function openCreate() {
    editing.value = null;
    showFormModal.value = true;
}

function openEdit(k) {
    editing.value = k;
    showFormModal.value = true;
}

function hapus(k) {
    if (!confirm(`Hapus kelas "${k.nama_kelas}"? Semua data anggota kelas ini akan ikut terhapus.`)) return;
    router.delete(route('admin.kelas-pilihan.destroy', k.id));
}

function toggleExpand(k) {
    expanded.value[k.id] = !expanded.value[k.id];
}

function openImportAnggota(k) {
    kelasDiimport.value = k;
    showImportAnggotaModal.value = true;
}

function hapusSemuaAnggota(k) {
    if (!k.jumlah_siswa) return;
    if (!confirm(`Keluarkan SEMUA ${k.jumlah_siswa} anggota dari kelas "${k.nama_kelas}"?\n\nData siswanya tidak dihapus, hanya keanggotaan di kelas ini. Setelah itu Anda bisa menambahkan anggota lagi lewat NIS.`)) return;
    router.delete(route('admin.kelas-pilihan.anggota.destroy-semua', k.id), { preserveScroll: true });
}

function hapusAnggota(k, anggota) {
    if (!confirm(`Keluarkan "${anggota.nama}" dari kelas "${k.nama_kelas}"?`)) return;
    router.delete(route('admin.kelas-pilihan.anggota.destroy', [k.id, anggota.id]), { preserveScroll: true });
}

function anggotaUrut(k) {
    return [...k.anggota].sort((a, b) => a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' }));
}

const pencarian = ref('');
const filterTingkat = ref('all');

const kelasTersaring = computed(() => {
    return props.kelasPilihan
        .filter((k) => filterTingkat.value === 'all' || k.tingkat === filterTingkat.value)
        .filter((k) => !pencarian.value.trim() || k.nama_kelas.toLowerCase().includes(pencarian.value.toLowerCase()));
});

function tingkatBadgeClass(tingkat) {
    return {
        10: 'bg-primary-50 text-primary-700',
        11: 'bg-blue-50 text-blue-700',
        12: 'bg-purple-50 text-purple-700',
    }[tingkat];
}
</script>

<template>
    <AppLayout title="Data Kelas Pilihan">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Manajemen Kelas Pilihan</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Kelola data kelas lintas minat, guru pengajar, dan anggota kelas. Tahun ajaran aktif: {{ tahunAjaranAktif?.nama ?? '-' }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.kelas-pilihan.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="showImportKelasModal = true" class="btn-secondary inline-flex items-center gap-1.5">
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
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} kelas berhasil ditambahkan.</p>
                <p class="mt-1 text-xs text-neutral-500">Kolom template: nama_kelas, tingkat, username_guru_pengajar (opsional, boleh dikosongkan).</p>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                        <li v-for="(pesan, i) in importResult.gagal" :key="i">{{ pesan }}</li>
                    </ul>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative w-full flex-1 sm:max-w-md">
                            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                            <input v-model="pencarian" type="text" placeholder="Cari nama kelas..." class="input-field pl-10" />
                        </div>
                        <div class="flex w-full items-center gap-3 sm:w-auto">
                            <label class="whitespace-nowrap text-sm font-medium text-neutral-500">Filter Tingkat:</label>
                            <select v-model="filterTingkat" class="input-field w-full sm:w-40">
                                <option value="all">Semua Tingkat</option>
                                <option value="10">Kelas 10</option>
                                <option value="11">Kelas 11</option>
                                <option value="12">Kelas 12</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama Kelas</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Tingkat</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Guru Pengajar</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Jumlah Siswa</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <template v-for="k in kelasTersaring" :key="k.id">
                                <tr class="transition-colors hover:bg-neutral-50">
                                    <td class="px-4 py-3 font-medium text-neutral-800">{{ k.nama_kelas }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="tingkatBadgeClass(k.tingkat)">Kelas {{ k.tingkat }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-600">{{ k.guru_pengajar_nama ?? '-' }}</td>
                                    <td class="px-4 py-3 text-neutral-600">{{ k.jumlah_siswa }} Siswa</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <button @click="toggleExpand(k)" class="btn-icon btn-icon-warn" title="Lihat Anggota">
                                                <MaterialIcon name="group" class="text-lg" />
                                            </button>
                                            <button @click="openImportAnggota(k)" class="btn-icon btn-icon-primary" title="Tambah Anggota">
                                                <MaterialIcon name="person_add" class="text-lg" />
                                            </button>
                                            <button v-if="k.jumlah_siswa" @click="hapusSemuaAnggota(k)" class="btn-icon btn-icon-danger" title="Hapus Semua Anggota">
                                <MaterialIcon name="delete_sweep" class="text-lg" />
                            </button>
                            <button @click="openEdit(k)" class="btn-icon btn-icon-edit" title="Edit Kelas">
                                                <MaterialIcon name="edit" class="text-lg" />
                                            </button>
                                            <button @click="hapus(k)" class="btn-icon btn-icon-danger" title="Hapus Kelas">
                                                <MaterialIcon name="delete" class="text-lg" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="expanded[k.id]" class="bg-neutral-50">
                                    <td colspan="5" class="px-4 py-3">
                                        <div v-if="k.anggota.length === 0" class="text-sm text-neutral-400">
                                            Belum ada anggota. Klik ikon "Tambah Anggota" untuk menambahkan siswa lewat NIS.
                                        </div>
                                        <div v-else class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                            <div v-for="a in anggotaUrut(k)" :key="a.id" class="flex items-center justify-between rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm">
                                                <span>{{ a.nama }} <span class="text-neutral-400">({{ a.nis }})</span></span>
                                                <button @click="hapusAnggota(k, a)" class="btn-icon btn-icon-danger h-7 w-7" title="Keluarkan">
                                                    <MaterialIcon name="close" class="text-base" />
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr v-if="kelasTersaring.length === 0">
                                <td colspan="5" class="px-4 py-6 text-center text-neutral-400">Tidak ada kelas yang cocok.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="k in kelasTersaring" :key="k.id" class="rounded-lg border border-neutral-200 p-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-neutral-900">{{ k.nama_kelas }}</h3>
                                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium" :class="tingkatBadgeClass(k.tingkat)">Kelas {{ k.tingkat }}</span>
                            </div>
                            <span class="rounded-full border border-neutral-200 bg-neutral-50 px-2 py-1 text-xs font-medium text-neutral-500">{{ k.jumlah_siswa }} Siswa</span>
                        </div>

                        <p class="mt-3 flex items-center gap-1 text-sm text-neutral-500">
                            <MaterialIcon name="person" class="text-base" />
                            {{ k.guru_pengajar_nama ?? 'Guru pengajar belum ditentukan' }}
                        </p>

                        <div class="mt-3 flex items-center gap-2 border-t border-neutral-200 pt-3">
                            <button @click="toggleExpand(k)" class="btn-primary flex flex-1 items-center justify-center gap-2 py-2">
                                <MaterialIcon name="group" class="text-base" />
                                {{ expanded[k.id] ? 'Sembunyikan' : 'Anggota' }}
                            </button>
                            <button @click="openImportAnggota(k)" class="btn-icon btn-icon-primary h-9 w-9" title="Tambah Anggota">
                                <MaterialIcon name="person_add" class="text-lg" />
                            </button>
                            <button v-if="k.jumlah_siswa" @click="hapusSemuaAnggota(k)" class="btn-icon btn-icon-danger h-9 w-9" title="Hapus Semua Anggota">
                                <MaterialIcon name="delete_sweep" class="text-lg" />
                            </button>
                            <button @click="openEdit(k)" class="btn-icon btn-icon-edit h-9 w-9" title="Edit Kelas">
                                <MaterialIcon name="edit" class="text-lg" />
                            </button>
                            <button @click="hapus(k)" class="btn-icon btn-icon-danger h-9 w-9" title="Hapus Kelas">
                                <MaterialIcon name="delete" class="text-lg" />
                            </button>
                        </div>

                        <div v-if="expanded[k.id]" class="mt-3 space-y-1 border-t border-neutral-200 pt-3">
                            <div v-if="k.anggota.length === 0" class="text-sm text-neutral-400">Belum ada anggota.</div>
                            <div v-for="a in anggotaUrut(k)" :key="a.id" class="flex items-center justify-between rounded-md bg-neutral-50 px-3 py-2 text-sm">
                                <span>{{ a.nama }} <span class="text-neutral-400">({{ a.nis }})</span></span>
                                <button @click="hapusAnggota(k, a)" class="text-danger hover:underline">Keluarkan</button>
                            </div>
                        </div>
                    </div>

                    <p v-if="kelasTersaring.length === 0" class="text-center text-sm text-neutral-400">Tidak ada kelas yang cocok.</p>
                </div>
            </div>
        </div>

        <FormModal :show="showFormModal" :editing="editing" :gurus="gurus" @close="showFormModal = false" />
        <ImportNisModal :show="showImportAnggotaModal" title="Tambah Anggota Kelas" import-route="admin.kelas-pilihan.anggota.import" :import-route-params="kelasDiimport?.id" @close="showImportAnggotaModal = false" />
        <ImportFileModal :show="showImportKelasModal" title="Impor Data Kelas Pilihan" import-route="admin.kelas-pilihan.import" @close="showImportKelasModal = false" />
    </AppLayout>
</template>
