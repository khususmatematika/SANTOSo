<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { KATEGORI_PELANGGARAN } from '@/utils/kehadiran';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    anak: Array,
    siswa: Object,
    tahunAjaran: Object,
    data: Object,
    bisaLapor: Boolean,
    jenisList: { type: Array, default: () => [] },
    laporan: { type: Array, default: () => [] },
});

const hariIni = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const form = useForm({ jenis_pelanggaran_id: '', tanggal: hariIni, uraian: '' });
const STATUS = { menunggu: ['Menunggu tatib', 'bg-amber-100 text-amber-800'], diterima: ['Diterima', 'bg-green-100 text-green-800'], ditolak: ['Tidak dicatat', 'bg-neutral-200 text-neutral-700'] };

function kirim() {
    form.transform((d) => ({ ...d, jenis_pelanggaran_id: d.jenis_pelanggaran_id || null }))
        .post(route('portal.pelanggaran.lapor'), { preserveScroll: true, onSuccess: () => form.reset('uraian', 'jenis_pelanggaran_id') });
}
function batal(l) {
    if (confirm('Batalkan laporan ini?')) router.delete(route('portal.pelanggaran.lapor.hapus', l.id), { preserveScroll: true });
}

function persen() {
    const b = props.data?.sp_berikutnya;
    if (!b) return 100;
    return Math.min(100, Math.round((props.data.total_poin / b.ambang) * 100));
}
</script>

<template>
    <AppLayout title="Pelanggaran">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.pelanggaran" />

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Pelanggaran</h1>
                <p class="mt-1 text-sm text-neutral-500">{{ siswa?.nama ?? '-' }} - Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}</p>
            </div>


            <div v-if="bisaLapor" class="card space-y-3 p-4 md:p-5">
                <div>
                    <h2 class="font-semibold text-neutral-900">Lapor pelanggaran sendiri</h2>
                    <p class="text-xs text-neutral-500">Pernah melanggar tata tertib? Laporkan dengan jujur. Tatib akan meninjau dan memberi tahu kamu.</p>
                </div>
                <form class="space-y-3" @submit.prevent="kirim">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Tanggal kejadian</label>
                            <input v-model="form.tanggal" type="date" :max="hariIni" class="w-full rounded-lg border-neutral-300 text-sm" />
                            <p v-if="form.errors.tanggal" class="mt-1 text-xs text-danger">{{ form.errors.tanggal }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Jenis (jika tahu)</label>
                            <select v-model="form.jenis_pelanggaran_id" class="w-full rounded-lg border-neutral-300 text-sm">
                                <option value="">Tidak tahu / lainnya</option>
                                <option v-for="j in jenisList" :key="j.id" :value="j.id">{{ j.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Ceritakan apa yang terjadi</label>
                        <textarea v-model="form.uraian" rows="3" maxlength="600" class="w-full rounded-lg border-neutral-300 text-sm" placeholder="Contoh: Saya terlambat masuk kelas karena bermain di kantin."></textarea>
                        <p v-if="form.errors.uraian" class="mt-1 text-xs text-danger">{{ form.errors.uraian }}</p>
                    </div>
                    <button type="submit" :disabled="form.processing" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Kirim laporan</button>
                </form>

                <div v-if="laporan.length" class="space-y-2 border-t border-neutral-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Laporan saya</p>
                    <div v-for="l in laporan" :key="l.id" class="flex items-start justify-between gap-2 rounded-lg bg-neutral-50 p-3 text-sm">
                        <div>
                            <p class="text-neutral-800">{{ l.uraian }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500">{{ l.tanggal }}<span v-if="l.jenis"> - {{ l.jenis }}</span><span v-if="l.catatan"> - {{ l.catatan }}</span></p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="STATUS[l.status][1]">{{ STATUS[l.status][0] }}</span>
                            <button v-if="l.status === 'menunggu'" type="button" class="text-xs text-danger" @click="batal(l)">Batalkan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="!data" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="verified" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Data belum tersedia.</p>
            </div>

            <template v-else>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="card p-4">
                        <p class="text-xs font-medium text-neutral-500">Total poin</p>
                        <p class="mt-1 text-3xl font-bold" :class="data.total_poin ? 'text-danger' : 'text-success'">{{ data.total_poin }}</p>
                        <p v-if="data.poin_prestasi" class="mt-1 text-xs text-neutral-500">
                            {{ data.poin_pelanggaran }} pelanggaran &minus; {{ data.poin_prestasi }} poin prestasi
                        </p>
                    </div>
                    <div class="card p-4">
                        <p class="text-xs font-medium text-neutral-500">Jumlah pelanggaran</p>
                        <p class="mt-1 text-3xl font-bold text-neutral-900">{{ data.jumlah }}</p>
                    </div>
                    <div class="card p-4">
                        <p class="text-xs font-medium text-neutral-500">Status SP</p>
                        <p class="mt-1 text-lg font-bold" :class="data.sp_saat_ini ? 'text-danger' : 'text-success'">
                            {{ data.sp_saat_ini ? data.sp_saat_ini.nama : 'Belum ada SP' }}
                        </p>
                        <p v-if="data.sp_saat_ini?.tindakan" class="mt-1 text-xs text-neutral-500">{{ data.sp_saat_ini.tindakan }}</p>
                    </div>
                </div>

                <div v-if="data.sp_berikutnya" class="card p-4">
                    <div class="flex justify-between text-sm font-medium text-neutral-600">
                        <span>Menuju {{ data.sp_berikutnya.nama }}</span>
                        <span class="text-neutral-900">{{ data.total_poin }} / {{ data.sp_berikutnya.ambang }} poin</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-neutral-100">
                        <div class="h-full rounded-full bg-warning" :style="{ width: persen() + '%' }" />
                    </div>
                    <p class="mt-2 text-xs text-neutral-500">Sisa {{ data.sp_berikutnya.sisa }} poin sebelum mencapai {{ data.sp_berikutnya.nama }}.</p>
                </div>

                <div v-if="!data.riwayat.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="verified" class="text-3xl text-success" />
                    <p class="text-sm text-neutral-500">Tidak ada catatan pelanggaran. Pertahankan!</p>
                </div>

                <div class="space-y-2">
                    <div v-for="r in data.riwayat" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ r.tanggal }}</p>
                            <p class="font-semibold text-neutral-900">{{ r.nama }}</p>
                            <p v-if="r.keterangan" class="mt-1 text-xs italic text-neutral-500">{{ r.keterangan }}</p>
                            <span v-if="r.kategori" class="mt-2 inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize" :class="KATEGORI_PELANGGARAN[r.kategori]">{{ r.kategori }}</span>
                        </div>
                        <span v-if="r.status_poin === 'diterapkan'" class="shrink-0 rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-danger">+{{ r.poin }}</span>
                        <span v-else-if="r.status_poin === 'menunggu'" class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Menunggu keputusan</span>
                        <span v-else class="shrink-0 rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-semibold text-neutral-600">Pembinaan</span>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
