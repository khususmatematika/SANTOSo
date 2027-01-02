<script setup>
import { reactive, ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { labelStatus, kelasStatus } from '@/utils/kehadiran';

const props = defineProps({
    presensi: Object,
    filters: Object,
    kelasList: Array,
    belumDiverifikasi: Number,
});

const f = reactive({
    dari: props.filters.dari,
    sampai: props.filters.sampai,
    status: props.filters.status,
    kelas: props.filters.kelas ?? '',
    tingkat: props.filters.tingkat ?? '',
    cari: props.filters.cari ?? '',
});

function terapkan() {
    router.get(route('tatib.kehadiran.index'), { ...f, kelas: f.kelas || undefined, tingkat: (f.kelas ? '' : f.tingkat) || undefined, cari: f.cari || undefined }, { preserveState: true, replace: true });
}

const STATUS_PILIHAN = [
    ['tidak_masuk', 'Tidak Masuk (belum verifikasi)'],
    ['sakit', 'Sakit'],
    ['izin', 'Izin'],
    ['alpa', 'Alpa'],
];

// Edit per baris: { [id]: { status, catatan } }
const edit = reactive({});

// Isi state edit setiap kali data halaman berubah (tidak boleh dimutasi saat render).
watch(
    () => props.presensi.data,
    (rows) => {
        rows.forEach((r) => {
            edit[r.id] = { status: r.status, catatan: r.catatan_tatib ?? '' };
        });
    },
    { immediate: true }
);

function berubah(row) {
    const e = edit[row.id];
    return e && (e.status !== row.status || (e.catatan ?? '') !== (row.catatan_tatib ?? ''));
}

function panggil(r) {
    router.post(route('panggilan.cepat'), { siswa_id: r.siswa_id, alasan: 'Verifikasi kehadiran ' + r.label_tanggal }, { preserveScroll: true });
}

function simpan(row) {
    const e = edit[row.id];
    router.patch(route('tatib.kehadiran.update', row.id), { status: e.status, catatan_tatib: e.catatan || null }, {
        preserveScroll: true,
    });
}

// Aksi massal
const terpilih = ref([]);
const statusMassal = ref('alpa');

const semuaTerpilih = computed(() => props.presensi.data.length > 0 && terpilih.value.length === props.presensi.data.length);

function toggleSemua() {
    terpilih.value = semuaTerpilih.value ? [] : props.presensi.data.map((r) => r.id);
}

function terapkanMassal() {
    if (!terpilih.value.length) return;
    if (!confirm(`Ubah ${terpilih.value.length} data menjadi "${labelStatus(statusMassal.value)}"?`)) return;
    router.patch(route('tatib.kehadiran.massal'), { ids: terpilih.value, status: statusMassal.value }, {
        preserveScroll: true,
        onSuccess: () => (terpilih.value = []),
    });
}
</script>

<template>
    <AppLayout title="Verifikasi Kehadiran">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Verifikasi Kehadiran</h1>
                    <p class="mt-1 text-sm text-neutral-500">Siswa yang diisi "tidak masuk" oleh guru. Tetapkan status final: sakit, izin, atau alpa.</p>
                </div>
                <a :href="route('tatib.kehadiran.rekap-unduh', { tingkat: f.kelas ? undefined : (f.tingkat || undefined), kelas: f.kelas || undefined })" class="btn-primary inline-flex shrink-0 items-center gap-1.5 self-start sm:self-auto"><MaterialIcon name="download" class="text-lg" /> Rekap Kehadiran (Excel)</a>
                <span class="badge shrink-0 gap-1 self-start bg-orange-100 px-3 py-1 text-sm text-orange-700 sm:self-auto">
                    <MaterialIcon name="pending_actions" class="text-base" />
                    {{ belumDiverifikasi }} menunggu verifikasi
                </span>
            </div>

            <div class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <input v-model="f.dari" type="date" class="input-field" />
                <input v-model="f.sampai" type="date" class="input-field" />
                <select v-model="f.tingkat" class="input-field" @change="f.kelas = ''">
                    <option value="">Semua tingkat (X, XI, XII)</option>
                    <option value="10">Semua kelas X</option>
                    <option value="11">Semua kelas XI</option>
                    <option value="12">Semua kelas XII</option>
                </select>
                <select v-model="f.kelas" class="input-field">
                    <option value="">Semua rombel{{ f.tingkat ? ' tingkat ' + f.tingkat : '' }}</option>
                    <option v-for="k in kelasList.filter((x) => !f.tingkat || x.tingkat === f.tingkat)" :key="k.id" :value="k.id">{{ k.nama }}</option>
                </select>
                <select v-model="f.status" class="input-field">
                    <option value="tidak_masuk">Belum diverifikasi</option>
                    <option value="semua">Semua status</option>
                    <option value="sakit">Sakit</option>
                    <option value="izin">Izin</option>
                    <option value="alpa">Alpa</option>
                </select>
                <div class="relative">
                    <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-lg text-neutral-400" />
                    <input v-model="f.cari" type="text" placeholder="Cari nama/NIS" class="input-field pl-10" @keyup.enter="terapkan" />
                </div>
                <button @click="terapkan" class="btn-primary">
                    <MaterialIcon name="filter_alt" class="text-lg" />
                    Terapkan
                </button>
            </div>

            <div v-if="presensi.data.length" class="card flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                <label class="flex cursor-pointer items-center gap-2 font-medium text-neutral-700">
                    <input type="checkbox" :checked="semuaTerpilih" @change="toggleSemua" class="rounded border-neutral-300 text-primary-700" />
                    Pilih semua di halaman ini
                </label>
                <template v-if="terpilih.length">
                    <span class="badge bg-primary-50 text-primary-700">{{ terpilih.length }} dipilih</span>
                    <select v-model="statusMassal" class="input-field w-auto">
                        <option v-for="s in STATUS_PILIHAN" :key="s[0]" :value="s[0]">{{ s[1] }}</option>
                    </select>
                    <button @click="terapkanMassal" class="btn-primary">
                        <MaterialIcon name="done_all" class="text-lg" />
                        Terapkan massal
                    </button>
                </template>
            </div>

            <div v-if="!presensi.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="fact_check" class="text-4xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada data pada filter ini.</p>
            </div>

            <!-- Mobile: kartu -->
            <div class="space-y-3 md:hidden">
                <div v-for="r in presensi.data" :key="r.id" class="card p-4">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" v-model="terpilih" :value="r.id" class="mt-1 rounded border-neutral-300 text-primary-700" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-neutral-900">{{ r.siswa_nama }} <span v-if="r.dari_buku_tamu" class="badge bg-blue-100 text-blue-700">Buku tamu</span>
                                    <span v-if="r.sisa_hari !== null && r.sisa_hari !== undefined" class="badge" :class="r.sisa_hari <= 1 ? 'bg-red-100 text-danger' : 'bg-amber-100 text-amber-700'">{{ r.sisa_hari === 0 ? 'Hari terakhir konfirmasi' : 'Sisa ' + r.sisa_hari + ' hari' }}</span>
                                    <span v-if="r.sakit_kemarin" class="badge bg-green-100 text-green-700" title="Izin sakit berlaku 2 hari">Sakit sebelumnya: bisa dikonfirmasi Sakit</span></p>
                                    <p class="text-xs text-neutral-400">{{ r.siswa_nis }} &middot; {{ r.kelas }}</p>
                                </div>
                                <span class="badge shrink-0" :class="kelasStatus(r.status)">{{ labelStatus(r.status) }}</span>
                            </div>
                            <p class="mt-1 text-xs text-neutral-500">{{ r.label_tanggal }}, {{ r.jam }} &middot; {{ r.mata_pelajaran }} (guru: {{ r.guru }})</p>
                            <p class="mt-1 text-sm text-neutral-600">Keterangan guru: <span class="italic">{{ r.keterangan_guru || '-' }}</span></p>

                            <div class="mt-3 flex flex-col gap-2">
                                <select v-model="edit[r.id].status" class="input-field">
                                    <option v-for="s in STATUS_PILIHAN" :key="s[0]" :value="s[0]">{{ s[1] }}</option>
                                </select>
                                <input v-model="edit[r.id].catatan" type="text" placeholder="Catatan tatib (mis. surat sakit diterima)" class="input-field" />
                                <button v-if="berubah(r)" @click="simpan(r)" class="btn-primary">
                                    <MaterialIcon name="save" class="text-lg" />
                                    Simpan
                                </button>
                                <button type="button" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary-50 px-3 py-2 text-sm font-semibold text-primary-800" @click="panggil(r)"><MaterialIcon name="campaign" class="text-lg" /> Panggil siswa</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Desktop: tabel -->
            <div v-if="presensi.data.length" class="card hidden overflow-hidden md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50">
                            <tr>
                                <th class="w-10 px-4 py-3"></th>
                                <th class="px-4 py-3 text-left font-medium text-neutral-600">Siswa</th>
                                <th class="px-4 py-3 text-left font-medium text-neutral-600">Sesi</th>
                                <th class="px-4 py-3 text-left font-medium text-neutral-600">Keterangan guru</th>
                                <th class="px-4 py-3 text-left font-medium text-neutral-600">Verifikasi tatib</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="r in presensi.data" :key="r.id" class="align-top hover:bg-neutral-50">
                                <td class="px-4 py-3"><input type="checkbox" v-model="terpilih" :value="r.id" class="rounded border-neutral-300 text-primary-700" /></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-neutral-900">{{ r.siswa_nama }} <span v-if="r.dari_buku_tamu" class="badge bg-blue-100 text-blue-700">Buku tamu</span>
                                    <span v-if="r.sisa_hari !== null && r.sisa_hari !== undefined" class="badge" :class="r.sisa_hari <= 1 ? 'bg-red-100 text-danger' : 'bg-amber-100 text-amber-700'">{{ r.sisa_hari === 0 ? 'Hari terakhir konfirmasi' : 'Sisa ' + r.sisa_hari + ' hari' }}</span>
                                    <span v-if="r.sakit_kemarin" class="badge bg-green-100 text-green-700" title="Izin sakit berlaku 2 hari">Sakit sebelumnya: bisa dikonfirmasi Sakit</span></p>
                                    <p class="text-xs text-neutral-400">{{ r.siswa_nis }} &middot; {{ r.kelas }}</p>
                                    <span class="badge mt-1" :class="kelasStatus(r.status)">{{ labelStatus(r.status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-neutral-600">
                                    <p>{{ r.label_tanggal }}, {{ r.jam }}</p>
                                    <p class="text-xs text-neutral-400">{{ r.mata_pelajaran }} (guru: {{ r.guru }})</p>
                                </td>
                                <td class="px-4 py-3 italic text-neutral-600">{{ r.keterangan_guru || '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-2 xl:flex-row xl:items-center">
                                        <select v-model="edit[r.id].status" class="input-field xl:w-56">
                                            <option v-for="s in STATUS_PILIHAN" :key="s[0]" :value="s[0]">{{ s[1] }}</option>
                                        </select>
                                        <input v-model="edit[r.id].catatan" type="text" placeholder="Catatan tatib" class="input-field xl:w-52" />
                                        <button v-if="berubah(r)" @click="simpan(r)" class="btn-primary shrink-0" title="Simpan">
                                            <MaterialIcon name="save" class="text-lg" />
                                            Simpan
                                        </button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-primary-50 px-3 py-2 text-sm font-semibold text-primary-800 hover:bg-primary-100" title="Panggil siswa sekarang" @click="panggil(r)"><MaterialIcon name="campaign" class="text-lg" /> Panggil</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination :links="presensi.links" />
        </div>
    </AppLayout>
</template>
