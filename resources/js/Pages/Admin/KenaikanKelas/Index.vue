<script setup>
import { reactive, ref, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    tahunOptions: Array,
    dari: Number,
    ke: Number,
    kelasLama: Array,
    kelasBaru: Object,
    lulusan: Object,
});

const page = usePage();
const hasil = computed(() => page.props.flash?.importResult);

const dariId = ref(props.dari);
const keId = ref(props.ke);

function muatUlang() {
    router.get(route('admin.kenaikan-kelas.index'), { dari: dariId.value, ke: keId.value }, { preserveScroll: true });
}

const LABEL_TINGKAT = { 10: 'X', 11: 'XI', 12: 'XII' };

// Pemetaan per kelas lama: tujuan ('' = lewati, 'lulus', atau id kelas baru) dan siswa yang dikecualikan.
const baris = reactive({});
const terbuka = reactive({});

function inisialisasi() {
    for (const k of Object.keys(baris)) delete baris[k];
    for (const k of props.kelasLama) {
        baris[k.kunci] = {
            tujuan: k.tipe === 'reguler' && k.tingkat === '12' ? 'lulus' : (k.saran_target ?? ''),
            kecuali: [],
        };
    }
}
inisialisasi();
watch(() => [props.dari, props.ke, props.kelasLama], () => { dariId.value = props.dari; keId.value = props.ke; inisialisasi(); });

const kelompok = computed(() => [
    { tipe: 'reguler', judul: 'Kelas Reguler', daftar: props.kelasLama.filter((k) => k.tipe === 'reguler') },
    { tipe: 'pilihan', judul: 'Kelas Pilihan (lintas minat)', daftar: props.kelasLama.filter((k) => k.tipe === 'pilihan') },
]);

function opsiTujuan(k) {
    return (props.kelasBaru[k.tipe] ?? []).filter((x) => Number(x.tingkat) === Number(k.tingkat) + 1);
}

function aktifIkut(k) {
    return k.anggota.filter((a) => a.status === 'aktif' && !baris[k.kunci].kecuali.includes(a.id));
}

function toggleSiswa(k, a) {
    const b = baris[k.kunci];
    const i = b.kecuali.indexOf(a.id);
    if (i >= 0) b.kecuali.splice(i, 1);
    else b.kecuali.push(a.id);
}

const ringkasan = computed(() => {
    let pindah = 0, lulus = 0, kelas = 0;
    for (const k of props.kelasLama) {
        const t = baris[k.kunci]?.tujuan;
        if (!t) continue;
        kelas++;
        const n = aktifIkut(k).length;
        if (t === 'lulus') lulus += n; else pindah += n;
    }
    return { pindah, lulus, kelas };
});

const sedangProses = ref(false);

function proses() {
    const r = ringkasan.value;
    if (!r.kelas) return;
    if (!confirm(`Proses kenaikan kelas?\n\n• ${r.pindah} siswa dipindahkan ke kelas baru\n• ${r.lulus} siswa ditandai lulus\n\nData tahun ajaran lama tetap tersimpan.`)) return;
    const dikirim = props.kelasLama
        .filter((k) => baris[k.kunci].tujuan)
        .map((k) => ({
            tipe: k.tipe,
            kelas_id: k.id,
            aksi: baris[k.kunci].tujuan === 'lulus' ? 'lulus' : 'pindah',
            target_id: baris[k.kunci].tujuan === 'lulus' ? null : baris[k.kunci].tujuan,
            kecuali: baris[k.kunci].kecuali,
        }));
    sedangProses.value = true;
    router.post(route('admin.kenaikan-kelas.proses'), { dari: dariId.value, ke: keId.value, baris: dikirim }, {
        preserveScroll: true,
        onFinish: () => (sedangProses.value = false),
    });
}

const sertakanOrtu = ref(true);
function nonaktifkan() {
    if (!confirm(`Nonaktifkan ${props.lulusan.akun_siswa_aktif} akun siswa lulusan${sertakanOrtu.value ? ` dan ${props.lulusan.akun_ortu_aktif} akun orang tua` : ''}?\n\nMereka tidak bisa masuk lagi, tetapi data dan riwayatnya tetap tersimpan.`)) return;
    router.post(route('admin.kenaikan-kelas.nonaktifkan-lulusan'), { sertakan_ortu: sertakanOrtu.value }, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Kenaikan Kelas">
        <div class="mx-auto max-w-6xl space-y-6 p-4 pb-0 md:p-6 md:pb-0">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Kenaikan Kelas</h1>
                <p class="mt-1 text-sm text-neutral-500">Pindahkan semua anggota kelas ke kelas baru sekaligus saat pergantian tahun ajaran.</p>
            </div>

            <div class="card border-l-4 border-l-primary-700 p-4 text-sm text-neutral-700">
                <p class="font-semibold text-neutral-900">Sebelum memulai</p>
                <ol class="mt-1 list-decimal space-y-0.5 pl-5">
                    <li>Buat dan aktifkan <b>tahun ajaran baru</b>.</li>
                    <li>Buat <b>kelas baru</b> untuk tahun ajaran baru (impor di Data Kelas Reguler dan Kelas Pilihan).</li>
                    <li>Di halaman ini, pilih kelas tujuan tiap kelas lama, kecualikan siswa yang tidak naik, lalu proses.</li>
                </ol>
                <p class="mt-2 text-xs text-neutral-500">Data tahun lama (nilai, kehadiran, pelanggaran) tidak dihapus. Siswa baru kelas X ditambahkan lewat Data Siswa dan Tambah Anggota di kelas X baru.</p>
            </div>

            <div class="card grid gap-4 p-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Dari tahun ajaran (lama)</label>
                    <select v-model="dariId" class="input-field mt-1" @change="muatUlang">
                        <option v-for="t in tahunOptions" :key="t.id" :value="t.id">{{ t.nama }}{{ t.aktif ? ' (aktif)' : '' }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Ke tahun ajaran (baru)</label>
                    <select v-model="keId" class="input-field mt-1" @change="muatUlang">
                        <option v-for="t in tahunOptions" :key="t.id" :value="t.id">{{ t.nama }}{{ t.aktif ? ' (aktif)' : '' }}</option>
                    </select>
                </div>
                <p v-if="dariId === keId" class="text-xs text-danger sm:col-span-2">Tahun ajaran lama dan baru tidak boleh sama.</p>
            </div>

            <div v-if="hasil" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ hasil.sukses }} siswa diproses.</p>
                <p v-for="(p, i) in hasil.info" :key="'i' + i" class="mt-1 text-xs text-neutral-600">{{ p }}</p>
                <ul v-if="hasil.gagal?.length" class="mt-2 list-disc pl-5 text-xs text-danger">
                    <li v-for="(p, i) in hasil.gagal" :key="'g' + i">{{ p }}</li>
                </ul>
            </div>

            <p v-if="!kelasLama.length" class="card p-8 text-center text-sm text-neutral-500">Tidak ada kelas pada tahun ajaran lama yang dipilih.</p>

            <section v-for="g in kelompok" v-show="g.daftar.length" :key="g.tipe" class="space-y-3">
                <h2 class="text-lg font-semibold text-neutral-900">{{ g.judul }}</h2>

                <div v-for="k in g.daftar" :key="k.kunci" class="card overflow-hidden">
                    <div class="flex flex-col gap-3 p-4 md:flex-row md:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-neutral-900">{{ k.nama }}</span>
                                <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">Kelas {{ LABEL_TINGKAT[k.tingkat] }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                {{ aktifIkut(k).length }} siswa ikut diproses dari {{ k.anggota.length }} anggota
                                <template v-if="k.anggota.some((a) => a.sudah_dipindah)"> &middot; <span class="text-warning">{{ k.anggota.filter((a) => a.sudah_dipindah).length }} sudah punya kelas di tahun baru</span></template>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 md:w-[26rem]">
                            <MaterialIcon name="arrow_forward" class="hidden text-neutral-400 md:block" />
                            <select v-model="baris[k.kunci].tujuan" class="input-field w-full">
                                <option value="">Jangan diproses</option>
                                <option v-if="k.tipe === 'reguler' && k.tingkat === '12'" value="lulus">Lulus (tandai siswa lulus)</option>
                                <option v-for="t in opsiTujuan(k)" :key="t.id" :value="t.id">{{ t.nama }} ({{ t.jumlah }} siswa saat ini)</option>
                            </select>
                            <button type="button" class="btn-icon shrink-0" :title="terbuka[k.kunci] ? 'Tutup daftar siswa' : 'Lihat / kecualikan siswa'" @click="terbuka[k.kunci] = !terbuka[k.kunci]">
                                <MaterialIcon :name="terbuka[k.kunci] ? 'expand_less' : 'expand_more'" />
                            </button>
                        </div>
                    </div>

                    <p v-if="k.tingkat !== '12' && !opsiTujuan(k).length" class="border-t border-neutral-100 bg-yellow-50 px-4 py-2 text-xs text-yellow-800">
                        Belum ada kelas tingkat {{ LABEL_TINGKAT[Number(k.tingkat) + 1] }} di tahun ajaran baru. Buat dulu di Data Kelas, lalu muat ulang halaman ini.
                    </p>

                    <div v-if="terbuka[k.kunci]" class="border-t border-neutral-100 bg-neutral-50 p-4">
                        <p class="mb-2 text-xs text-neutral-500">Hilangkan centang pada siswa yang <b>tidak naik</b> atau akan diatur manual.</p>
                        <div class="grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                            <label v-for="a in k.anggota" :key="a.id" class="flex items-center gap-2 rounded-md border border-neutral-200 bg-white px-3 py-1.5 text-sm" :class="a.status !== 'aktif' ? 'opacity-50' : ''">
                                <input type="checkbox" :disabled="a.status !== 'aktif'" :checked="a.status === 'aktif' && !baris[k.kunci].kecuali.includes(a.id)" class="rounded border-neutral-300 text-primary-700" @change="toggleSiswa(k, a)" />
                                <span class="min-w-0 flex-1 truncate">{{ a.nama }}</span>
                                <span class="text-xs text-neutral-400">{{ a.nis }}</span>
                                <span v-if="a.status !== 'aktif'" class="rounded bg-neutral-100 px-1.5 text-[10px] uppercase text-neutral-500">{{ a.status }}</span>
                            </label>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-semibold text-neutral-900">Akun lulusan</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Siswa berstatus lulus: <b>{{ lulusan.siswa_lulus }}</b>. Akun siswa yang masih aktif: <b>{{ lulusan.akun_siswa_aktif }}</b>.
                    Akun orang tua yang semua anaknya sudah lulus: <b>{{ lulusan.akun_ortu_aktif }}</b>.
                </p>
                <label class="mt-3 flex items-center gap-2 text-sm text-neutral-700">
                    <input v-model="sertakanOrtu" type="checkbox" class="rounded border-neutral-300 text-primary-700" />
                    Nonaktifkan juga akun orang tua yang semua anaknya sudah lulus
                </label>
                <button type="button" :disabled="!lulusan.akun_siswa_aktif && !(sertakanOrtu && lulusan.akun_ortu_aktif)" class="btn-secondary mt-3 inline-flex items-center gap-1.5 disabled:opacity-50" @click="nonaktifkan">
                    <MaterialIcon name="person_off" class="text-lg" />
                    Nonaktifkan akun lulusan
                </button>
                <p class="mt-2 text-xs text-neutral-500">Akun yang dinonaktifkan tidak bisa masuk. Data tetap ada dan dapat diaktifkan kembali lewat Data Pengguna.</p>
            </section>

            <div class="sticky bottom-0 z-30 -mx-4 border-t border-neutral-200 bg-white/95 px-4 py-3 md:-mx-6 md:px-6 shadow-[0_-4px_12px_rgba(0,0,0,0.06)] backdrop-blur">
                <div class="mx-auto flex max-w-6xl flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-neutral-700">
                        <b>{{ ringkasan.kelas }}</b> kelas dipetakan &middot; <b>{{ ringkasan.pindah }}</b> siswa dipindahkan &middot; <b>{{ ringkasan.lulus }}</b> siswa lulus
                    </p>
                    <button type="button" :disabled="!ringkasan.kelas || sedangProses || dariId === keId" class="btn-primary inline-flex items-center justify-center gap-1.5 disabled:opacity-50" @click="proses">
                        <MaterialIcon name="upgrade" class="text-lg" />
                        {{ sedangProses ? 'Memproses...' : 'Proses Kenaikan Kelas' }}
                    </button>
                </div>
            </div>
        </div>

    </AppLayout>
</template>
