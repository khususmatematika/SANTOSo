<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({
    laporan: Object,
    status: String,
    jenisList: Array,
    menunggu: Number,
});

const TAB = [
    { v: 'menunggu', t: 'Menunggu' },
    { v: 'diterima', t: 'Diterima' },
    { v: 'ditolak', t: 'Ditolak' },
    { v: 'semua', t: 'Semua' },
];
const BADGE = { menunggu: 'bg-amber-100 text-amber-800', diterima: 'bg-green-100 text-green-800', ditolak: 'bg-neutral-200 text-neutral-700' };

const pilihan = reactive({});
const catatan = reactive({});

function ganti(v) {
    router.get(route('tatib.laporan.index'), { status: v }, { preserveState: true, replace: true });
}
function terima(l) {
    const jenis = pilihan[l.id] ?? l.jenis_id;
    if (!jenis) return alert('Pilih jenis pelanggaran dulu.');
    router.post(route('tatib.laporan.terima', l.id), { jenis_pelanggaran_id: jenis, catatan: catatan[l.id] || null }, { preserveScroll: true });
}
function tolak(l) {
    if (!catatan[l.id]?.trim()) return alert('Tulis alasan penolakan di kolom catatan.');
    router.post(route('tatib.laporan.tolak', l.id), { catatan: catatan[l.id] }, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Laporan Siswa">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Laporan Pelanggaran dari Siswa</h1>
                <p class="mt-1 text-sm text-neutral-500">Siswa melaporkan sendiri lewat HP. Pilih jenis pelanggarannya lalu terima (jadi catatan pelanggaran) atau tolak.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button v-for="t in TAB" :key="t.v" type="button" class="rounded-full px-4 py-1.5 text-sm font-medium"
                    :class="status === t.v ? 'bg-primary-600 text-white' : 'bg-neutral-100 text-neutral-600'" @click="ganti(t.v)">
                    {{ t.t }}<span v-if="t.v === 'menunggu' && menunggu" class="ml-1.5 rounded-full bg-white/80 px-1.5 text-xs text-amber-700">{{ menunggu }}</span>
                </button>
            </div>

            <div v-if="!laporan.data.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="inbox" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada laporan.</p>
            </div>

            <div v-for="l in laporan.data" :key="l.id" class="card space-y-3 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-neutral-900">{{ l.siswa_nama }} <span class="text-xs font-normal text-neutral-500">{{ l.siswa_nis }} - {{ l.kelas }}</span></p>
                        <p class="text-xs text-neutral-500">Kejadian {{ l.tanggal }} - dikirim {{ l.dikirim }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="BADGE[l.status]">{{ l.status }}</span>
                </div>
                <p class="rounded-lg bg-neutral-50 p-3 text-sm text-neutral-700">{{ l.uraian }}</p>
                <p v-if="l.jenis" class="text-xs text-neutral-500">Jenis: <b>{{ l.jenis }}</b><span v-if="l.poin"> ({{ l.poin }} poin)</span></p>

                <template v-if="l.status === 'menunggu'">
                    <select v-model="pilihan[l.id]" class="w-full rounded-lg border-neutral-300 text-sm">
                        <option :value="undefined" disabled>Pilih jenis pelanggaran...</option>
                        <option v-for="j in jenisList" :key="j.id" :value="j.id">{{ j.label }}</option>
                    </select>
                    <input v-model="catatan[l.id]" type="text" maxlength="300" placeholder="Catatan (wajib bila ditolak)" class="w-full rounded-lg border-neutral-300 text-sm" />
                    <div class="flex gap-2">
                        <button type="button" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white" @click="terima(l)">Terima</button>
                        <button type="button" class="rounded-lg bg-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700" @click="tolak(l)">Tolak</button>
                    </div>
                </template>
                <p v-else class="text-xs text-neutral-500">Ditinjau {{ l.peninjau ?? '-' }} {{ l.ditinjau }}<span v-if="l.catatan"> - {{ l.catatan }}</span></p>
            </div>

            <Pagination :links="laporan.links" />
        </div>
    </AppLayout>
</template>
