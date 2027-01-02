<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { labelStatus, kelasStatus } from '@/utils/kehadiran';

const props = defineProps({
    jadwal: Object,
    tanggal: String,
    labelTanggal: String,
    sudahAda: Boolean,
    jurnal: Object,
    siswa: Array,
    materiOptions: { type: Array, default: () => [] },
});

const form = useForm({
    tanggal: props.tanggal,
    materi_pembelajaran_id: props.jurnal.materi_pembelajaran_id ?? '',
    materi: props.jurnal.materi,
    catatan: props.jurnal.catatan,
    presensi: props.siswa.map((s) => ({
        siswa_id: s.siswa_id,
        status: s.status,
        keterangan: s.keterangan,
    })),
});

const OPSI = [
    { v: 'hadir', t: 'Hadir' },
    { v: 'tidak_masuk', t: 'Tidak Masuk' },
    { v: 'dispen', t: 'Dispen' },
];



const ringkas = computed(() => ({
    hadir: form.presensi.filter((p) => p.status === 'hadir').length,
    tidak_masuk: form.presensi.filter((p) => p.status === 'tidak_masuk').length,
    dispen: form.presensi.filter((p) => p.status === 'dispen').length,
}));

function potong(teks, n = 90) {
    return teks.length > n ? teks.slice(0, n) + '...' : teks;
}

function ubahStatus(i) {
    if (form.presensi[i].status !== 'dispen') form.presensi[i].keterangan = '';
}

function semuaHadir() {
    form.presensi.forEach((p, i) => {
        if (!props.siswa[i].terkunci && !props.siswa[i].dispensasi) {
            p.status = 'hadir';
            p.keterangan = '';
        }
    });
}

function simpan() {
    form.post(route('guru.jurnal.store', props.jadwal.id), { preserveScroll: true });
}

function galat(i, field) {
    return form.errors[`presensi.${i}.${field}`];
}

function warnaSelect(status) {
    if (status === 'tidak_masuk') return 'border-orange-300 bg-orange-50 text-orange-700';
    if (status === 'dispen') return 'border-blue-300 bg-blue-50 text-blue-700';
    return 'border-neutral-300 bg-white text-neutral-800';
}
</script>

<template>
    <AppLayout title="Isi Jurnal Mengajar">
        <div class="mx-auto max-w-5xl space-y-6 p-4 pb-28 md:p-6 md:pb-28">
            <div>
                <Link :href="route('guru.jurnal.index')" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-900 hover:underline">
                    <MaterialIcon name="arrow_back" class="text-lg" /> Kembali ke Jurnal Mengajar
                </Link>
                <h1 class="mt-4 text-2xl font-bold tracking-tight text-neutral-900">Isi Jurnal Mengajar</h1>
                <p class="mt-2 text-base text-neutral-600">
                    <span class="font-semibold text-neutral-800">{{ jadwal.kelas }}</span> &middot; {{ labelTanggal }}
                    <span class="text-neutral-400">&middot; {{ jadwal.mata_pelajaran }} &middot; {{ jadwal.jam }}<template v-if="jadwal.ruang"> &middot; {{ jadwal.ruang }}</template></span>
                </p>
            </div>

            <div class="card space-y-5 p-5 md:p-6">
                <div v-if="materiOptions.length">
                    <label class="mb-2 block text-sm font-medium text-neutral-800">Materi yang Diajarkan</label>
                    <select v-model="form.materi_pembelajaran_id" class="input-field h-12 text-base">
                        <option value="">Pilih materi...</option>
                        <option v-for="m in materiOptions" :key="m.id" :value="m.id">{{ m.urutan }}. {{ potong(m.judul) }}</option>
                    </select>
                    <p class="mt-1 text-xs text-neutral-400">Daftar materi ditulis oleh koordinator mapel.</p>
                    <p v-if="form.errors.materi_pembelajaran_id" class="mt-1 text-xs text-red-600">{{ form.errors.materi_pembelajaran_id }}</p>
                </div>
                <div v-else>
                    <label class="mb-2 block text-sm font-medium text-neutral-800">Materi yang Diajarkan</label>
                    <input v-model="form.materi" type="text" class="input-field h-12 text-base" placeholder="Ketik materi pembelajaran" />
                    <p class="mt-1 text-xs text-amber-600">Koordinator mapel belum menulis materi untuk mapel dan tingkat ini, jadi materi diketik manual.</p>
                    <p v-if="form.errors.materi" class="mt-1 text-xs text-red-600">{{ form.errors.materi }}</p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-neutral-800">Kegiatan</label>
                    <textarea v-model="form.catatan" rows="4" class="input-field text-base" placeholder="Uraikan kegiatan pembelajaran (opsional)"></textarea>
                    <p v-if="form.errors.catatan" class="mt-1 text-xs text-red-600">{{ form.errors.catatan }}</p>
                </div>
                <p v-if="form.errors.tanggal" class="text-xs text-red-600">{{ form.errors.tanggal }}</p>
            </div>

            <div class="card p-5 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xl font-bold tracking-tight text-neutral-900">Kehadiran Siswa</h2>
                    <button type="button" @click="semuaHadir" class="btn-action">
                        <MaterialIcon name="done_all" class="text-base" /> Setel semua hadir
                    </button>
                </div>
                <p class="mt-1 text-sm text-neutral-500">Siswa yang tidak masuk langsung diteruskan ke Tatib. Dispen dihitung masuk dan wajib diberi keterangan. Siswa yang sudah didispensasi guru lain otomatis berstatus dispen.</p>

                <p v-if="!siswa.length" class="mt-6 text-sm text-neutral-500">Belum ada siswa pada kelas ini.</p>

                <ul class="mt-5 space-y-3">
                    <li v-for="(s, i) in siswa" :key="s.siswa_id" class="rounded-xl border border-neutral-200 p-3 md:px-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold uppercase text-neutral-800 md:text-base">{{ s.nama }}</p>
                                <p class="text-xs text-neutral-400">{{ s.nis }}</p>
                            </div>

                            <div v-if="s.terkunci" class="shrink-0 text-right text-xs">
                                <span class="rounded-full px-2 py-0.5 font-medium" :class="kelasStatus(s.status_final)">{{ labelStatus(s.status_final) }}</span>
                                <p class="mt-1 text-neutral-400">diverifikasi tatib{{ s.catatan_tatib ? ': ' + s.catatan_tatib : '' }}</p>
                            </div>

                            <div v-else-if="s.dispensasi" class="shrink-0 text-right text-xs">
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-1 font-semibold text-blue-700"><MaterialIcon name="event_available" class="text-sm" /> Dispen</span>
                            </div>

                            <select v-else v-model="form.presensi[i].status" @change="ubahStatus(i)" class="w-36 shrink-0 rounded-lg px-3 py-2 text-sm font-medium" :class="warnaSelect(form.presensi[i].status)">
                                <option v-for="o in OPSI" :key="o.v" :value="o.v">{{ o.t }}</option>
                            </select>
                        </div>

                        <p v-if="s.terlambat" class="mt-2 flex items-start gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs text-amber-800">
                            <MaterialIcon name="alarm" class="text-sm" /> <span>Terlambat, tiba pukul <b>{{ s.terlambat.jam }}</b> - {{ s.terlambat.alasan }}. Sudah ada keterangan dari tatib; mohon diizinkan mengikuti pelajaran.</span>
                        </p>
                        <p v-if="!s.terkunci && s.dispensasi" class="mt-2 flex items-center gap-1 text-xs text-blue-700">
                            <MaterialIcon name="info" class="text-sm" /> Dispensasi otomatis: {{ s.dispensasi.alasan }}<template v-if="s.dispensasi.oleh"> (diberikan {{ s.dispensasi.oleh }})</template>
                        </p>
                        <div v-else-if="!s.terkunci && form.presensi[i].status === 'dispen'" class="mt-3">
                            <input v-model="form.presensi[i].keterangan" type="text" class="input-field" placeholder="Keterangan dispen (mis. lomba OSN, tugas sekolah)" />
                            <p v-if="galat(i, 'keterangan')" class="mt-1 text-xs text-red-600">{{ galat(i, 'keterangan') }}</p>
                        </div>
                        <p v-else-if="!s.terkunci && form.presensi[i].status === 'tidak_masuk'" class="mt-2 flex items-center gap-1 text-xs text-orange-600">
                            <MaterialIcon name="forward_to_inbox" class="text-sm" /> Diteruskan ke Tatib untuk ditetapkan (sakit, izin, atau alpa).
                        </p>
                    </li>
                </ul>
            </div>
        </div>

        <div class="sticky bottom-0 z-30 border-t border-neutral-200 bg-white/95 px-4 py-3 backdrop-blur">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3">
                <p class="text-xs text-neutral-600 md:text-sm">
                    <span class="font-semibold text-green-700">{{ ringkas.hadir }}</span> hadir &middot;
                    <span class="font-semibold text-orange-600">{{ ringkas.tidak_masuk }}</span> tidak masuk &middot;
                    <span class="font-semibold text-blue-700">{{ ringkas.dispen }}</span> dispen
                </p>
                <button type="button" @click="simpan" :disabled="form.processing" class="btn-primary">
                    <MaterialIcon name="save" class="text-lg" />
                    {{ form.processing ? 'Menyimpan...' : sudahAda ? 'Perbarui Jurnal' : 'Simpan Jurnal' }}
                </button>
            </div>
        </div>
    </AppLayout>
</template>
