<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    kegiatan: Object,
    tanggal: String,
    labelTanggal: String,
    sudahAda: Boolean,
    materi: String,
    catatan: String,
    siswa: Array,
    rekap: Array,
    pertemuan: Array,
    jumlahPertemuan: Number,
    bisaKoreksi: Boolean,
    batasHari: Number,
});

const tab = ref('presensi');
const hariIni = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const tgl = ref(props.tanggal);

const form = useForm({ tanggal: props.tanggal, materi: props.materi, catatan: props.catatan, presensi: [] });
function muat() {
    form.tanggal = props.tanggal;
    form.materi = props.materi;
    form.catatan = props.catatan;
    form.presensi = props.siswa.map((s) => ({ siswa_id: s.siswa_id, status: s.status === 'hadir' ? 'hadir' : 'tidak_masuk' }));
}
muat();
watch(() => [props.tanggal, props.siswa], muat);

function gantiTanggal() {
    router.get(route('ekstra.show', props.kegiatan.id), { tanggal: tgl.value }, { preserveState: false, preserveScroll: true });
}
function semua(status) {
    form.presensi.forEach((p) => (p.status = status));
}
function simpan() {
    form.put(route('ekstra.presensi.simpan', props.kegiatan.id), { preserveScroll: true });
}
const ringkas = computed(() => {
    const r = { hadir: 0, tidak_masuk: 0 };
    form.presensi.forEach((p) => (r[p.status === 'hadir' ? 'hadir' : 'tidak_masuk'] += 1));
    return r;
});
const STATUS_SEMUA = [['hadir', 'Hadir', 'bg-green-600'], ['tidak_masuk', 'Tidak masuk', 'bg-amber-500'], ['sakit', 'Sakit', 'bg-red-500'], ['izin', 'Izin', 'bg-blue-500'], ['alpa', 'Alpa', 'bg-neutral-800']];
const STATUS = computed(() => [['hadir', 'Hadir', 'bg-green-600'], ['tidak_masuk', 'Tidak hadir', 'bg-red-600']]);
const LABEL_FINAL = { sakit: 'Sakit', izin: 'Izin', alpa: 'Alpa' };

function hapusPertemuan(t) {
    if (confirm('Hapus presensi tanggal ini?')) router.delete(route('ekstra.presensi.hapus', [props.kegiatan.id, t]), { preserveScroll: true });
}
function bukaPertemuan(t) {
    tgl.value = t;
    gantiTanggal();
}

const TABS = [['presensi', 'Presensi', 'fact_check'], ['rekap', 'Rekap', 'leaderboard']];
</script>

<template>
    <AppLayout :title="kegiatan.nama">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <Link :href="route('ekstra.index')" class="inline-flex items-center gap-1 text-sm text-primary-700"><MaterialIcon name="arrow_back" class="text-base" /> Kembali</Link>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-neutral-900">{{ kegiatan.nama }}</h1>
                <p class="mt-1 text-sm text-neutral-500">{{ kegiatan.jenis_label }} - Pembina: {{ kegiatan.pembina.length ? kegiatan.pembina.join(', ') : '-' }}</p>
            </div>

            <div class="flex gap-1 border-b border-neutral-200">
                <button v-for="t in TABS" :key="t[0]" class="-mb-px inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium" :class="tab === t[0] ? 'border-b-2 border-primary-900 text-primary-900' : 'text-neutral-500 hover:text-neutral-700'" @click="tab = t[0]">
                    <MaterialIcon :name="t[2]" class="text-lg" /> {{ t[1] }}
                </button>
            </div>

            <!-- Presensi -->
            <div v-if="tab === 'presensi'" class="space-y-4">
                <div class="card flex flex-wrap items-end gap-3 p-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-neutral-600">Tanggal pertemuan</label>
                        <input v-model="tgl" type="date" :max="hariIni" :min="batasHari ? undefined : undefined" class="input-field" @change="gantiTanggal" />
                    </div>
                    <p class="text-sm text-neutral-600">{{ labelTanggal }} <span v-if="sudahAda" class="ml-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">sudah terisi</span></p>
                </div>
                <p v-if="form.errors.tanggal" class="text-sm text-danger">{{ form.errors.tanggal }}</p>
                <p class="text-xs text-neutral-500">Isi jurnal tiap pertemuan, lalu tandai Hadir atau Tidak hadir. Siswa yang tidak hadir langsung masuk ke akun tatib untuk diverifikasi (Sakit/Izin/Alpa).<span v-if="batasHari"> Presensi dapat diisi sampai {{ batasHari }} hari ke belakang.</span></p>

                <div v-if="!siswa.length" class="card p-8 text-center text-sm text-neutral-400">Belum ada anggota. Hubungi admin untuk menambahkan anggota.</div>
                <form v-else class="space-y-3" @submit.prevent="simpan">
                    <div class="card space-y-3 p-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-neutral-600">Materi / kegiatan latihan</label>
                            <input v-model="form.materi" type="text" maxlength="300" class="input-field w-full" placeholder="mis. Baris-berbaris, latihan soal OSN" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-neutral-600">Catatan pertemuan (opsional)</label>
                            <textarea v-model="form.catatan" rows="2" maxlength="500" class="input-field w-full"></textarea>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-neutral-500">Tandai semua:</span>
                        <button type="button" class="rounded-full bg-green-100 px-3 py-1 font-semibold text-green-800" @click="semua('hadir')">Hadir</button>
                        <span class="ml-auto text-neutral-500">Hadir {{ ringkas.hadir }} - Tidak hadir {{ ringkas.tidak_masuk }}</span>
                    </div>
                    <div v-for="(s, i) in siswa" :key="s.siswa_id" class="card space-y-2 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-medium text-neutral-900">{{ s.nama }} <span class="text-xs font-normal text-neutral-500">{{ s.nis }} - {{ s.kelas }}</span>
                                </p>
                            <p v-if="s.terkunci" class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-700">{{ LABEL_FINAL[s.status] ?? s.status }} ({{ s.dari_izin ? 'buku tamu perizinan' : 'dikonfirmasi tatib' }})</p>
                            <div v-else class="flex gap-1">
                                <button v-for="st in STATUS" :key="st[0]" type="button" class="rounded-full px-3 py-1 text-xs font-semibold" :class="form.presensi[i]?.status === st[0] ? st[2] + ' text-white' : 'bg-neutral-100 text-neutral-600'" @click="form.presensi[i].status = st[0]">{{ st[1] }}</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" :disabled="form.processing" class="btn-primary inline-flex items-center gap-1.5"><MaterialIcon name="save" class="text-lg" /> Simpan Jurnal</button>
                    </div>
                </form>
            </div>

            <!-- Rekap -->
            <div v-else class="space-y-4">
                <p class="text-sm text-neutral-500">{{ jumlahPertemuan }} pertemuan tercatat.</p>
                <div class="card overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-neutral-50 text-left text-xs uppercase text-neutral-500"><tr><th class="px-3 py-2">Siswa</th><th class="px-3 py-2">Kelas</th><th class="px-3 py-2 text-center">H</th><th class="px-3 py-2 text-center">S</th><th class="px-3 py-2 text-center">I</th><th class="px-3 py-2 text-center">A</th><th class="px-3 py-2 text-center" title="Belum dikonfirmasi tatib">?</th><th class="px-3 py-2 text-center">%</th></tr></thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="r in rekap" :key="r.siswa_id"><td class="px-3 py-2">{{ r.nama }}<span class="block text-xs text-neutral-400">{{ r.nis }}</span></td><td class="px-3 py-2">{{ r.kelas }}</td><td class="px-3 py-2 text-center">{{ r.hadir }}</td><td class="px-3 py-2 text-center">{{ r.sakit }}</td><td class="px-3 py-2 text-center">{{ r.izin }}</td><td class="px-3 py-2 text-center">{{ r.alpa }}</td><td class="px-3 py-2 text-center text-amber-700">{{ r.belum || '' }}</td><td class="px-3 py-2 text-center font-semibold">{{ r.persen ?? '-' }}<span v-if="r.persen !== null">%</span></td></tr>
                            <tr v-if="!rekap.length"><td colspan="8" class="px-3 py-6 text-center text-neutral-400">Belum ada anggota.</td></tr>
                        </tbody>
                    </table>
                </div>
                <h2 class="text-sm font-semibold text-neutral-700">Pertemuan</h2>
                <div v-for="p in pertemuan" :key="p.tanggal" class="card flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                    <div><p class="font-medium">{{ p.label }}</p><p class="text-xs text-neutral-500">{{ p.hadir }}/{{ p.total }} hadir<span v-if="p.materi"> - {{ p.materi }}</span></p></div>
                    <div class="flex gap-3"><button class="text-primary-700" @click="bukaPertemuan(p.tanggal); tab = 'presensi'">Buka</button><button v-if="bisaKoreksi" class="text-danger" @click="hapusPertemuan(p.tanggal)">Hapus</button></div>
                </div>
                <p v-if="!pertemuan.length" class="text-sm text-neutral-400">Belum ada pertemuan.</p>
            </div>
        </div>
    </AppLayout>
</template>
