<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    kelasList: Array,
    kelas: [Number, String],
    semester: String,
    data: Object,
    tahunAjaran: Object,
});

function ganti(params) {
    router.get(route('gabungan.index'), { kelas: props.kelas, semester: props.semester, ...params }, { preserveScroll: true });
}
const tab = ref('gabungan');
const nf = (v) => (v === null || v === undefined ? '' : Number(v).toFixed(v % 1 ? 2 : 0));
const unduh = computed(() => route('gabungan.unduh', { kelas: props.kelas, semester: props.semester }));
const lengkap = computed(() => props.data.rows.filter((r) => (!props.data.ipa || r.ipa?.n !== null) && (!props.data.ips || r.ips?.n !== null)).length);

async function salin(teks) {
    try {
        await navigator.clipboard.writeText(teks);
    } catch (e) {
        /* abaikan */
    }
}
</script>

<template>
    <AppLayout title="Mapel Gabungan">
        <div class="mx-auto max-w-6xl space-y-4 p-4 md:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900">Mapel Gabungan IPA / IPS (Kelas X)</h1>
                    <p class="text-sm text-neutral-500">Nilai gabungan = rata-rata nilai akhir mapel anggota (dibulatkan). Deskripsi disusun otomatis dari TP dengan nilai tertinggi tiap mapel. Tidak perlu input ulang: data diambil dari Input Nilai.</p>
                    <p class="mt-1 text-xs font-medium text-primary-800">Ditampilkan: <span v-if="data.ipa">Nilai IPA (Fisika, Kimia, Biologi)</span><span v-if="data.ipa && data.ips"> dan </span><span v-if="data.ips">Nilai IPS (Sosiologi, Ekonomi, Sejarah, Geografi)</span>.</p>
                </div>
                <a :href="unduh" class="btn-secondary inline-flex items-center gap-1.5 text-sm"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
            </div>

            <div class="card flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Kelas</label>
                    <select class="input-field mt-1" :value="kelas" @change="ganti({ kelas: $event.target.value })"><option value="semua">Semua kelas</option><option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option></select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-neutral-600">Semester</label>
                    <select class="input-field mt-1" :value="semester" @change="ganti({ semester: $event.target.value })"><option value="ganjil">Ganjil</option><option value="genap">Genap</option></select>
                </div>
                <p class="ml-auto text-sm text-neutral-500">{{ lengkap }} dari {{ data.rows.length }} siswa lengkap</p>
            </div>

            <div class="flex gap-2">
                <button type="button" class="rounded-lg border px-4 py-1.5 text-sm font-medium transition" :class="tab === 'gabungan' ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'" @click="tab = 'gabungan'">Nilai gabungan</button>
                <button type="button" class="rounded-lg border px-4 py-1.5 text-sm font-medium transition" :class="tab === 'mentah' ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'" @click="tab = 'mentah'">Nilai per mapel (sebelum digabung)</button>
            </div>

            <div v-if="tab === 'mentah'" class="space-y-3">
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="rounded-full bg-primary-50 px-3 py-1 font-medium text-primary-900">{{ data.mentah.length }} siswa</span>
                    <span v-for="m in data.mapel_mentah" :key="m" class="rounded-full bg-primary-50 px-3 py-1 font-medium text-primary-900">{{ m }}: {{ data.terisi[m] }} terisi</span>
                </div>
                <div class="card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 z-10 bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                                <tr><th class="px-3 py-2">No</th><th class="px-3 py-2">Nama siswa</th><th class="px-3 py-2">Kelas</th><th v-for="m in data.mapel_mentah" :key="m" class="px-3 py-2 text-center">{{ m }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="(r, i) in data.mentah" :key="r.id" class="hover:bg-neutral-50">
                                    <td class="px-3 py-2 text-neutral-400">{{ i + 1 }}</td>
                                    <td class="px-3 py-2 font-medium text-neutral-900">{{ r.nama }}<span class="block text-xs font-normal text-neutral-400">{{ r.nis }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-2">{{ r.kelas }}</td>
                                    <td v-for="m in data.mapel_mentah" :key="m" class="px-3 py-2 text-center" :class="r.v[m] === null ? 'text-amber-500' : ''">{{ r.v[m] === null ? '-' : nf(r.v[m]) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div v-show="tab === 'gabungan'" class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-neutral-50 text-left text-xs font-semibold uppercase text-neutral-500">
                            <tr>
                                <th class="px-3 py-2">No</th>
                                <th class="px-3 py-2">Nama siswa</th>
                                <th class="px-3 py-2">Kelas</th>
                                <th v-if="data.ipa" class="px-3 py-2">IPA</th>
                                <th v-if="data.ips" class="px-3 py-2">IPS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(r, i) in data.rows" :key="r.id" class="align-top">
                                <td class="px-3 py-2 text-neutral-400">{{ i + 1 }}</td>
                                <td class="px-3 py-2 font-medium text-neutral-900">{{ r.nama }}<span class="block text-xs font-normal text-neutral-400">{{ r.nis }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2">{{ r.kelas }}</td>
                                <td v-for="(g, gi) in [data.ipa ? r.ipa : null, data.ips ? r.ips : null].filter(Boolean)" :key="gi" class="min-w-[18rem] px-3 py-2">
                                    <template v-if="g.n !== null">
                                        <p class="text-lg font-bold text-primary-900">{{ g.n }}</p>
                                        <p class="text-xs text-neutral-400">{{ g.det }}</p>
                                        <p class="mt-1 text-neutral-700">{{ g.d }}</p>
                                        <button class="mt-1 text-xs text-primary-700 hover:underline" @click="salin(g.d)">Salin deskripsi</button>
                                    </template>
                                    <p v-else class="text-xs text-amber-700">Belum lengkap: {{ g.kurang.join(', ') }} (nilai akhir atau nilai TP belum diinput)</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
