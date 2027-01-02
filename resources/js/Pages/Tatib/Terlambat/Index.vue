<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cetakDaftar, cetakSlipBanyak } from '@/utils/cetak.js';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({
    terlambat: Object,
    filters: Object,
    hariIni: String,
    jamSekarang: String,
    sekolah: String,
});

const form = useForm({ siswa_id: '', tanggal: props.hariIni, jam_datang: props.jamSekarang, alasan: '' });
const ALASAN = ['Kesiangan', 'Macet / kendala transportasi', 'Sakit', 'Mengantar keluarga', 'Urusan keluarga', 'Kendaraan bermasalah'];

const terpilih = ref(null);
const cari = ref('');
const hasil = ref([]);
let timer = null;

function onCari() {
    clearTimeout(timer);
    if (cari.value.trim().length < 2) {
        hasil.value = [];
        return;
    }
    timer = setTimeout(async () => {
        try {
            const res = await window.axios.get(route('buku-tamu.siswa'), { params: { q: cari.value.trim() } });
            hasil.value = res.data;
        } catch (e) {
            hasil.value = [];
        }
    }, 250);
}

function pilih(s) {
    terpilih.value = s;
    form.siswa_id = s.id;
    cari.value = '';
    hasil.value = [];
}

function simpan() {
    form.post(route('terlambat.store'), {
        preserveScroll: true,
        onSuccess: () => {
            terpilih.value = null;
            form.reset('siswa_id', 'alasan');
        },
    });
}

const f = reactive({ tanggal: props.filters.tanggal ?? props.hariIni, cari: props.filters.cari ?? '' });
function terapkan() {
    router.get(route('terlambat.index'), { tanggal: f.tanggal, cari: f.cari || undefined }, { preserveState: true, replace: true });
}

function hapus(r) {
    if (confirm(`Hapus catatan terlambat ${r.siswa_nama}?`)) router.delete(route('terlambat.destroy', r.id), { preserveScroll: true });
}

// Cetak keterangan untuk guru mapel (banyak siswa sekaligus, 2 slip per lembar A4, berkop)
const dipilih = ref([]);
function pilihSemua() {
    dipilih.value = dipilih.value.length === props.terlambat.data.length ? [] : props.terlambat.data.map((r) => r.id);
}
function slipDari(r) {
    return {
        judul: 'KETERANGAN TERLAMBAT',
        pembuka: `Kepada Yth. Bapak/Ibu Guru${r.guru ? ' ' + r.guru : ''}${r.mapel ? ' (mapel ' + r.mapel + ')' : ''}, mohon siswa berikut diizinkan mengikuti pelajaran:`,
        baris: [['Nama', r.siswa_nama], ['NIS', r.siswa_nis], ['Kelas', r.kelas], ['Hari/tanggal', r.tanggal], ['Tiba pukul', r.jam_datang], ['Alasan', r.alasan]],
        ttd: ['Petugas Tatib, ' + (r.pencatat ?? '')],
    };
}
function cetak(r) {
    cetakSlipBanyak([slipDari(r)]);
}
function cetakTerpilih() {
    const daftar = props.terlambat.data.filter((r) => dipilih.value.includes(r.id)).map(slipDari);
    if (daftar.length) cetakSlipBanyak(daftar);
}

async function cetakDaftarIni() {
    try {
        const { data } = await window.axios.get(route('terlambat.cetak'), { params: { tanggal: f.tanggal, cari: f.cari || undefined } });
        cetakDaftar({
            judul: 'Daftar Siswa Terlambat', subjudul: data.tanggal, sekolah: props.sekolah,
            kolom: [{ k: 'siswa', t: 'Nama' }, { k: 'nis', t: 'NIS' }, { k: 'kelas', t: 'Kelas' }, { k: 'jam', t: 'Tiba' }, { k: 'alasan', t: 'Alasan' }, { k: 'guru', t: 'Guru diteruskan' }, { k: 'mapel', t: 'Mapel' }],
            baris: data.baris, ttd: ['Petugas Tatib'],
        });
    } catch (e) {
        alert('Gagal memuat data cetak.');
    }
}
</script>

<template>
    <AppLayout title="Siswa Terlambat">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Siswa Terlambat</h1>
                <p class="mt-1 text-sm text-neutral-500">Catat siswa yang datang terlambat. Keterangan otomatis diteruskan ke guru mapel yang sedang atau akan mengajar di kelasnya, dan muncul di jurnal guru.</p>
                </div>
                <button type="button" class="btn-primary inline-flex shrink-0 items-center gap-1.5" @click="cetakDaftarIni"><MaterialIcon name="print" class="text-lg" /> Cetak Daftar</button>
            </div>

            <form class="card space-y-4 p-4 md:p-5" @submit.prevent="simpan">
                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700">Siswa</label>
                    <div v-if="terpilih" class="flex items-center justify-between gap-2 rounded-lg bg-primary-50 px-3 py-2 text-sm text-primary-800">
                        <span><b>{{ terpilih.nama }}</b> <span class="text-primary-500">({{ terpilih.nis }} - {{ terpilih.kelas }})</span></span>
                        <button type="button" class="text-primary-600 hover:text-danger" @click="terpilih = null; form.siswa_id = ''"><MaterialIcon name="close" class="text-base" /></button>
                    </div>
                    <div v-else class="relative">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="cari" type="text" class="input-field w-full pl-10" placeholder="Ketik nama atau NIS siswa" @input="onCari" />
                        <div v-if="hasil.length" class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                            <button v-for="s in hasil" :key="s.id" type="button" class="flex w-full items-center justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-neutral-50" @click="pilih(s)">
                                <span class="font-medium text-neutral-900">{{ s.nama }}</span>
                                <span class="shrink-0 text-xs text-neutral-400">{{ s.nis }} - {{ s.kelas }}</span>
                            </button>
                        </div>
                    </div>
                    <p v-if="form.errors.siswa_id" class="mt-1 text-xs text-danger">{{ form.errors.siswa_id }}</p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Tanggal</label>
                        <input v-model="form.tanggal" type="date" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Jam tiba</label>
                        <input v-model="form.jam_datang" type="time" class="input-field w-full" />
                        <p v-if="form.errors.jam_datang" class="mt-1 text-xs text-danger">{{ form.errors.jam_datang }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Alasan</label>
                        <input v-model="form.alasan" list="alasan-terlambat" type="text" class="input-field w-full" placeholder="Pilih atau tulis alasan" />
                        <datalist id="alasan-terlambat"><option v-for="a in ALASAN" :key="a" :value="a" /></datalist>
                        <p v-if="form.errors.alasan" class="mt-1 text-xs text-danger">{{ form.errors.alasan }}</p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing || !form.siswa_id" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="send" class="text-lg" /> Catat &amp; Beritahu Guru
                    </button>
                </div>
            </form>

            <div class="space-y-3">
                <div class="card grid gap-2 p-3 sm:grid-cols-3">
                    <input v-model="f.tanggal" type="date" class="input-field" />
                    <input v-model="f.cari" type="text" class="input-field" placeholder="Cari nama/NIS" @keyup.enter="terapkan" />
                    <button type="button" class="btn-primary inline-flex items-center justify-center gap-1.5" @click="terapkan"><MaterialIcon name="filter_alt" class="text-lg" /> Terapkan</button>
                </div>

                <div v-if="!terlambat.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="alarm" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Tidak ada siswa terlambat pada tanggal ini.</p>
                </div>

                <div v-if="terlambat.data.length" class="flex flex-wrap items-center gap-3 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" class="rounded border-neutral-300" :checked="dipilih.length === terlambat.data.length" @change="pilihSemua" /> Pilih semua</label>
                    <button type="button" :disabled="!dipilih.length" class="btn-primary inline-flex items-center gap-1.5 disabled:opacity-50" @click="cetakTerpilih"><MaterialIcon name="print" class="text-lg" /> Cetak keterangan terpilih ({{ dipilih.length }})</button>
                </div>

                <div v-for="r in terlambat.data" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                    <input v-model="dipilih" type="checkbox" :value="r.id" class="mt-1 shrink-0 rounded border-neutral-300" />
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <p class="text-sm"><span class="font-semibold text-neutral-900">{{ r.siswa_nama }}</span> <span class="ml-1 text-xs text-neutral-400">{{ r.siswa_nis }} - {{ r.kelas }}</span>
                            <span class="badge ml-1 bg-amber-100 text-amber-700">Tiba {{ r.jam_datang }}</span></p>
                        <p class="text-sm text-neutral-700">{{ r.alasan }}</p>
                        <p v-if="r.guru" class="text-xs text-neutral-500">Diteruskan ke {{ r.guru }} - {{ r.mapel }} ({{ r.jam_mapel }})</p>
                        <p v-else class="text-xs text-neutral-400">Tidak ada pelajaran terjadwal setelah jam tiba.</p>
                        <p class="text-xs text-neutral-400">{{ r.tanggal }} - dicatat {{ r.pencatat }}</p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <button class="btn-icon" title="Cetak keterangan" @click="cetak(r)"><MaterialIcon name="print" class="text-lg" /></button>
                        <button class="btn-icon btn-icon-danger" title="Hapus" @click="hapus(r)"><MaterialIcon name="delete" class="text-lg" /></button>
                    </div>
                </div>
                <Pagination :links="terlambat.links" />
            </div>
        </div>
    </AppLayout>
</template>
