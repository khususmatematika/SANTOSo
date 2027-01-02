<script setup>
import { reactive, ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import LaporanSiswaPanel from '@/Components/Tatib/LaporanSiswaPanel.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import CatatModal from '@/Components/Pelanggaran/CatatModal.vue';
import { KATEGORI_PELANGGARAN } from '@/utils/kehadiran';

const props = defineProps({
    riwayat: Object,
    rekap: Array,
    filters: Object,
    kelasList: Array,
    jenisList: Array,
    tingkatSp: Array,
    ambang: { type: Number, default: 3 },
    menunggu: { type: Number, default: 0 },
    laporan: Object,
    laporanStatus: String,
    laporanMenunggu: { type: Number, default: 0 },
});

const page = usePage();
const tabAwal = new URLSearchParams(page.url.split('?')[1] ?? '').get('tab');
const tab = ref(['rekap', 'laporan'].includes(tabAwal) ? tabAwal : 'riwayat');
const showCatat = ref(false);

const f = reactive({
    dari: props.filters.dari ?? '',
    sampai: props.filters.sampai ?? '',
    kelas: props.filters.kelas ?? '',
    jenis: props.filters.jenis ?? '',
    status: props.filters.status ?? '',
    cari: props.filters.cari ?? '',
});

function terapkan() {
    const q = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
    router.get(route('tatib.pelanggaran.index'), q, { preserveState: true, replace: true });
}

function hapus(r) {
    if (!confirm(`Hapus catatan pelanggaran ${r.siswa_nama} (${r.jenis})?`)) return;
    router.delete(route('tatib.pelanggaran.destroy', r.id), { preserveScroll: true });
}

const LABEL_STATUS = {
    pembinaan: { teks: 'Pembinaan (poin belum diterapkan)', kelas: 'bg-neutral-100 text-neutral-600' },
    menunggu: { teks: 'Menunggu konfirmasi poin', kelas: 'bg-amber-100 text-amber-700' },
    diterapkan: { teks: 'Poin diterapkan', kelas: 'bg-red-100 text-danger' },
};

function putuskan(r, keputusan) {
    const tanya = keputusan === 'terapkan'
        ? `Terapkan ${r.poin} poin untuk ${r.siswa_nama} (${r.jenis}, ke-${r.urutan_ke})?`
        : `Jangan terapkan poin untuk ${r.siswa_nama}? Pelanggaran tetap tercatat sebagai pembinaan.`;
    if (!confirm(tanya)) return;
    const catatan = window.prompt('Catatan keputusan (boleh dikosongkan):', '') ?? '';
    router.patch(route('tatib.pelanggaran.konfirmasi', r.id), { keputusan, catatan }, { preserveScroll: true });
}

function lihatMenunggu() {
    f.status = 'menunggu';
    terapkan();
}

const cariRekap = ref('');
const spFilter = ref('');
const rekapTersaring = computed(() => {
    const k = cariRekap.value.trim().toLowerCase();
    const urut = [...props.rekap].sort((a, b) => String(a.nama).toLowerCase().localeCompare(String(b.nama).toLowerCase(), 'id'));
    return urut.filter((r) => {
        if (spFilter.value === 'sp' && !r.sp) return false;
        if (spFilter.value && spFilter.value !== 'sp' && r.sp !== spFilter.value) return false;
        return !k || r.nama.toLowerCase().includes(k) || String(r.nis).includes(k) || r.kelas.toLowerCase().includes(k);
    });
});
</script>

<template>
    <AppLayout title="Pelanggaran Siswa">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Pelanggaran Siswa</h1>
                    <p class="mt-1 text-sm text-neutral-500">Semua pelanggaran tercatat. Poin baru dihitung setelah dikonfirmasi tatib; pelanggaran yang sama ke-{{ ambang }} dan seterusnya menunggu konfirmasi, sebelum itu masuk pembinaan.</p>
                </div>
                <button @click="showCatat = true" class="btn-primary inline-flex shrink-0 items-center gap-1.5">
                    <MaterialIcon name="add" class="text-lg" />
                    <span>Catat Pelanggaran</span>
                </button>
            </div>

            <div v-if="menunggu" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                <span><b>{{ menunggu }}</b> pelanggaran menunggu konfirmasi poin.</span>
                <button @click="lihatMenunggu" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Tinjau sekarang</button>
            </div>

            <div class="flex gap-1 border-b border-neutral-200">
                <button @click="tab = 'riwayat'" class="-mb-px inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium" :class="tab === 'riwayat' ? 'border-b-2 border-primary-900 text-primary-900' : 'text-neutral-500 hover:text-neutral-700'">
                    <MaterialIcon name="history" class="text-lg" />
                    Riwayat
                </button>
                <button @click="tab = 'laporan'" class="-mb-px inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium" :class="tab === 'laporan' ? 'border-b-2 border-primary-900 text-primary-900' : 'text-neutral-500 hover:text-neutral-700'">
                    <MaterialIcon name="record_voice_over" class="text-lg" />
                    Laporan Siswa
                    <span v-if="laporanMenunggu" class="rounded-full bg-amber-500 px-1.5 text-xs font-semibold text-white">{{ laporanMenunggu }}</span>
                </button>
                <button @click="tab = 'rekap'" class="-mb-px inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium" :class="tab === 'rekap' ? 'border-b-2 border-primary-900 text-primary-900' : 'text-neutral-500 hover:text-neutral-700'">
                    <MaterialIcon name="leaderboard" class="text-lg" />
                    Rekap Poin &amp; SP
                </button>
            </div>

            <LaporanSiswaPanel v-if="tab === 'laporan'" :laporan="laporan" :status="laporanStatus" :menunggu="laporanMenunggu"
                :jenis-list="jenisList.filter((j) => j.aktif).map((j) => ({ id: j.id, label: `[${j.kode}] ${j.nama} (${j.poin} poin)` }))" />

            <!-- Riwayat -->
            <div v-if="tab === 'riwayat'" class="space-y-4">
                <div class="card grid gap-2 p-3 sm:grid-cols-2 lg:grid-cols-7">
                    <input v-model="f.dari" type="date" class="input-field" />
                    <input v-model="f.sampai" type="date" class="input-field" />
                    <select v-model="f.kelas" class="input-field">
                        <option value="">Semua kelas</option>
                        <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
                    </select>
                    <select v-model="f.jenis" class="input-field">
                        <option value="">Semua jenis</option>
                        <option v-for="j in jenisList" :key="j.id" :value="j.id">{{ j.nama }}</option>
                    </select>
                    <select v-model="f.status" class="input-field">
                        <option value="">Semua status poin</option>
                        <option value="menunggu">Menunggu konfirmasi</option>
                        <option value="pembinaan">Pembinaan</option>
                        <option value="diterapkan">Poin diterapkan</option>
                    </select>
                    <input v-model="f.cari" type="text" placeholder="Cari nama/NIS" class="input-field" @keyup.enter="terapkan" />
                    <button @click="terapkan" class="btn-primary inline-flex items-center justify-center gap-1.5">
                        <MaterialIcon name="filter_alt" class="text-lg" />
                        Terapkan
                    </button>
                </div>

                <div v-if="!riwayat.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="gavel" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada catatan pelanggaran.</p>
                </div>

                <div v-else class="space-y-3">
                    <div v-for="r in riwayat.data" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="text-sm"><span class="font-semibold text-neutral-900">{{ r.siswa_nama }}</span> <span class="text-xs text-neutral-400">{{ r.siswa_nis }} - {{ r.kelas }}</span></p>
                            <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm text-neutral-700">
                                {{ r.jenis }}
                                <span v-if="r.kategori" class="badge" :class="KATEGORI_PELANGGARAN[r.kategori]">{{ r.kategori }}</span>
                            </p>
                            <p v-if="r.keterangan" class="mt-0.5 text-xs text-neutral-500">{{ r.keterangan }}</p>
                            <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-neutral-500">
                                <span class="badge bg-neutral-100 text-neutral-700">Pelanggaran ke-{{ r.urutan_ke }}</span>
                                <span class="badge" :class="LABEL_STATUS[r.status_poin]?.kelas">{{ LABEL_STATUS[r.status_poin]?.teks }}</span>
                            </p>
                            <p class="mt-1 text-xs text-neutral-400">{{ r.tanggal }} - dicatat {{ r.pencatat }}<span v-if="r.dikonfirmasi"> - diputuskan {{ r.dikonfirmasi }}</span></p>
                            <p v-if="r.catatan_konfirmasi" class="text-xs italic text-neutral-500">Catatan: {{ r.catatan_konfirmasi }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <button v-if="r.status_poin !== 'diterapkan'" @click="putuskan(r, 'terapkan')" class="rounded-lg bg-danger px-2.5 py-1 text-xs font-semibold text-white hover:opacity-90">Terapkan poin</button>
                                <button v-if="r.status_poin !== 'pembinaan'" @click="putuskan(r, 'pembinaan')" class="rounded-lg border border-neutral-300 px-2.5 py-1 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">Jangan terapkan (pembinaan)</button>
                            </div>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <p class="text-lg font-bold" :class="r.status_poin === 'diterapkan' ? 'text-danger' : 'text-neutral-400'">{{ r.status_poin === 'diterapkan' ? '+' + r.poin : r.poin }}</p>
                            <p class="text-[10px] uppercase tracking-wide text-neutral-400">{{ r.status_poin === 'diterapkan' ? 'poin' : 'poin (belum dihitung)' }}</p>
                            <button @click="hapus(r)" class="btn-icon btn-icon-danger" title="Hapus">
                                <MaterialIcon name="delete" class="text-lg" />
                            </button>
                        </div>
                    </div>
                </div>

                <Pagination :links="riwayat.links" />
            </div>

            <!-- Rekap -->
            <div v-else-if="tab === 'rekap'" class="space-y-4">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative w-full sm:max-w-xs">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="cariRekap" type="text" placeholder="Cari nama, NIS, atau kelas..." class="input-field w-full pl-10" />
                    </div>
                    <a :href="route('tatib.pelanggaran.rekap-unduh')" class="btn-primary inline-flex items-center justify-center gap-1.5 sm:ml-auto"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
                    <select v-model="spFilter" class="input-field sm:max-w-[12rem]">
                        <option value="">Semua</option>
                        <option value="sp">Sudah SP</option>
                        <option v-for="t in tingkatSp" :key="t.id" :value="t.nama">{{ t.nama }}</option>
                    </select>
                </div>

                <div v-if="!rekapTersaring.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="search_off" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Tidak ada data.</p>
                </div>

                <template v-else>
                    <div class="space-y-3 md:hidden">
                        <div v-for="r in rekapTersaring" :key="r.id" class="card p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-neutral-900">{{ r.nama }}</p>
                                    <p class="text-xs text-neutral-400">{{ r.nis }} - {{ r.kelas }}</p>
                                </div>
                                <span class="shrink-0 text-lg font-bold text-neutral-900">{{ r.total }}</span>
                            </div>
                            <div class="mt-2">
                                <span v-if="r.sp" class="badge bg-red-100 text-danger">{{ r.sp }}</span>
                                <span v-else class="text-xs text-neutral-400">Belum SP</span>
                            </div>
                        </div>
                    </div>

                    <div class="card hidden overflow-hidden md:block">
                        <table class="min-w-full divide-y divide-neutral-200 text-sm">
                            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Nama</th>
                                    <th class="px-4 py-3 text-left">Kelas</th>
                                    <th class="px-4 py-3 text-center">Total Poin</th>
                                    <th class="px-4 py-3 text-left">Status SP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="r in rekapTersaring" :key="r.id" class="hover:bg-neutral-50">
                                    <td class="px-4 py-3"><span class="font-medium text-neutral-900">{{ r.nama }}</span> <span class="text-xs text-neutral-400">{{ r.nis }}</span></td>
                                    <td class="px-4 py-3 text-neutral-600">{{ r.kelas }}</td>
                                    <td class="px-4 py-3 text-center font-semibold text-neutral-900">{{ r.total }}</td>
                                    <td class="px-4 py-3"><span v-if="r.sp" class="badge bg-red-100 text-danger">{{ r.sp }}</span><span v-else class="text-xs text-neutral-400">-</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
        </div>

        <CatatModal :show="showCatat" :kelas-list="kelasList" :jenis-list="jenisList" :ambang="ambang" @close="showCatat = false" />
    </AppLayout>
</template>
