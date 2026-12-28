<script setup>
import { reactive, ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EligibleTabs from '@/Components/Eligible/EligibleTabs.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    levels: Array,
    level: String,
    data: Object,
    bisaKonfirmasi: Boolean,
    tahunAjaran: Object,
});

const cari = ref('');
const kelas = ref('');
const status = ref('');
const alasan = reactive({});
const galat = reactive({});
const buka = ref(null);

const kelasList = computed(() => [...new Set(props.data.rows.map((r) => r.kelas))]);

function statusDari(r) {
    if (!r.ikut) return 'tidak';
    if (!r.lengkap) return 'belum';
    return r.potensi ? 'potensi' : 'luar';
}
const LABEL = { tidak: 'Tidak ikut', belum: 'Nilai belum lengkap', potensi: 'Potensi eligible', luar: 'Di luar kuota' };
const WARNA = { tidak: 'bg-neutral-200 text-neutral-600', belum: 'bg-amber-100 text-amber-700', potensi: 'bg-green-100 text-green-700', luar: 'bg-blue-50 text-blue-700' };

const baris = computed(() => {
    const k = cari.value.trim().toLowerCase();
    return props.data.rows.filter(
        (r) => (!k || r.nama.toLowerCase().includes(k) || r.nis.includes(k)) && (!kelas.value || r.kelas === kelas.value) && (!status.value || statusDari(r) === status.value)
    );
});

function ganti(l) {
    router.get(route('eligible.index'), { level: l }, { preserveScroll: true });
}

function ikutkan(r) {
    router.post(route('eligible.ikut', r.id), { ikut: true }, { preserveScroll: true });
}
function tidakIkut(r) {
    router.post(route('eligible.ikut', r.id), { ikut: false, alasan: alasan[r.id] ?? '' }, {
        preserveScroll: true,
        onError: (e) => (galat[r.id] = e.alasan ?? 'Periksa isian.'),
        onSuccess: () => { galat[r.id] = ''; buka.value = null; },
    });
}
const unduh = computed(() => route('eligible.unduh', { level: props.level }));
const fmt = (v) => (v === null || v === undefined ? '-' : Number(v).toFixed(2));
</script>

<template>
    <AppLayout title="Potensi Eligible">
        <div class="mx-auto max-w-7xl space-y-4 p-4 md:p-6">
            <EligibleTabs />
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900">Potensi Eligible</h1>
                    <p class="text-sm text-neutral-500">
                        Peringkat berdasarkan rata-rata tiap semester dengan bobot.
                        <span v-if="data.scope === 'kelas'">Anda melihat siswa yang Anda ajar / wali kelasnya.</span>
                    </p>
                </div>
                <a :href="unduh" class="btn-secondary inline-flex items-center gap-1.5 text-sm"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
            </div>
            <div v-if="data.kelas_saya?.length" class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-semibold text-neutral-500">Kelas Anda:</span>
                <span v-for="k in data.kelas_saya" :key="k.nama" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-semibold" :class="k.wali ? 'bg-primary-50 text-primary-800' : 'bg-neutral-100 text-neutral-700'">
                    {{ k.nama }} <span class="font-normal opacity-70">{{ k.wali ? 'wali kelas' : 'mengajar' }}</span>
                </span>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button v-for="l in levels" :key="l" type="button" class="rounded-full border px-4 py-1.5 text-sm font-medium transition" :class="level === l ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white hover:bg-neutral-50'" @click="ganti(l)">Kelas {{ l }}</button>
            </div>

            <div v-if="!data.bobot" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Bobot semester kelas {{ level }} belum diatur{{ data.bobot_lama ? ' (jumlah semester berubah, atur ulang)' : '' }}. Admin mengaturnya di tab Impor &amp; Pengaturan; sementara itu peringkat belum dihitung.
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="card p-4"><p class="text-xs text-neutral-500">Siswa</p><p class="text-2xl font-bold">{{ data.rows.length }}</p><p class="text-xs text-neutral-400">dari {{ data.total }} di jenjang ini</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Nilai lengkap</p><p class="text-2xl font-bold">{{ data.lengkap }}</p><p class="text-xs text-neutral-400">semester 1-{{ data.semester }} terisi</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Kuota{{ data.kuota !== null ? ' (' + data.kuota + '%)' : '' }}</p><p class="text-2xl font-bold">{{ data.kuota_n }}</p><p class="text-xs text-neutral-400">{{ data.jml_potensi }} siswa potensi eligible</p></div>
                <div class="card p-4"><p class="text-xs text-neutral-500">Nilai batas</p><p class="text-2xl font-bold">{{ fmt(data.cutoff) }}</p><p class="text-xs text-neutral-400">{{ data.tidak_ikut }} siswa tidak ikut</p></div>
            </div>

            <div class="card flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-[10rem] flex-1">
                    <label class="block text-xs font-medium text-neutral-600">Cari siswa</label>
                    <input v-model="cari" class="input-field mt-1" placeholder="Nama atau NIS" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Kelas</label>
                    <select v-model="kelas" class="input-field mt-1"><option value="">Semua</option><option v-for="k in kelasList" :key="k" :value="k">{{ k }}</option></select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Status</label>
                    <select v-model="status" class="input-field mt-1">
                        <option value="">Semua</option>
                        <option v-for="(l, k) in LABEL" :key="k" :value="k">{{ l }}</option>
                    </select>
                </div>
            </div>

            <div v-if="baris.length" class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">Rank</th>
                                <th class="px-3 py-2">Nama siswa</th>
                                <th class="px-3 py-2">Kelas</th>
                                <th v-for="i in data.semester" :key="i" class="px-3 py-2 text-center">Smt {{ i }}<span v-if="data.bobot" class="block font-normal normal-case text-neutral-400">bobot {{ data.bobot[i - 1] }}</span></th>
                                <th class="px-3 py-2 text-center">Nilai eligible</th>
                                <th class="px-3 py-2 text-center">Rank kelas</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <template v-for="r in baris" :key="r.id">
                                <tr :class="r.potensi ? 'bg-green-50/50' : ''">
                                    <td class="px-3 py-2 font-semibold">{{ r.rank ?? '-' }}</td>
                                    <td class="px-3 py-2 font-medium text-neutral-900">{{ r.nama }}<span class="block text-xs font-normal text-neutral-400">{{ r.nis }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-2">{{ r.kelas }}</td>
                                    <td v-for="(v, i) in r.s" :key="i" class="px-3 py-2 text-center">{{ fmt(v) }}</td>
                                    <td class="px-3 py-2 text-center font-semibold">{{ fmt(r.nilai) }}</td>
                                    <td class="px-3 py-2 text-center">{{ r.rank_kelas ?? '-' }}</td>
                                    <td class="px-3 py-2">
                                        <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium" :class="WARNA[statusDari(r)]">{{ LABEL[statusDari(r)] }}</span>
                                        <p v-if="!r.ikut" class="mt-1 max-w-[16rem] text-xs text-neutral-500">{{ r.alasan }}<span v-if="r.oleh"> ({{ r.oleh }})</span></p>
                                        <template v-if="bisaKonfirmasi">
                                            <button v-if="r.ikut" class="mt-1 block text-xs text-danger hover:underline" @click="buka = buka === r.id ? null : r.id">Tandai tidak ikut</button>
                                            <button v-else class="mt-1 block text-xs text-primary-700 hover:underline" @click="ikutkan(r)">Ikutkan kembali</button>
                                        </template>
                                    </td>
                                </tr>
                                <tr v-if="buka === r.id">
                                    <td :colspan="data.semester + 6" class="bg-neutral-50 px-3 py-3">
                                        <div class="flex flex-wrap items-start gap-2">
                                            <input v-model="alasan[r.id]" class="input-field max-w-md flex-1" placeholder="Alasan tidak ikut (mis. tidak berminat, pindah jalur, mandiri)" />
                                            <button class="btn-primary text-sm" @click="tidakIkut(r)">Simpan</button>
                                            <button class="btn-secondary text-sm" @click="buka = null">Batal</button>
                                        </div>
                                        <p v-if="galat[r.id]" class="mt-1 text-xs text-danger">{{ galat[r.id] }}</p>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-else class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="workspace_premium" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada siswa yang cocok.</p>
            </div>

            <div v-if="data.mapel.length" class="card p-4">
                <p class="text-sm font-semibold text-neutral-800">Mapel yang dihitung</p>
                <p class="mb-2 text-xs text-neutral-500">Bahasa Jawa tidak pernah dihitung. Mapel IPA/IPS terpisah baru dihitung mulai semester 3. Ubah pengecualian di tab Impor &amp; Pengaturan.</p>
                <div class="flex flex-wrap gap-1.5">
                    <span v-for="m in data.mapel" :key="m.nama" class="rounded-full px-2.5 py-0.5 text-xs" :class="m.ikut ? 'bg-primary-50 text-primary-900' : 'bg-neutral-100 text-neutral-400 line-through'">{{ m.nama }} ({{ m.jumlah }})</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
