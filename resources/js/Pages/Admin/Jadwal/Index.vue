<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import JadwalFormModal from '@/Components/Jadwal/FormModal.vue';
import HapusSemuaModal from '@/Components/Jadwal/HapusSemuaModal.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    jadwal: Array,
    pembelajaranOptions: Array,
    kelasList: Array,
    gurus: Array,
    hariList: Object,
    filters: Object,
    tahunAjaranAktif: Object,
    totalJadwal: { type: Number, default: 0 },
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showForm = ref(false);
const showImport = ref(false);
const showHapusSemua = ref(false);
const editing = ref(null);

const filterKelas = ref(props.filters?.kelas ?? '');
const filterGuru = ref(props.filters?.guru ?? '');

function terapkanFilter() {
    router.get(
        route('admin.jadwal.index'),
        { kelas: filterKelas.value || undefined, guru: filterGuru.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

function resetFilter() {
    filterKelas.value = '';
    filterGuru.value = '';
    terapkanFilter();
}

function tambah() {
    editing.value = null;
    showForm.value = true;
}

function ubah(j) {
    editing.value = j;
    showForm.value = true;
}

function sinkronAgama() {
    router.post(route('admin.jadwal.sinkron-agama'), {}, { preserveScroll: true });
}

function hapus(j) {
    if (!confirm(`Hapus jadwal ${j.mata_pelajaran} - ${j.kelas_nama}?`)) return;
    router.delete(route('admin.jadwal.destroy', j.id), { preserveScroll: true });
}

const perHari = computed(() =>
    Object.entries(props.hariList).map(([no, nama]) => ({
        no: Number(no),
        nama,
        items: props.jadwal.filter((j) => j.hari === Number(no)),
    }))
);
</script>

<template>
    <AppLayout title="Jadwal Pelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Jadwal Pelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Tahun ajaran aktif: <span class="font-medium">{{ tahunAjaranAktif?.nama ?? '-' }}</span> (Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }})
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.jadwal.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="sinkronAgama" :disabled="!totalJadwal" class="btn-secondary inline-flex items-center gap-1.5 disabled:opacity-40" title="Buat jadwal Agama Kristen/Katolik/Hindu/Buddha/Konghucu berbarengan dengan jam agama kelas">
                        <MaterialIcon name="sync" class="text-lg" />
                        <span class="hidden sm:inline">Sinkron Agama</span>
                    </button>
                    <button @click="showImport = true" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="upload" class="text-lg" />
                        <span>Impor</span>
                    </button>
                    <button @click="showHapusSemua = true" :disabled="!totalJadwal" class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-semibold text-danger transition-colors hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40" title="Hapus semua jadwal">
                        <MaterialIcon name="delete_sweep" class="text-lg" />
                        <span class="hidden sm:inline">Hapus Semua</span>
                    </button>
                    <button @click="tambah" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} {{ importResult.satuan ?? 'jadwal berhasil diimpor.' }}</p>
                <ul v-if="importResult.info?.length" class="mt-1 list-disc pl-5 text-xs text-neutral-600">
                    <li v-for="(pesan, i) in importResult.info" :key="i">{{ pesan }}</li>
                </ul>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                        <li v-for="(pesan, i) in importResult.gagal" :key="i">{{ pesan }}</li>
                    </ul>
                </div>
            </div>

            <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                <select v-model="filterKelas" @change="terapkanFilter" class="input-field sm:max-w-xs">
                    <option value="">Semua kelas</option>
                    <option v-for="k in kelasList" :key="k.value" :value="k.value">{{ k.label }}</option>
                </select>
                <select v-model="filterGuru" @change="terapkanFilter" class="input-field sm:max-w-xs">
                    <option value="">Semua guru</option>
                    <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
                </select>
                <button v-if="filterKelas || filterGuru" @click="resetFilter" class="text-sm font-medium text-primary-700 hover:underline">Reset filter</button>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div v-for="h in perHari" :key="h.no" class="card p-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-neutral-800">{{ h.nama }}</h3>
                        <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-500">{{ h.items.length }} sesi</span>
                    </div>

                    <p v-if="!h.items.length" class="mt-3 text-sm text-neutral-400">Belum ada jadwal.</p>

                    <ul class="mt-3 space-y-2">
                        <li v-for="j in h.items" :key="j.id" class="group rounded-lg border border-neutral-200 p-3 transition-colors hover:border-primary-200">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-primary-700">{{ j.jam_mulai }} - {{ j.jam_selesai }}<span v-if="j.ruang" class="text-neutral-400"> &middot; {{ j.ruang }}</span></p>
                                    <p class="truncate text-sm font-medium text-neutral-800">{{ j.mata_pelajaran }}</p>
                                    <p class="truncate text-xs text-neutral-500">{{ j.kelas_nama }} &middot; {{ j.guru_nama }}</p>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <button @click="ubah(j)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-base" /></button>
                                    <button @click="hapus(j)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-base" /></button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <JadwalFormModal :show="showForm" :editing="editing" :pembelajaran-options="pembelajaranOptions" :hari-list="hariList" @close="showForm = false" />
        <HapusSemuaModal :show="showHapusSemua" :total="totalJadwal" :tahun-ajaran="tahunAjaranAktif?.nama ?? '-'" :semester="tahunAjaranAktif?.semester_aktif ?? '-'" @close="showHapusSemua = false" />
        <ImportFileModal :show="showImport" title="Import Jadwal Pelajaran" import-route="admin.jadwal.import" @close="showImport = false" />
    </AppLayout>
</template>
