<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    mode: String,
    tanggal: String,
    bulan: String,
    mapel: Number,
    label: String,
    mapelOptions: Array,
    guru: Array,
    total: Object,
    semester: String,
});

const f = reactive({
    mode: props.mode,
    tanggal: props.tanggal,
    bulan: props.bulan,
    mapel: props.mapel ?? '',
});

const cari = ref('');
const terbuka = reactive({});

const MODE = [
    ['harian', 'Per Hari'],
    ['bulanan', 'Per Bulan'],
    ['semester', 'Satu Semester'],
];

function params() {
    const p = { mode: f.mode };
    if (f.mode === 'harian') p.tanggal = f.tanggal;
    if (f.mode === 'bulanan') p.bulan = f.bulan;
    if (f.mapel) p.mapel = f.mapel;
    return p;
}

function muat() {
    router.get(route('admin.rekap-kehadiran-guru.index'), params(), { preserveState: true, replace: true });
}

function pilihMode(m) {
    f.mode = m;
    muat();
}

const unduhUrl = computed(() => route('admin.rekap-kehadiran-guru.unduh', params()));

const tersaring = computed(() => props.guru.filter((g) => !cari.value || g.nama.toLowerCase().includes(cari.value.toLowerCase())));

const STATUS = {
    hadir: ['Hadir', 'bg-green-100 text-green-700'],
    sakit: ['Sakit', 'bg-red-100 text-red-700'],
    izin: ['Izin', 'bg-amber-100 text-amber-700'],
    dinas_luar: ['Dinas luar', 'bg-blue-100 text-blue-700'],
    tanpa_keterangan: ['Tanpa ket.', 'bg-neutral-200 text-neutral-700'],
    belum_jurnal: ['Belum isi jurnal', 'bg-orange-100 text-orange-700'],
};

const warnaPersen = (p) => (p >= 90 ? 'bg-green-500' : p >= 75 ? 'bg-amber-500' : 'bg-red-500');

function fmt(t) {
    const d = new Date(t + 'T00:00:00');
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>

<template>
    <AppLayout title="Rekap Kehadiran Guru">
        <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Rekap Kehadiran Guru</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ label }}</p>
                </div>
                <a :href="unduhUrl" class="btn-secondary self-start lg:self-auto"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
            </div>

            <div class="card space-y-4 p-4">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="m in MODE"
                        :key="m[0]"
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors"
                        :class="f.mode === m[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-primary-50'"
                        @click="pilihMode(m[0])"
                    >{{ m[1] }}</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-if="f.mode === 'harian'">
                        <label class="mb-1 block text-xs font-medium text-neutral-500">Tanggal</label>
                        <input v-model="f.tanggal" type="date" class="input-field" @change="muat" />
                    </div>
                    <div v-else-if="f.mode === 'bulanan'">
                        <label class="mb-1 block text-xs font-medium text-neutral-500">Bulan</label>
                        <input v-model="f.bulan" type="month" class="input-field" @change="muat" />
                    </div>
                    <div v-else>
                        <label class="mb-1 block text-xs font-medium text-neutral-500">Periode</label>
                        <p class="input-field flex items-center bg-neutral-50 text-neutral-600">Semester {{ semester }} (aktif)</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-neutral-500">Mata pelajaran</label>
                        <select v-model="f.mapel" class="input-field" @change="muat">
                            <option value="">Semua mata pelajaran</option>
                            <option v-for="m in mapelOptions" :key="m.id" :value="m.id">{{ m.nama }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-neutral-500">Cari guru</label>
                        <input v-model="cari" type="search" class="input-field" placeholder="Nama guru..." />
                    </div>
                </div>
            </div>

            <div v-if="total" class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-7">
                <div class="card p-3 lg:col-span-1">
                    <p class="text-2xl font-bold leading-none text-neutral-900">{{ total.persen }}%</p>
                    <p class="mt-1 text-xs text-neutral-500">Kehadiran ({{ total.hadir }}/{{ total.sesi }} sesi)</p>
                </div>
                <div v-for="(v, k) in STATUS" :key="k" class="card p-3">
                    <p class="text-2xl font-bold leading-none text-neutral-900">{{ total[k] }}</p>
                    <p class="mt-1 text-xs text-neutral-500">{{ v[0] }}</p>
                </div>
            </div>

            <p v-if="!guru.length" class="card py-12 text-center text-sm text-neutral-500">Tidak ada sesi mengajar pada periode dan filter ini.</p>

            <div v-else class="space-y-3">
                <article v-for="g in tersaring" :key="g.guru_id" class="card overflow-hidden">
                    <button type="button" class="flex w-full flex-col gap-3 p-4 text-left sm:flex-row sm:items-center" @click="terbuka[g.guru_id] = !terbuka[g.guru_id]">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-neutral-900">{{ g.nama }}</p>
                            <div class="mt-1 flex flex-wrap gap-1.5 text-xs">
                                <span v-for="(v, k) in STATUS" v-show="g[k] > 0" :key="k" class="rounded-full px-2 py-0.5 font-semibold" :class="v[1]">{{ v[0] }} {{ g[k] }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 sm:w-64">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full" :class="warnaPersen(g.persen)" :style="{ width: g.persen + '%' }" /></div>
                            <span class="w-20 text-right text-sm font-bold text-neutral-900">{{ g.persen }}% <span class="text-xs font-normal text-neutral-400">{{ g.hadir }}/{{ g.sesi }}</span></span>
                            <MaterialIcon :name="terbuka[g.guru_id] ? 'expand_less' : 'expand_more'" class="text-neutral-400" />
                        </div>
                    </button>

                    <div v-if="terbuka[g.guru_id]" class="border-t border-neutral-100 bg-neutral-50/60 px-4 py-3">
                        <template v-if="mode === 'harian'">
                            <ul class="space-y-1.5">
                                <li v-for="(s, i) in g.detail_sesi" :key="i" class="flex items-center gap-3 text-sm">
                                    <span class="w-24 shrink-0 text-xs font-semibold text-primary-900">{{ s.jam }}</span>
                                    <span class="min-w-0 flex-1 truncate"><b>{{ s.kelas }}</b> <span class="text-neutral-500">{{ s.mata_pelajaran }}</span></span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold" :class="STATUS[s.status][1]">{{ STATUS[s.status][0] }}</span>
                                </li>
                            </ul>
                        </template>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[34rem] text-sm">
                                <thead class="text-xs text-neutral-500">
                                    <tr><th class="py-1 text-left font-medium">Mata pelajaran</th><th class="py-1 text-left font-medium">Kelas</th><th class="py-1 text-center font-medium">Sesi</th><th class="py-1 text-center font-medium">Hadir</th><th class="py-1 text-center font-medium">Sakit</th><th class="py-1 text-center font-medium">Izin</th><th class="py-1 text-center font-medium">DL</th><th class="py-1 text-center font-medium">TK</th><th class="py-1 text-center font-medium">Blm jurnal</th><th class="py-1 text-right font-medium">%</th></tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100">
                                    <tr v-for="(r, i) in g.rincian" :key="i">
                                        <td class="py-1.5 font-medium text-neutral-800">{{ r.mata_pelajaran }}</td>
                                        <td class="py-1.5">{{ r.kelas }}</td>
                                        <td class="py-1.5 text-center">{{ r.sesi }}</td>
                                        <td class="py-1.5 text-center text-green-700">{{ r.hadir }}</td>
                                        <td class="py-1.5 text-center">{{ r.sakit }}</td>
                                        <td class="py-1.5 text-center">{{ r.izin }}</td>
                                        <td class="py-1.5 text-center">{{ r.dinas_luar }}</td>
                                        <td class="py-1.5 text-center">{{ r.tanpa_keterangan }}</td>
                                        <td class="py-1.5 text-center text-orange-600">{{ r.belum_jurnal }}</td>
                                        <td class="py-1.5 text-right font-semibold">{{ r.persen }}%</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p class="mt-2 text-xs text-neutral-400">DL = dinas luar, TK = tanpa keterangan.</p>
                        </div>
                    </div>
                </article>
                <p v-if="!tersaring.length" class="py-6 text-center text-sm text-neutral-400">Guru tidak ditemukan.</p>
            </div>

            <p class="text-xs text-neutral-400">Hadir = jurnal mengajar terisi pada sesi tersebut. Sesi tanpa jurnal dihitung sakit/izin/dinas luar bila ada catatan piket atau tugas pengganti, selain itu "belum isi jurnal". Hari libur sekolah belum dikecualikan; hanya sesi sampai hari ini yang dihitung.</p>
        </div>
    </AppLayout>
</template>
