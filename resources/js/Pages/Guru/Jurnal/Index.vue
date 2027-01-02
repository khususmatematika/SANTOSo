<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    tanggal: String,
    labelTanggal: String,
    adalahHariIni: Boolean,
    jadwalTanggal: Array,
    belumTerisi: Array,
    rekap: Array,
    filters: Object,
    kelasOptions: Array,
    batasHari: Number,
    tahunAjaranAktif: Object,
});

function hariIni() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

const tgl = ref(props.tanggal);
const bulan = ref(props.filters.bulan);
const kelas = ref(props.filters.kelas ?? '');

function muat() {
    router.get(
        route('guru.jurnal.index'),
        { date: tgl.value || undefined, bulan: bulan.value || undefined, kelas: kelas.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

watch([tgl, bulan, kelas], muat);

const urlCetak = () => route('guru.jurnal.cetak', { bulan: bulan.value, kelas: kelas.value || undefined });
const urlIsi = (jadwalId, tanggal) => route('guru.jurnal.form', { jadwal: jadwalId, tanggal });
</script>

<template>
    <AppLayout title="Jurnal Mengajar">
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Jurnal Mengajar</h1>
                <p class="mt-1 text-sm text-neutral-500">Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }} &middot; pengisian maksimal {{ batasHari }} hari ke belakang.</p>
            </div>

            <div v-if="belumTerisi.length" class="flex flex-col gap-2 rounded-xl border border-orange-200 bg-orange-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-2 text-sm font-medium text-orange-800">
                    <MaterialIcon name="warning" class="text-xl" />
                    {{ belumTerisi.length }} jurnal belum diisi dalam {{ batasHari }} hari terakhir.
                </p>
                <Link :href="urlIsi(belumTerisi[0].jadwal_id, belumTerisi[0].tanggal)" class="btn-action self-start bg-white sm:self-auto">
                    Isi yang tertua: {{ belumTerisi[0].kelas }} ({{ belumTerisi[0].label_tanggal }})
                </Link>
            </div>

            <section class="card p-5 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold tracking-tight text-neutral-900">Jadwal Mengajar</h2>
                        <p class="text-sm text-neutral-500">{{ labelTanggal }}</p>
                    </div>
                    <label class="flex items-center gap-2">
                        <MaterialIcon name="calendar_month" class="text-xl text-primary-900" />
                        <input v-model="tgl" type="date" :max="hariIni()" class="input-field w-auto" />
                    </label>
                </div>

                <div class="mt-5 space-y-3">
                    <p v-if="!jadwalTanggal.length" class="rounded-xl bg-neutral-50 py-8 text-center text-sm text-neutral-500">Tidak ada jadwal mengajar pada tanggal ini.</p>

                    <div v-for="j in jadwalTanggal" :key="j.jadwal_id" class="flex items-center gap-4 rounded-xl border border-neutral-200 p-4 transition-colors hover:border-primary-200 hover:bg-primary-50/40">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-neutral-700">
                            <MaterialIcon :name="j.terisi ? 'task_alt' : 'schedule'" class="text-2xl" :class="j.terisi ? 'text-success' : ''" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-lg font-bold leading-tight text-neutral-900">{{ j.kelas }}</p>
                            <p class="text-sm text-neutral-500">{{ j.jam }} &middot; {{ j.mata_pelajaran }}<template v-if="j.ruang"> &middot; {{ j.ruang }}</template></p>
                        </div>
                        <span v-if="j.kegiatan" class="badge max-w-[45%] shrink bg-amber-100 text-amber-800">Kegiatan: {{ j.kegiatan }}</span>
                        <span v-else-if="j.terisi" class="badge hidden bg-green-50 text-success sm:inline-flex">Sudah diisi</span>
                        <Link v-if="j.bisa_diisi" :href="urlIsi(j.jadwal_id, tanggal)" class="btn-action shrink-0">
                            {{ j.terisi ? 'Ubah Jurnal' : 'Isi Jurnal' }} <MaterialIcon name="arrow_right_alt" class="text-base" />
                        </Link>
                        <span v-else-if="j.kegiatan" class="shrink-0 text-xs text-amber-700">Tidak perlu diisi</span>
                        <span v-else class="shrink-0 text-xs text-neutral-400">Di luar batas isi</span>
                    </div>
                </div>
            </section>

            <section class="card p-5 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-neutral-900">Rekap Jurnal</h2>
                    <a :href="urlCetak()" target="_blank" class="btn-primary">
                        <MaterialIcon name="print" class="text-lg" /> {{ kelas ? 'Cetak Kelas Ini' : 'Cetak Semua Kelas' }}
                    </a>
                </div>

                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <select v-model="kelas" class="input-field flex-1">
                        <option value="">Semua Kelas</option>
                        <option v-for="k in kelasOptions" :key="k.id" :value="k.id">{{ k.label }}</option>
                    </select>
                    <input v-model="bulan" type="month" class="input-field sm:w-48" />
                </div>

                <div class="mt-4 hidden overflow-hidden rounded-xl border border-neutral-200 md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3">Materi</th>
                                <th class="px-4 py-3 text-center">H / TM / D</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="r in rekap" :key="r.id ?? `k${r.jadwal_id}-${r.tanggal}`" class="hover:bg-neutral-50" :class="r.kegiatan ? 'bg-amber-50/50' : ''">
                                <td class="whitespace-nowrap px-4 py-3 text-neutral-700">{{ r.label_tanggal }}<span class="block text-xs text-neutral-400">{{ r.jam }}</span></td>
                                <td class="px-4 py-3 font-semibold text-neutral-900">{{ r.kelas }}<span class="block text-xs font-normal text-neutral-400">{{ r.mata_pelajaran }}</span></td>
                                <td class="max-w-md px-4 py-3 text-neutral-700"><span class="line-clamp-2">{{ r.materi }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span v-if="r.kegiatan" class="badge bg-amber-100 text-amber-800">Kegiatan</span>
                                    <template v-else><span class="font-semibold text-green-700">{{ r.hadir }}</span> /
                                    <span class="font-semibold text-orange-600">{{ r.tidak_masuk }}</span> /
                                    <span class="font-semibold text-blue-700">{{ r.dispen }}</span></template>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Link v-if="r.bisa_diubah" :href="urlIsi(r.jadwal_id, r.tanggal)" class="btn-icon btn-icon-edit" title="Ubah jurnal"><MaterialIcon name="edit" class="text-lg" /></Link>
                                </td>
                            </tr>
                            <tr v-if="!rekap.length">
                                <td colspan="5" class="px-4 py-10 text-center text-neutral-400">Belum ada jurnal pada filter ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 space-y-3 md:hidden">
                    <p v-if="!rekap.length" class="py-8 text-center text-sm text-neutral-400">Belum ada jurnal pada filter ini.</p>
                    <div v-for="r in rekap" :key="r.id ?? `k${r.jadwal_id}-${r.tanggal}`" class="rounded-xl border p-3" :class="r.kegiatan ? 'border-amber-200 bg-amber-50/50' : 'border-neutral-200'">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs text-neutral-500">{{ r.label_tanggal }} &middot; {{ r.jam }}</p>
                                <p class="font-bold text-neutral-900">{{ r.kelas }} <span class="text-sm font-normal text-neutral-500">{{ r.mata_pelajaran }}</span></p>
                            </div>
                            <Link v-if="r.bisa_diubah" :href="urlIsi(r.jadwal_id, r.tanggal)" class="btn-icon btn-icon-edit" title="Ubah jurnal"><MaterialIcon name="edit" class="text-lg" /></Link>
                        </div>
                        <p class="mt-2 text-sm text-neutral-700">{{ r.materi }}</p>
                        <p v-if="!r.kegiatan" class="mt-2 text-xs text-neutral-500">Hadir <b class="text-green-700">{{ r.hadir }}</b> &middot; Tidak masuk <b class="text-orange-600">{{ r.tidak_masuk }}</b> &middot; Dispen <b class="text-blue-700">{{ r.dispen }}</b></p>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
