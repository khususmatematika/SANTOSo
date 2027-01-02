<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import GrafikGaris from '@/Components/UI/GrafikGaris.vue';
import { waLink, waTampil } from '@/utils/wa';

const props = defineProps({
    profil: Object,
    daftar: Array,
    semua: Boolean,
});

const WARNA = ['#00288e', '#e11d48', '#059669', '#d97706', '#7c3aed', '#0891b2', '#be185d', '#65a30d'];

const q = ref('');
const hasil = ref([]);
let timer = null;

function cari() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        if (q.value.trim().length < 2) return (hasil.value = []);
        const r = await fetch(route('profil-siswa.cari', { q: q.value }), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        hasil.value = await r.json();
    }, 250);
}
function buka(id) {
    hasil.value = [];
    q.value = '';
    router.get(route('profil-siswa.index'), { siswa: id }, { preserveScroll: false });
}

const labels = computed(() => (props.profil ? Array.from({ length: props.profil.maks }, (_, i) => 'Smt ' + (i + 1)) : []));
const serieRata = computed(() => (props.profil ? [{ nama: 'Rata-rata semester', warna: '#00288e', values: labels.value.map((_, i) => props.profil.rata[i + 1] ?? null) }] : []));

function nilaiDeret(d) {
    return labels.value.map((_, i) => (d && d[i + 1] !== undefined ? Number(d[i + 1]) : null));
}
// Satu grafik kecil per mapel: garis siswa (biru) dan rata-rata jenjang (abu-abu putus-putus).
const kartuMapel = computed(() =>
    props.profil
        ? props.profil.mapel.map((m) => {
              const sis = nilaiDeret(m.d);
              const jen = nilaiDeret(m.j);
              let idx = -1;
              sis.forEach((v, i) => {
                  if (v !== null && jen[i] !== null) idx = i;
              });
              const selisih = idx >= 0 ? Math.round((sis[idx] - jen[idx]) * 10) / 10 : null;
              return {
                  nama: m.nama,
                  selisih,
                  series: [
                      { nama: 'Rata-rata jenjang', warna: '#9ca3af', putus: true, values: jen },
                      { nama: 'Nilai siswa', warna: '#4f46e5', values: sis },
                  ],
              };
          })
        : []
);
const fmtSel = (v) => (v > 0 ? '+' : v < 0 ? '-' : '') + Math.abs(v).toFixed(1).replace('.', ',');

const rataTerakhir = computed(() => {
    const v = Object.values(props.profil?.rata ?? {}).filter((x) => x !== null);
    return v.length ? v[v.length - 1] : null;
});
const tren = computed(() => {
    const v = Object.values(props.profil?.rata ?? {}).filter((x) => x !== null);
    return v.length >= 2 ? Math.round((v[v.length - 1] - v[0]) * 100) / 100 : null;
});

function sel(m, i) {
    const v = m.d[i];
    return v === undefined ? '' : Number(v).toFixed(v % 1 ? 2 : 0);
}
function arah(m, i) {
    const a = m.d[i];
    const b = m.d[i - 1];
    if (a === undefined || b === undefined) return '';
    return a > b ? 'naik' : a < b ? 'turun' : '';
}
const fmt = (v) => (v === null || v === undefined ? '-' : Number(v).toFixed(2));
</script>

<template>
    <AppLayout title="Profil Siswa">
        <div class="mx-auto max-w-6xl space-y-4 p-4 md:p-6">
            <div>
                <h1 class="text-xl font-bold text-neutral-900">Profil Siswa</h1>
                <p class="text-sm text-neutral-500">Capaian nilai tiap semester beserta grafik, posisi potensi eligible, dan prestasi.</p>
            </div>

            <div class="card space-y-3 p-4">
                <div v-if="semua" class="relative max-w-md">
                    <label class="block text-xs font-medium text-neutral-600">Cari siswa</label>
                    <input v-model="q" class="input-field mt-1" placeholder="Nama, NIS, atau NISN" @input="cari" />
                    <ul v-if="hasil.length" class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-neutral-200 bg-white shadow-card-hover">
                        <li v-for="s in hasil" :key="s.id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-neutral-50" @click="buka(s.id)">{{ s.nama }} <span class="text-xs text-neutral-400">{{ s.kelas }} &middot; {{ s.nis }}</span></button></li>
                    </ul>
                </div>
                <div v-else>
                    <label class="block text-xs font-medium text-neutral-600">Siswa kelas perwalian</label>
                    <select class="input-field mt-1 max-w-md" :value="profil?.siswa.id ?? ''" @change="$event.target.value && buka($event.target.value)">
                        <option value="">Pilih siswa</option>
                        <option v-for="s in daftar" :key="s.id" :value="s.id">{{ s.kelas }} - {{ s.nama }}</option>
                    </select>
                </div>
            </div>

            <div v-if="!profil" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="person_search" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Pilih siswa untuk melihat profilnya.</p>
            </div>

            <template v-else>
                <div class="card p-4">
                    <h2 class="text-lg font-bold text-neutral-900">{{ profil.siswa.nama }}</h2>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-neutral-100 px-2.5 py-1">{{ profil.siswa.kelas ?? 'Tanpa kelas' }}</span>
                        <span class="rounded-full bg-neutral-100 px-2.5 py-1">NIS {{ profil.siswa.nis }}</span>
                        <span class="rounded-full bg-neutral-100 px-2.5 py-1">NISN {{ profil.siswa.nisn }}</span>
                        <span v-if="profil.siswa.agama" class="rounded-full bg-neutral-100 px-2.5 py-1">{{ profil.siswa.agama }}</span>
                        <a v-if="profil.siswa.no_whatsapp" :href="waLink(profil.siswa.no_whatsapp)" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 font-medium text-green-700 hover:bg-green-100"><MaterialIcon name="chat" class="text-sm" /> WA {{ waTampil(profil.siswa.no_whatsapp) }}</a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <div class="card p-4"><p class="text-xs text-neutral-500">Rata-rata semester terakhir</p><p class="text-2xl font-bold">{{ fmt(rataTerakhir) }}</p>
                        <p v-if="tren !== null" class="text-xs" :class="tren >= 0 ? 'text-green-600' : 'text-red-600'">{{ tren >= 0 ? 'naik ' : 'turun ' }}{{ Math.abs(tren) }} sejak semester 1</p></div>
                    <div class="card p-4"><p class="text-xs text-neutral-500">Nilai eligible (rapor)</p><p class="text-2xl font-bold">{{ fmt(profil.eligible?.nilai) }}</p>
                        <p class="text-xs text-neutral-400">{{ profil.eligible?.rank ? 'peringkat ' + profil.eligible.rank + ' dari ' + profil.eligible.dari : (profil.eligible?.ikut === false ? 'tidak ikut' : 'nilai belum lengkap') }}</p></div>
                    <div class="card p-4"><p class="text-xs text-neutral-500">Skor prestasi</p><p class="text-2xl font-bold">{{ profil.prestasi.skor }}</p><p class="text-xs text-neutral-400">{{ profil.prestasi.jumlah }} sertifikat sah</p></div>
                    <div class="card p-4"><p class="text-xs text-neutral-500">Status</p>
                        <p class="mt-1 text-sm font-semibold" :class="(profil.eligible?.pakai_prestasi ? profil.eligible?.potensi_final : profil.eligible?.potensi) ? 'text-green-700' : 'text-neutral-700'">{{ (profil.eligible?.pakai_prestasi ? profil.eligible?.potensi_final : profil.eligible?.potensi) ? 'Potensi eligible' : 'Belum masuk kuota' }}</p>
                        <p v-if="profil.eligible?.pakai_prestasi" class="text-xs text-neutral-400">nilai akhir {{ fmt(profil.eligible.final) }} (peringkat {{ profil.eligible.rank_final ?? '-' }})</p></div>
                </div>

                <div class="card p-4">
                    <p class="mb-1 text-sm font-semibold text-neutral-800">Grafik rata-rata nilai per semester</p>
                    <GrafikGaris v-if="profil.mapel.length" :labels="labels" :series="serieRata" tampil-nilai />
                    <p v-else class="py-6 text-center text-sm text-neutral-400">Belum ada nilai lama untuk siswa ini. Admin dapat mengimpornya di menu Nilai Lama &amp; Eligible.</p>
                </div>

                <div v-if="profil.mapel.length" class="space-y-2">
                    <div>
                        <p class="text-sm font-semibold text-neutral-800">Grafik per mapel</p>
                        <p class="text-xs text-neutral-500">Garis biru = nilai siswa, garis abu-abu putus-putus = rata-rata jenjang. Angka di kanan atas = selisih pada semester terakhir.</p>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div v-for="k in kartuMapel" :key="k.nama" class="card p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-neutral-900">{{ k.nama }}</p>
                                <span v-if="k.selisih !== null" class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="k.selisih >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'">{{ fmtSel(k.selisih) }}</span>
                            </div>
                            <GrafikGaris :labels="labels" :series="k.series" :lebar="360" :tinggi="190" tampil-nilai />
                        </div>
                    </div>
                </div>

                <div v-if="profil.mapel.length" class="card overflow-hidden">
                    <div class="overflow-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                <tr><th class="px-3 py-2">Mapel</th><th v-for="i in profil.maks" :key="i" class="px-3 py-2 text-center">Smt {{ i }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="m in profil.mapel" :key="m.nama">
                                    <td class="px-3 py-2 font-medium text-neutral-800">{{ m.nama }}</td>
                                    <td v-for="i in profil.maks" :key="i" class="px-3 py-2 text-center" :class="arah(m, i) === 'naik' ? 'text-green-700' : arah(m, i) === 'turun' ? 'text-red-600' : ''">{{ sel(m, i) }}<span v-if="arah(m, i) === 'naik'"> &uarr;</span><span v-else-if="arah(m, i) === 'turun'"> &darr;</span></td>
                                </tr>
                                <tr class="bg-neutral-50 font-semibold">
                                    <td class="px-3 py-2">Rata-rata (aturan eligible)</td>
                                    <td v-for="i in profil.maks" :key="i" class="px-3 py-2 text-center">{{ fmt(profil.rata[i]) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card p-4">
                    <p class="text-sm font-semibold text-neutral-800">Prestasi (sertifikat terverifikasi)</p>
                    <ul v-if="profil.prestasi.daftar.length" class="mt-2 divide-y divide-neutral-100 text-sm">
                        <li v-for="(p, i) in profil.prestasi.daftar" :key="i" class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span><b>{{ p.nama }}</b> <span class="text-neutral-500">&middot; {{ p.tingkat }} &middot; {{ p.peringkat }} &middot; {{ p.bidang }} &middot; {{ p.tanggal }}</span></span>
                            <span class="rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-900">+{{ p.poin }} poin</span>
                        </li>
                    </ul>
                    <p v-else class="mt-2 text-sm text-neutral-400">Belum ada prestasi terverifikasi.</p>
                </div>

                <div class="card p-4">
                    <p class="text-sm font-semibold text-neutral-800">Proses semester berjalan <span class="font-normal text-neutral-500">({{ profil.semester_berjalan }}, dari Input Nilai; tidak ikut eligible)</span></p>
                    <div v-if="profil.berjalan.length" class="mt-2 overflow-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-xs uppercase text-neutral-500"><tr><th class="py-1 pr-3">Mapel</th><th class="px-3 text-center">Ujian akhir</th><th class="px-3 text-center">Nilai akhir</th><th class="px-3">Status</th></tr></thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="b in profil.berjalan" :key="b.mapel"><td class="py-1.5 pr-3">{{ b.mapel }}</td><td class="px-3 text-center">{{ fmt(b.ujian) }}</td><td class="px-3 text-center font-semibold">{{ fmt(b.akhir) }}</td><td class="px-3 text-xs text-neutral-500">{{ b.status === 'lengkap' ? 'Lengkap' : 'Proses' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="mt-2 text-sm text-neutral-400">Belum ada nilai yang diinput guru pada semester ini.</p>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
