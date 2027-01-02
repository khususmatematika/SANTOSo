<script setup>
import { reactive, ref, onMounted, onBeforeUnmount } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cetakSurat } from '@/utils/cetak.js';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({
    izin: Object,
    filters: Object,
    statusTamu: Array,
    hariIni: String,
});

const tambahHari0 = (iso) => { const d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + 1); return d.toLocaleDateString('en-CA'); };

const form = useForm({
    nama_tamu: '',
    status_tamu: 'orang_tua',
    siswa_ids: [],
    jenis: 'sakit',
    keterangan: '',
    tanggal_mulai: props.hariIni,
    tanggal_selesai: tambahHari0(props.hariIni),
});

// Siswa terpilih (untuk chip) dan pencarian
const terpilih = ref([]);
const cari = ref('');
const hasil = ref([]);
const mencari = ref(false);
let timer = null;

function onCari() {
    clearTimeout(timer);
    if (cari.value.trim().length < 2) {
        hasil.value = [];
        return;
    }
    timer = setTimeout(async () => {
        mencari.value = true;
        try {
            const res = await fetch(route('buku-tamu.siswa', { q: cari.value.trim() }), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            hasil.value = res.ok ? await res.json() : [];
        } catch (e) {
            hasil.value = [];
        } finally {
            mencari.value = false;
        }
    }, 250);
}

function pilih(s) {
    if (!terpilih.value.some((x) => x.id === s.id)) terpilih.value.push(s);
    form.siswa_ids = terpilih.value.map((x) => x.id);
    cari.value = '';
    hasil.value = [];
}

function lepas(s) {
    terpilih.value = terpilih.value.filter((x) => x.id !== s.id);
    form.siswa_ids = terpilih.value.map((x) => x.id);
}

const tambahHari = (iso, n) => {
    const d = new Date(iso + 'T00:00:00');
    d.setDate(d.getDate() + n);
    return d.toLocaleDateString('en-CA');
};

// Izin sakit berlaku 2 hari (hari ini + besok); izin biasa 1 hari. Dapat diubah manual.
function aturDurasi() {
    form.tanggal_selesai = tambahHari(form.tanggal_mulai, form.jenis === 'sakit' ? 1 : 0);
}

function ubahMulai() {
    aturDurasi();
}

function simpan() {
    form.post(route('buku-tamu.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('nama_tamu', 'keterangan');
            form.siswa_ids = [];
            form.tanggal_mulai = props.hariIni;
            aturDurasi();
            terpilih.value = [];
        },
    });
}

// Waktu kunjungan otomatis (jam saat ini)
const sekarang = ref(new Date());
let jam = null;
onMounted(() => { jam = setInterval(() => (sekarang.value = new Date()), 30000); });
onBeforeUnmount(() => clearInterval(jam));
const labelWaktu = () => sekarang.value.toLocaleString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const f = reactive({ dari: props.filters.dari ?? '', sampai: props.filters.sampai ?? '', jenis: props.filters.jenis ?? '', cari: props.filters.cari ?? '' });
function terapkan() {
    const q = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
    router.get(route('buku-tamu.index'), q, { preserveState: true, replace: true });
}

function hapus(r) {
    if (!confirm(`Hapus catatan izin ${r.siswa_nama}? Kehadiran di jurnal guru yang berasal dari catatan ini dikembalikan menjadi hadir.`)) return;
    router.delete(route('buku-tamu.destroy', r.id), { preserveScroll: true });
}

function cetakSurat1(r) {
    cetakSurat({
        judul: 'KETERANGAN ' + (r.jenis === 'sakit' ? 'SAKIT' : 'IZIN') + ' SISWA', sekolah: 'SMA Negeri 1 Turen',
        pembuka: 'Telah datang ke sekolah untuk melaporkan perizinan siswa berikut:',
        baris: [['Nama siswa', r.siswa_nama], ['NIS', r.siswa_nis], ['Kelas', r.kelas], ['Status', r.jenis === 'sakit' ? 'Sakit' : 'Izin'], ['Tanggal izin', r.satu_hari ? r.tanggal_mulai : r.tanggal_mulai + ' s.d. ' + r.tanggal_selesai], ['Keterangan', r.keterangan || '-'], ['Pelapor', r.nama_tamu + ' (' + r.status_tamu + ')'], ['Waktu kunjungan', r.waktu]],
        ttd: ['Petugas Tatib'],
    });
}

function cetakDaftarIni() {
    const q = new URLSearchParams({ format: 'xlsx' });
    ['dari', 'sampai', 'jenis', 'cari'].forEach((k) => f[k] && q.set(k, f[k]));
    window.location.href = route('buku-tamu.cetak') + '?' + q.toString();
}
</script>

<template>
    <AppLayout title="Buku Tamu Izin">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Buku Tamu Perizinan</h1>
                <p class="mt-1 text-sm text-neutral-500">Catat orang tua/wali yang melaporkan siswa sakit atau izin. Status langsung masuk ke jurnal guru dan verifikasi kehadiran pada tanggal izin.</p>
                </div>
                <button type="button" class="btn-primary inline-flex shrink-0 items-center gap-1.5" @click="cetakDaftarIni"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</button>
            </div>

            <form class="card space-y-4 p-4 md:p-5" @submit.prevent="simpan">
                <div class="flex items-center gap-2 text-xs text-neutral-500">
                    <MaterialIcon name="schedule" class="text-base" />
                    Waktu kunjungan (otomatis): <b class="text-neutral-700">{{ labelWaktu() }}</b>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Nama tamu</label>
                        <input v-model="form.nama_tamu" type="text" class="input-field w-full" placeholder="Nama orang tua/wali yang datang" />
                        <p v-if="form.errors.nama_tamu" class="mt-1 text-xs text-danger">{{ form.errors.nama_tamu }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Status tamu</label>
                        <select v-model="form.status_tamu" class="input-field w-full">
                            <option v-for="s in statusTamu" :key="s.kode" :value="s.kode">{{ s.label }}</option>
                        </select>
                        <p v-if="form.errors.status_tamu" class="mt-1 text-xs text-danger">{{ form.errors.status_tamu }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700">Siswa yang diizinkan</label>
                    <div v-if="terpilih.length" class="mb-2 flex flex-wrap gap-2">
                        <span v-for="s in terpilih" :key="s.id" class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-800">
                            {{ s.nama }} <span class="text-primary-500">({{ s.kelas }})</span>
                            <button type="button" class="ml-1 text-primary-600 hover:text-danger" @click="lepas(s)"><MaterialIcon name="close" class="text-sm" /></button>
                        </span>
                    </div>
                    <div class="relative">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="cari" type="text" class="input-field w-full pl-10" placeholder="Ketik nama atau NIS siswa (minimal 2 huruf)" @input="onCari" />
                        <div v-if="hasil.length || mencari" class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                            <p v-if="mencari" class="px-4 py-2 text-xs text-neutral-400">Mencari...</p>
                            <button v-for="s in hasil" :key="s.id" type="button" class="flex w-full items-center justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-neutral-50" @click="pilih(s)">
                                <span class="font-medium text-neutral-900">{{ s.nama }}</span>
                                <span class="shrink-0 text-xs text-neutral-400">{{ s.nis }} - {{ s.kelas }}</span>
                            </button>
                        </div>
                    </div>
                    <p v-if="form.errors.siswa_ids" class="mt-1 text-xs text-danger">{{ form.errors.siswa_ids }}</p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Jenis</label>
                        <div class="flex gap-2">
                            <button type="button" class="flex-1 rounded-lg border px-3 py-2 text-sm font-semibold" :class="form.jenis === 'sakit' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-neutral-300 text-neutral-600'" @click="form.jenis = 'sakit'; aturDurasi()">Sakit</button>
                            <button type="button" class="flex-1 rounded-lg border px-3 py-2 text-sm font-semibold" :class="form.jenis === 'izin' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-neutral-300 text-neutral-600'" @click="form.jenis = 'izin'; aturDurasi()">Izin</button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Tanggal izin (mulai)</label>
                        <input v-model="form.tanggal_mulai" type="date" class="input-field w-full" @change="ubahMulai" />
                        <p v-if="form.errors.tanggal_mulai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_mulai }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Sampai tanggal</label>
                        <input v-model="form.tanggal_selesai" type="date" :min="form.tanggal_mulai" class="input-field w-full" />
                        <p v-if="form.jenis === 'sakit'" class="mt-1 text-xs text-neutral-400">Izin sakit berlaku 2 hari.</p>
                        <p v-if="form.errors.tanggal_selesai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_selesai }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700">Keterangan <span class="font-normal text-neutral-400">{{ form.jenis === 'izin' ? '(wajib: tulis alasan izin)' : '(boleh dikosongkan, mis. demam)' }}</span></label>
                    <textarea v-model="form.keterangan" rows="2" class="input-field w-full" :placeholder="form.jenis === 'izin' ? 'Contoh: menghadiri acara keluarga di luar kota' : 'Contoh: demam, rawat inap'"></textarea>
                    <p v-if="form.errors.keterangan" class="mt-1 text-xs text-danger">{{ form.errors.keterangan }}</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="save" class="text-lg" />
                        Simpan ke Buku Tamu
                    </button>
                </div>
            </form>

            <div class="space-y-3">
                <h2 class="text-lg font-semibold text-neutral-900">Riwayat Buku Tamu</h2>
                <div class="card grid gap-2 p-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input v-model="f.dari" type="date" class="input-field" title="Dari tanggal kunjungan" />
                    <input v-model="f.sampai" type="date" class="input-field" title="Sampai tanggal kunjungan" />
                    <select v-model="f.jenis" class="input-field">
                        <option value="">Sakit &amp; izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="izin">Izin</option>
                    </select>
                    <input v-model="f.cari" type="text" class="input-field" placeholder="Cari tamu/siswa/NIS" @keyup.enter="terapkan" />
                    <button type="button" class="btn-primary inline-flex items-center justify-center gap-1.5" @click="terapkan">
                        <MaterialIcon name="filter_alt" class="text-lg" /> Terapkan
                    </button>
                </div>

                <div v-if="!izin.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="menu_book" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada catatan pada rentang ini.</p>
                </div>

                <div v-else class="space-y-3">
                    <div v-for="r in izin.data" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-sm">
                                <span class="font-semibold text-neutral-900">{{ r.siswa_nama }}</span>
                                <span class="ml-1 text-xs text-neutral-400">{{ r.siswa_nis }} - {{ r.kelas }}</span>
                                <span class="badge ml-1" :class="r.jenis === 'sakit' ? 'bg-red-100 text-danger' : 'bg-blue-100 text-blue-700'">{{ r.jenis === 'sakit' ? 'Sakit' : 'Izin' }}</span>
                            </p>
                            <p v-if="r.keterangan" class="text-sm text-neutral-700">{{ r.keterangan }}</p>
                            <p class="text-xs text-neutral-500">Tanggal izin: {{ r.satu_hari ? r.tanggal_mulai : r.tanggal_mulai + ' s.d. ' + r.tanggal_selesai }}</p>
                            <p class="text-xs text-neutral-400">Tamu: {{ r.nama_tamu }} ({{ r.status_tamu }}) - datang {{ r.waktu }} - dicatat {{ r.pencatat }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <button class="btn-icon" title="Cetak keterangan" @click="cetakSurat1(r)"><MaterialIcon name="print" class="text-lg" /></button>
                            <button class="btn-icon btn-icon-danger" title="Hapus" @click="hapus(r)"><MaterialIcon name="delete" class="text-lg" /></button>
                        </div>
                    </div>
                </div>

                <Pagination :links="izin.links" />
            </div>
        </div>
    </AppLayout>
</template>
