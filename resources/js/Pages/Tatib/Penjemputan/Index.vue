<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cetakDaftar, cetakSurat } from '@/utils/cetak.js';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({
    daftar: Object,
    status: String,
    menunggu: Number,
    bisaAjukan: Boolean,
    bisaKonfirmasi: Boolean,
    statusTamu: Array,
    hariIni: String,
    jamSekarang: String,
});

const form = useForm({ siswa_id: '', tanggal: props.hariIni, jam_jemput: props.jamSekarang, alasan_jenis: 'sakit', alasan: '', nama_penjemput: '', status_penjemput: 'orang_tua' });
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
    form.post(route('penjemputan.store'), {
        preserveScroll: true,
        onSuccess: () => {
            terpilih.value = null;
            form.reset('siswa_id', 'alasan', 'nama_penjemput');
        },
    });
}

const TAB = [['menunggu', 'Menunggu'], ['disetujui', 'Disetujui'], ['ditolak', 'Ditolak'], ['semua', 'Semua']];
const BADGE = { menunggu: 'bg-amber-100 text-amber-800', disetujui: 'bg-green-100 text-green-800', ditolak: 'bg-neutral-200 text-neutral-700' };
const catatan = reactive({});

function ganti(v) {
    router.get(route('penjemputan.index'), { status: v }, { preserveState: true, replace: true });
}
function putuskan(d, keputusan) {
    if (keputusan === 'tolak' && !catatan[d.id]?.trim()) return alert('Tulis alasan penolakan di kolom catatan.');
    router.patch(route('penjemputan.konfirmasi', d.id), { keputusan, catatan: catatan[d.id] || null }, { preserveScroll: true });
}
function hapus(d) {
    if (confirm('Hapus catatan penjemputan ini? Status sakit/izin di jurnal ikut dikembalikan.')) router.delete(route('penjemputan.destroy', d.id), { preserveScroll: true });
}

async function cetakDaftarIni() {
    try {
        const { data } = await window.axios.get(route('penjemputan.cetak'), { params: { status: props.status } });
        cetakDaftar({
            judul: 'Daftar Siswa Dijemput', subjudul: 'Status: ' + data.status, sekolah: 'SMA Negeri 1 Turen',
            kolom: [{ k: 'tanggal', t: 'Tanggal' }, { k: 'jam', t: 'Jam' }, { k: 'siswa', t: 'Nama' }, { k: 'kelas', t: 'Kelas' }, { k: 'alasan', t: 'Alasan' }, { k: 'penjemput', t: 'Penjemput' }, { k: 'status', t: 'Status' }, { k: 'pengonfirmasi', t: 'Dikonfirmasi' }],
            baris: data.baris, ttd: ['Petugas Tatib', 'Piket KBM'],
        });
    } catch (e) {
        alert('Gagal memuat data cetak.');
    }
}
function cetakSlip(d) {
    cetakSurat({
        judul: 'SURAT IZIN PENJEMPUTAN SISWA', sekolah: 'SMA Negeri 1 Turen',
        pembuka: 'Siswa berikut diizinkan meninggalkan sekolah karena dijemput:',
        baris: [['Nama', d.siswa_nama], ['NIS', d.siswa_nis], ['Kelas', d.kelas], ['Tanggal', d.tanggal], ['Jam dijemput', d.jam], ['Alasan', (d.alasan_jenis === 'sakit' ? 'Sakit' : 'Keperluan') + (d.alasan ? ': ' + d.alasan : '')], ['Dijemput oleh', d.penjemput], ['Status', d.status]],
        ttd: ['Piket KBM'],
    });
}
</script>

<template>
    <AppLayout title="Siswa Dijemput">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Siswa Dijemput</h1>
                <p class="mt-1 text-sm text-neutral-500">Siswa dijemput pulang (sakit atau keperluan lain): izin dicatat tatib, lalu dikonfirmasi piket KBM. Setelah disetujui, sesi pelajaran setelah jam jemput otomatis tercatat sakit/izin di jurnal guru. Siswa yang dijemput karena sakit dan besoknya belum masuk masih bisa dikonfirmasi sakit (berlaku 2 hari).</p>
                </div>
                <button type="button" class="btn-primary inline-flex shrink-0 items-center gap-1.5" @click="cetakDaftarIni"><MaterialIcon name="print" class="text-lg" /> Cetak Daftar</button>
            </div>

            <form v-if="bisaAjukan" class="card space-y-4 p-4 md:p-5" @submit.prevent="simpan">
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

                <div class="grid gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Tanggal</label>
                        <input v-model="form.tanggal" type="date" :max="hariIni" class="input-field w-full" />
                        <p v-if="form.errors.tanggal" class="mt-1 text-xs text-danger">{{ form.errors.tanggal }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Jam dijemput</label>
                        <input v-model="form.jam_jemput" type="time" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Alasan</label>
                        <select v-model="form.alasan_jenis" class="input-field w-full">
                            <option value="sakit">Sakit</option>
                            <option value="keperluan">Keperluan lain</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Status penjemput</label>
                        <select v-model="form.status_penjemput" class="input-field w-full">
                            <option v-for="s in statusTamu" :key="s.kode" :value="s.kode">{{ s.label }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Nama penjemput</label>
                        <input v-model="form.nama_penjemput" type="text" class="input-field w-full" />
                        <p v-if="form.errors.nama_penjemput" class="mt-1 text-xs text-danger">{{ form.errors.nama_penjemput }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Keterangan {{ form.alasan_jenis === 'sakit' ? '(opsional, mis. demam, pusing)' : '(wajib)' }}</label>
                        <input v-model="form.alasan" type="text" maxlength="500" class="input-field w-full" />
                        <p v-if="form.errors.alasan" class="mt-1 text-xs text-danger">{{ form.errors.alasan }}</p>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing || !form.siswa_id" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="send" class="text-lg" /> Ajukan ke Piket KBM
                    </button>
                </div>
            </form>

            <div class="flex flex-wrap gap-2">
                <button v-for="t in TAB" :key="t[0]" type="button" class="rounded-full px-4 py-1.5 text-sm font-medium" :class="status === t[0] ? 'bg-primary-600 text-white' : 'bg-neutral-100 text-neutral-600'" @click="ganti(t[0])">
                    {{ t[1] }}<span v-if="t[0] === 'menunggu' && menunggu" class="ml-1.5 rounded-full bg-white/80 px-1.5 text-xs text-amber-700">{{ menunggu }}</span>
                </button>
            </div>

            <div v-if="!daftar.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="directions_car" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada data.</p>
            </div>

            <div v-for="d in daftar.data" :key="d.id" class="card space-y-3 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-neutral-900">{{ d.siswa_nama }} <span class="text-xs font-normal text-neutral-500">{{ d.siswa_nis }} - {{ d.kelas }}</span></p>
                        <p class="text-xs text-neutral-500">{{ d.tanggal }} pukul {{ d.jam }} - dijemput {{ d.penjemput }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="BADGE[d.status]">{{ d.status }}</span>
                </div>
                <p class="text-sm text-neutral-700"><b>{{ d.alasan_jenis === 'sakit' ? 'Sakit' : 'Keperluan' }}</b><span v-if="d.alasan">: {{ d.alasan }}</span></p>
                <p class="text-xs text-neutral-500">Diajukan {{ d.pengaju ?? '-' }}<span v-if="d.pengonfirmasi"> - dikonfirmasi {{ d.pengonfirmasi }} {{ d.dikonfirmasi }}</span><span v-if="d.catatan"> - {{ d.catatan }}</span></p>

                <template v-if="d.status === 'menunggu' && bisaKonfirmasi">
                    <input v-model="catatan[d.id]" type="text" maxlength="300" placeholder="Catatan (wajib bila ditolak)" class="input-field w-full" />
                    <div class="flex gap-2">
                        <button type="button" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white" @click="putuskan(d, 'setuju')">Setujui</button>
                        <button type="button" class="rounded-lg bg-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700" @click="putuskan(d, 'tolak')">Tolak</button>
                    </div>
                </template>
                <p v-else-if="d.status === 'menunggu'" class="text-xs font-medium text-amber-700">Menunggu konfirmasi piket KBM.</p>
                <div class="flex gap-4">
                    <button v-if="d.status === 'disetujui'" type="button" class="inline-flex items-center gap-1 text-xs text-primary-700" @click="cetakSlip(d)"><MaterialIcon name="print" class="text-base" /> Cetak surat</button>
                    <button v-if="d.status !== 'ditolak' || bisaAjukan" type="button" class="text-xs text-danger" @click="hapus(d)">Hapus</button>
                </div>
            </div>

            <Pagination :links="daftar.links" />
        </div>
    </AppLayout>
</template>
