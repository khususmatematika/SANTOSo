<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EligibleTabs from '@/Components/Eligible/EligibleTabs.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    level: String,
    levels: Array,
    data: Object,
    tingkat: Object,
    kategori: Object,
    bidang: Object,
    tahunAjaran: Object,
});

const p = props.data.pengaturan;
const form = useForm({
    aktif: !!p.aktif,
    bobot_rapor: p.bobot_rapor,
    bobot_prestasi: p.bobot_prestasi,
    skor_maks: p.skor_maks,
    bidang: [...p.bidang],
    matriks: JSON.parse(JSON.stringify(p.matriks)),
});

function simpan() {
    form.put(route('eligible-prestasi.simpan'), { preserveScroll: true });
}
function cabut(s) {
    const alasan = window.prompt('Alasan mencabut "' + s.nama + '" dari perhitungan eligible (misal: sertifikat tidak valid):');
    if (alasan && alasan.trim()) {
        router.post(route('eligible-prestasi.cabut', s.id), { catatan: alasan.trim() }, { preserveScroll: true });
    }
}

function pulihkan(s) {
    router.post(route('eligible-prestasi.pulihkan', s.id), {}, { preserveScroll: true });
}

function ganti(l) {
    router.get(route('eligible-prestasi.index'), { level: l }, { preserveScroll: true });
}
function toggleBidang(k) {
    const i = form.bidang.indexOf(k);
    if (i >= 0) form.bidang.splice(i, 1);
    else form.bidang.push(k);
}

const persenRapor = computed(() => {
    const t = Number(form.bobot_rapor) + Number(form.bobot_prestasi);
    return t > 0 ? Math.round((Number(form.bobot_rapor) / t) * 100) : 0;
});

const cari = ref('');
const hanyaPrestasi = ref(false);
const buka = ref({});
const rows = computed(() => {
    const q = cari.value.trim().toLowerCase();
    return props.data.rows.filter((r) => (!q || (r.nama + ' ' + r.kelas + ' ' + (r.nis ?? '')).toLowerCase().includes(q)) && (!hanyaPrestasi.value || r.prestasi.daftar.length > 0));
});
const fmt = (v) => (v === null || v === undefined ? '-' : Number(v).toFixed(2));
</script>

<template>
    <AppLayout title="Eligible + Prestasi">
        <div class="mx-auto max-w-7xl space-y-4 p-4 md:p-6">
            <EligibleTabs />
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900">Eligible + Prestasi</h1>
                    <p class="text-sm text-neutral-500">Potensi eligible dari nilai rapor (nilai lama hasil impor admin) ditambah skor sertifikat prestasi yang sudah diverifikasi wali kelas.</p>
                </div>
                <a :href="route('eligible-prestasi.unduh', { level })" class="btn-secondary inline-flex items-center gap-1.5"><MaterialIcon name="download" class="text-base" /> Unduh Excel</a>
            </div>

            <form class="card space-y-4 p-4" @submit.prevent="simpan">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-neutral-800">Pengaturan bobot</p>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                        <input v-model="form.aktif" type="checkbox" class="h-4 w-4 rounded border-neutral-300" />
                        <span :class="form.aktif ? 'font-semibold text-green-700' : 'text-neutral-600'">Gunakan prestasi dalam penentuan eligible</span>
                    </label>
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    <div><label class="block text-xs font-medium text-neutral-600">Bobot nilai rapor</label><input v-model="form.bobot_rapor" type="number" min="0" max="100" step="0.5" class="input-field mt-1" /></div>
                    <div><label class="block text-xs font-medium text-neutral-600">Bobot sertifikat prestasi</label><input v-model="form.bobot_prestasi" type="number" min="0" max="100" step="0.5" class="input-field mt-1" /></div>
                    <div><label class="block text-xs font-medium text-neutral-600">Skor prestasi maksimum</label><input v-model="form.skor_maks" type="number" min="1" max="1000" class="input-field mt-1" /></div>
                </div>
                <p class="text-xs text-neutral-500">Nilai akhir = (bobot rapor x nilai rapor + bobot prestasi x skor prestasi) / total bobot. Komposisi saat ini {{ persenRapor }}% rapor : {{ 100 - persenRapor }}% prestasi. Jumlah poin sertifikat siswa dibatasi pada skor maksimum (skala 0-100 agar sebanding dengan nilai rapor).</p>

                <div>
                    <p class="mb-1 text-xs font-medium text-neutral-600">Bidang prestasi yang dihitung</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="(nm, k) in bidang" :key="k" type="button" class="rounded-full border px-3 py-1 text-xs transition" :class="form.bidang.includes(k) ? 'border-primary-900 bg-primary-50 text-primary-900' : 'border-neutral-200 text-neutral-500 hover:bg-neutral-50'" @click="toggleBidang(k)">{{ nm }}</button>
                    </div>
                </div>

                <div>
                    <p class="mb-1 text-xs font-medium text-neutral-600">Poin per sertifikat (tingkat x peringkat)</p>
                    <div class="overflow-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                <tr><th class="px-3 py-2">Tingkat</th><th v-for="(nm, k) in kategori" :key="k" class="px-2 py-2 text-center">{{ nm }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="(nt, t) in tingkat" :key="t">
                                    <td class="px-3 py-1.5 font-medium">{{ nt }}</td>
                                    <td v-for="(nk, k) in kategori" :key="k" class="px-2 py-1"><input v-model="form.matriks[t][k]" type="number" min="0" max="1000" step="0.5" class="input-field w-20 text-center" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-1 text-xs text-neutral-400">Peringkat dibaca dari isian bebas siswa (mis. &quot;Juara 1&quot;, &quot;Medali Perak&quot;, &quot;Harapan 2&quot;, &quot;Finalis&quot;). Isian yang tidak dikenali dihitung sebagai peserta.</p>
                </div>

                <div v-if="Object.keys(form.errors).length" class="rounded-lg bg-red-50 p-3 text-xs text-red-700"><p v-for="(e, k) in form.errors" :key="k">{{ e }}</p></div>
                <div class="flex justify-end"><button type="submit" class="btn-primary" :disabled="form.processing">Simpan pengaturan</button></div>
            </form>

            <div class="flex flex-wrap gap-2">
                <button v-for="l in levels" :key="l" type="button" class="rounded-lg border px-4 py-1.5 text-sm font-medium transition" :class="l === level ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'" @click="ganti(l)">Kelas {{ l }}</button>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="card p-4"><p class="text-xs text-neutral-500">Jumlah siswa</p><p class="text-2xl font-bold">{{ data.total }}</p><p class="text-xs text-neutral-400">{{ data.tidak_ikut }} tidak ikut, {{ data.lengkap }} nilai lengkap</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Kuota ({{ data.kuota }}%)</p><p class="text-2xl font-bold">{{ data.kuota_n }}</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Potensi (tanpa prestasi)</p><p class="text-2xl font-bold">{{ data.jml_potensi }}</p><p class="text-xs text-neutral-400">batas {{ fmt(data.cutoff) }}</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Potensi {{ data.pengaturan.aktif ? '(dengan prestasi)' : '(prestasi nonaktif)' }}</p><p class="text-2xl font-bold" :class="data.pengaturan.aktif ? 'text-primary-900' : ''">{{ data.jml_potensi_final }}</p><p class="text-xs text-neutral-400">batas {{ fmt(data.cutoff_final) }}</p></div>
            </div>

            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-neutral-100 p-3">
                    <input v-model="cari" class="input-field max-w-xs" placeholder="Cari nama atau kelas" />
                    <label class="inline-flex items-center gap-2 text-sm text-neutral-600"><input v-model="hanyaPrestasi" type="checkbox" class="h-4 w-4 rounded border-neutral-300" /> Hanya yang punya prestasi</label>
                    <span class="ml-auto text-xs text-neutral-400">{{ rows.length }} siswa &middot; TA {{ tahunAjaran?.nama ?? '' }}</span>
                </div>
                <div class="overflow-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">Peringkat</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Kelas</th>
                                <th class="px-3 py-2 text-right">Rapor</th><th class="px-3 py-2 text-center">Rank rapor</th>
                                <th class="px-3 py-2 text-center">Sertifikat</th><th class="px-3 py-2 text-right">Skor</th>
                                <th class="px-3 py-2 text-right">Akhir</th><th class="px-3 py-2 text-center">Selisih</th><th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="r in rows" :key="r.id">
                                <tr class="border-t border-neutral-100" :class="r.potensi_final ? 'bg-green-50/50' : ''">
                                    <td class="px-3 py-2 font-semibold">{{ r.rank_final ?? '-' }}</td>
                                    <td class="px-3 py-2"><a :href="route('profil-siswa.index', { siswa: r.id })" class="font-medium text-primary-900 hover:underline">{{ r.nama }}</a></td>
                                    <td class="px-3 py-2">{{ r.kelas }}</td>
                                    <td class="px-3 py-2 text-right">{{ fmt(r.nilai) }}</td>
                                    <td class="px-3 py-2 text-center">{{ r.rank ?? '-' }}</td>
                                    <td class="px-3 py-2 text-center"><button v-if="r.prestasi.daftar.length" type="button" class="inline-flex items-center gap-0.5 rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-900" @click="buka[r.id] = !buka[r.id]">{{ r.prestasi.jumlah }} <MaterialIcon :name="buka[r.id] ? 'expand_less' : 'expand_more'" class="text-sm" /></button><span v-else class="text-neutral-300">0</span></td>
                                    <td class="px-3 py-2 text-right">{{ r.prestasi.skor }}</td>
                                    <td class="px-3 py-2 text-right font-semibold">{{ fmt(r.final) }}</td>
                                    <td class="px-3 py-2 text-center text-xs font-semibold"><span v-if="r.selisih > 0" class="text-green-600">&uarr; {{ r.selisih }}</span><span v-else-if="r.selisih < 0" class="text-red-600">&darr; {{ Math.abs(r.selisih) }}</span><span v-else class="text-neutral-300">-</span></td>
                                    <td class="px-3 py-2 text-xs">
                                        <span v-if="!r.ikut" class="text-neutral-500">Tidak ikut<template v-if="r.alasan"> ({{ r.alasan }})</template></span>
                                        <span v-else-if="!r.lengkap" class="text-amber-600">Nilai belum lengkap</span>
                                        <span v-else-if="r.potensi_final" class="font-semibold text-green-700">Potensi eligible</span>
                                        <span v-else class="text-neutral-500">-</span>
                                    </td>
                                </tr>
                                <tr v-if="buka[r.id]" class="bg-neutral-50">
                                    <td colspan="10" class="px-3 py-2">
                                        <ul class="space-y-1 text-xs text-neutral-700">
                                            <li v-for="(s, i) in r.prestasi.daftar" :key="i" class="flex flex-wrap items-center justify-between gap-2" :class="s.dicabut ? 'text-neutral-400 line-through decoration-neutral-300' : ''"><span><b>{{ s.nama }}</b> &middot; {{ s.tingkat }} &middot; {{ s.peringkat }} ({{ s.kategori }}) &middot; {{ s.bidang }} &middot; {{ s.tanggal }}<span v-if="s.dicabut && s.catatan_cabut" class="no-underline"> &middot; alasan: {{ s.catatan_cabut }}</span></span><span class="flex items-center gap-2"><span class="font-semibold text-primary-900">+{{ s.poin }}</span><button v-if="!s.dicabut" type="button" class="rounded-full border border-red-200 px-2 py-0.5 text-xs text-red-700 hover:bg-red-50" @click="cabut(s)">Cabut</button><button v-else type="button" class="rounded-full border border-neutral-300 px-2 py-0.5 text-xs text-neutral-600 hover:bg-neutral-100" @click="pulihkan(s)">Pulihkan</button></span></li>
                                        </ul>
                                    </td>
                                </tr>
                            </template>
                            <tr v-if="!rows.length"><td colspan="10" class="px-3 py-8 text-center text-neutral-400">Tidak ada data.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
