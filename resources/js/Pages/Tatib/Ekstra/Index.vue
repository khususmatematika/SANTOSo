<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({ data: Object, filters: Object, kegiatanList: Array, belum: Number, batasHari: Number });

const f = reactive({ status: props.filters.status ?? 'belum', kegiatan: props.filters.kegiatan ?? '', dari: props.filters.dari ?? '', sampai: props.filters.sampai ?? '', cari: props.filters.cari ?? '' });
function terapkan() {
    router.get(route('tatib.ekstra.index'), { status: f.status, kegiatan: f.kegiatan || undefined, dari: f.dari || undefined, sampai: f.sampai || undefined, cari: f.cari || undefined }, { preserveState: true, replace: true });
}
const catatan = reactive({});
function panggil(r) {
    router.post(route('panggilan.cepat'), { siswa_id: r.siswa_id, alasan: 'Konfirmasi kehadiran ' + r.kegiatan }, { preserveScroll: true });
}
const urlRekap = () => route('tatib.ekstra.rekap-unduh', { kegiatan: f.kegiatan || undefined, dari: f.dari || undefined, sampai: f.sampai || undefined });
function putuskan(r, status) {
    router.patch(route('tatib.ekstra.konfirmasi', r.id), { status, catatan_tatib: catatan[r.id] || null }, { preserveScroll: true });
}
const BADGE = { tidak_masuk: ['Belum dikonfirmasi', 'bg-amber-100 text-amber-800'], sakit: ['Sakit', 'bg-red-100 text-red-800'], izin: ['Izin', 'bg-blue-100 text-blue-800'], alpa: ['Alpa', 'bg-neutral-800 text-white'] };
</script>

<template>
    <AppLayout title="Konfirmasi Ekstra & BI">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Konfirmasi Kehadiran Ekstra &amp; BI</h1>
                    <a :href="urlRekap()" class="btn-primary inline-flex shrink-0 items-center gap-1.5"><MaterialIcon name="download" class="text-lg" /> Rekap Kehadiran (Excel)</a>
                </div>
                <p class="mt-1 text-sm text-neutral-500">Siswa yang ditandai tidak masuk oleh pembina (Pramuka, ekstrakurikuler, latihan BI). Konfirmasi menjadi Sakit, Izin, atau Alpa. Yang tidak dikonfirmasi lebih dari {{ batasHari }} hari otomatis menjadi alpa.</p>
            </div>

            <div v-if="belum" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"><b>{{ belum }}</b> ketidakhadiran menunggu konfirmasi.</div>

            <div class="card grid gap-2 p-3 sm:grid-cols-2 lg:grid-cols-6">
                <select v-model="f.status" class="input-field"><option value="belum">Belum dikonfirmasi</option><option value="semua">Semua</option></select>
                <select v-model="f.kegiatan" class="input-field"><option value="">Semua kegiatan</option><option v-for="k in kegiatanList" :key="k.id" :value="k.id">{{ k.nama }}</option></select>
                <input v-model="f.dari" type="date" class="input-field" />
                <input v-model="f.sampai" type="date" class="input-field" />
                <input v-model="f.cari" type="text" class="input-field" placeholder="Cari nama/NIS" @keyup.enter="terapkan" />
                <button type="button" class="btn-primary inline-flex items-center justify-center gap-1.5" @click="terapkan"><MaterialIcon name="filter_alt" class="text-lg" /> Terapkan</button>
            </div>

            <div v-if="!data.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="verified" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada data.</p>
            </div>

            <div v-for="r in data.data" :key="r.id" class="card space-y-3 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-neutral-900">{{ r.siswa_nama }} <span class="text-xs font-normal text-neutral-500">{{ r.siswa_nis }} - {{ r.kelas }}</span></p>
                        <p class="text-xs text-neutral-500">{{ r.kegiatan }} - {{ r.tanggal }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="r.sisa_hari !== null" class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs text-neutral-600">Sisa {{ r.sisa_hari }} hari</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="BADGE[r.status]?.[1]">{{ BADGE[r.status]?.[0] ?? r.status }}</span>
                    </div>
                </div>
                <p v-if="r.keterangan" class="text-sm text-neutral-700">Keterangan pembina: {{ r.keterangan }}</p>
                <p v-if="r.catatan_tatib" class="text-xs text-neutral-500">Catatan tatib: {{ r.catatan_tatib }}</p>
                <div class="flex flex-wrap items-center gap-2">
                    <input v-model="catatan[r.id]" type="text" maxlength="255" placeholder="Catatan (opsional)" class="input-field min-w-0 flex-1 text-sm" />
                    <button type="button" class="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white" @click="putuskan(r, 'sakit')">Sakit</button>
                    <button type="button" class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white" @click="putuskan(r, 'izin')">Izin</button>
                    <button type="button" class="rounded-lg bg-neutral-800 px-3 py-1.5 text-sm font-semibold text-white" @click="putuskan(r, 'alpa')">Alpa</button>
                    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-primary-50 px-3 py-1.5 text-sm font-semibold text-primary-800 hover:bg-primary-100" title="Panggil siswa sekarang" @click="panggil(r)"><MaterialIcon name="campaign" class="text-lg" /> Panggil</button>
                    <button v-if="r.status !== 'tidak_masuk'" type="button" class="rounded-lg bg-neutral-100 px-3 py-1.5 text-sm text-neutral-700" @click="putuskan(r, 'tidak_masuk')">Batalkan</button>
                </div>
            </div>
            <Pagination :links="data.links" />
        </div>
    </AppLayout>
</template>
