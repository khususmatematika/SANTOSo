<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EligibleTabs from '@/Components/Eligible/EligibleTabs.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Sparkline from '@/Components/UI/Sparkline.vue';

const props = defineProps({
    levels: Array,
    level: String,
    kelasKunci: String,
    kelasOptions: Array,
    data: Object,
    tahunAjaran: Object,
});

const smt = ref('1');
const mode = ref('mapel');
const cari = ref('');
const mapelSaring = ref('');

function ganti(params) {
    router.get(route('nilai-lama.index'), { level: props.level, kelas: props.kelasKunci || undefined, ...params }, { preserveState: true, preserveScroll: true });
}

const semesters = computed(() => Array.from({ length: props.data.max }, (_, i) => i + 1));
const mapelTampil = computed(() => props.data.mapel.filter((m) => !mapelSaring.value || m.toLowerCase().includes(mapelSaring.value.toLowerCase())));
const baris = computed(() => {
    const k = cari.value.trim().toLowerCase();
    return props.data.rows.filter((r) => !k || r.nama.toLowerCase().includes(k) || r.nis.includes(k) || r.nisn.includes(k));
});

function nilai(r, m) {
    const v = r.d[m + '|' + smt.value];
    return v === undefined ? '' : Number(v).toFixed(v % 1 ? 2 : 0);
}
function nilaiS(r, m, i) {
    const v = r.d[m + '|' + i];
    return v === undefined ? '' : Number(v).toFixed(v % 1 ? 2 : 0);
}
function deret(r, m) {
    return semesters.value.map((i) => (r.d[m + '|' + i] === undefined ? null : Number(r.d[m + '|' + i])));
}
function rata(r) {
    const v = props.data.mapel.map((m) => r.d[m + '|' + smt.value]).filter((x) => x !== undefined);
    return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(2) : '';
}
function warna(v) {
    if (v === '') return '';
    return v < 70 ? 'text-red-600 font-semibold' : v < 80 ? 'text-amber-600' : '';
}
const unduh = computed(() => route('nilai-lama.unduh', { level: props.level, kelas: props.kelasKunci || undefined }));
</script>

<template>
    <AppLayout title="Nilai Semester Lalu">
        <div class="mx-auto max-w-7xl space-y-4 p-4 md:p-6">
            <EligibleTabs />
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900">Nilai Semester Lalu</h1>
                    <p class="text-sm text-neutral-500">Nilai rapor semester 1 sampai semester berjalan, sesuai impor admin. Wali kelas melihat semua mapel; guru mapel hanya mapel yang diampunya.</p>
                </div>
                <a :href="unduh" class="btn-secondary inline-flex items-center gap-1.5 text-sm"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
            </div>

            <div class="card flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Kelas (jenjang)</label>
                    <div class="mt-1 flex gap-1.5">
                        <button v-for="l in levels" :key="l" type="button" class="rounded-lg border px-3.5 py-2 text-sm font-medium transition" :class="level === l ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white hover:bg-neutral-50'" @click="ganti({ level: l, kelas: undefined })">{{ l }}</button>
                    </div>
                </div>
                <div class="min-w-[10rem]">
                    <label class="block text-xs font-medium text-neutral-600">Rombel</label>
                    <select class="input-field mt-1" :value="kelasKunci" @change="ganti({ kelas: $event.target.value || undefined })">
                        <option value="">Semua rombel</option>
                        <option v-for="k in kelasOptions" :key="k.kunci" :value="k.kunci">{{ k.nama }}{{ k.tipe === 'pilihan' ? ' (pilihan)' : '' }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Tampilan</label>
                    <select v-model="mode" class="input-field mt-1"><option value="mapel">Mapel x semua semester</option><option value="semester">Satu semester</option></select>
                </div>
                <div v-if="mode === 'semester'">
                    <label class="block text-xs font-medium text-neutral-600">Semester</label>
                    <select v-model="smt" class="input-field mt-1">
                        <option v-for="s in semesters" :key="s" :value="String(s)">Semester {{ s }}</option>
                    </select>
                </div>
                <div class="min-w-[10rem] flex-1">
                    <label class="block text-xs font-medium text-neutral-600">Cari siswa</label>
                    <input v-model="cari" class="input-field mt-1" placeholder="Nama, NIS, atau NISN" />
                </div>
                <div class="min-w-[9rem]">
                    <label class="block text-xs font-medium text-neutral-600">Cari mapel</label>
                    <input v-model="mapelSaring" class="input-field mt-1" placeholder="Nama mapel" />
                </div>
            </div>

            <div v-if="baris.length && mode === 'mapel'" class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-neutral-50 text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th rowspan="2" class="px-3 py-2 text-left">No</th>
                                <th rowspan="2" class="sticky left-0 z-10 bg-neutral-50 px-3 py-2 text-left">Nama siswa</th>
                                <th rowspan="2" class="px-3 py-2 text-left">Kelas</th>
                                <th v-for="(m, mi) in mapelTampil" :key="m" :colspan="semesters.length + 1" class="whitespace-nowrap border-l-2 border-neutral-400 px-3 py-2 text-center text-[13px] text-primary-900" :class="mi % 2 ? 'bg-primary-100' : 'bg-primary-50'">{{ m }}</th>
                            </tr>
                            <tr>
                                <template v-for="(m, mi) in mapelTampil" :key="m">
                                    <th v-for="(i, ii) in semesters" :key="i" class="px-2 py-1.5 text-center" :class="[mi % 2 ? 'bg-primary-100/60' : 'bg-primary-50/60', ii === 0 ? 'border-l-2 border-neutral-400' : '']">Smt {{ i }}</th>
                                    <th class="px-2 py-1.5 text-center" :class="mi % 2 ? 'bg-primary-100/60' : 'bg-primary-50/60'">Grafik</th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(r, n) in baris" :key="r.id" class="hover:bg-neutral-50">
                                <td class="px-3 py-2 text-neutral-400">{{ n + 1 }}</td>
                                <td class="sticky left-0 bg-white px-3 py-2 font-medium text-neutral-900">{{ r.nama }}<span class="block text-xs font-normal text-neutral-400">{{ r.nis }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2">{{ r.kelas }}</td>
                                <template v-for="(m, mi) in mapelTampil" :key="m">
                                    <td v-for="(i, ii) in semesters" :key="i" class="px-2 py-2 text-center" :class="[warna(nilaiS(r, m, i)), mi % 2 ? 'bg-primary-50/40' : '', ii === 0 ? 'border-l-2 border-neutral-400' : '']">{{ nilaiS(r, m, i) }}</td>
                                    <td class="px-2 py-1 text-center" :class="mi % 2 ? 'bg-primary-50/40' : ''"><Sparkline :values="deret(r, m)" /></td>
                                </template>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-else-if="baris.length" class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">No</th>
                                <th class="sticky left-0 z-10 bg-neutral-50 px-3 py-2">Nama siswa</th>
                                <th class="px-3 py-2">Kelas</th>
                                <th v-if="data.lihat_agama" class="px-3 py-2">Agama</th>
                                <th v-for="(m, mi) in mapelTampil" :key="m" class="whitespace-nowrap border-l border-neutral-300 px-3 py-2 text-center" :class="mi % 2 ? 'bg-primary-100' : 'bg-primary-50'">{{ m }}</th>
                                <th class="px-3 py-2 text-center">Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(r, i) in baris" :key="r.id" class="hover:bg-neutral-50">
                                <td class="px-3 py-2 text-neutral-400">{{ i + 1 }}</td>
                                <td class="sticky left-0 bg-white px-3 py-2 font-medium text-neutral-900">{{ r.nama }}<span class="block text-xs font-normal text-neutral-400">{{ r.nis }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2">{{ r.kelas }}</td>
                                <td v-if="data.lihat_agama" class="px-3 py-2">{{ r.agama }}</td>
                                <td v-for="(m, mi) in mapelTampil" :key="m" class="border-l border-neutral-200 px-3 py-2 text-center" :class="[warna(nilai(r, m)), mi % 2 ? 'bg-primary-50/40' : '']">{{ nilai(r, m) }}</td>
                                <td class="px-3 py-2 text-center font-semibold">{{ rata(r) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-else class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="history_edu" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada data untuk pilihan ini. Nilai diisi admin lewat impor leger (e-rapor atau leger lama).</p>
            </div>
        </div>
    </AppLayout>
</template>
