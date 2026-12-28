<script setup>
import { ref, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    kelasList: Array,
    kelas: Object,
    rows: Array,
    filters: Object,
    tahunAjaran: Object,
    modeWali: Boolean,
});

const kelasId = ref(props.filters.kelas ?? '');
const semester = ref(props.filters.semester);
const pencarian = ref('');

const unduhUrl = computed(() => route('rekap.kelas.unduh', { kelas: kelasId.value, semester: semester.value }));

function terapkan() {
    router.get(route('rekap.kelas'), { kelas: kelasId.value, semester: semester.value }, { preserveScroll: true, preserveState: true });
}

const tersaring = computed(() => {
    const urut = [...props.rows].sort((a, b) => a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' }));
    if (!pencarian.value.trim()) return urut;
    const kata = pencarian.value.toLowerCase();
    return urut.filter((r) => r.nama.toLowerCase().includes(kata) || r.nis.includes(kata));
});

const ringkas = computed(() => {
    const t = { siswa: props.rows.length, sp: 0, poin: 0, alpa: 0 };
    props.rows.forEach((r) => {
        if (r.pelanggaran.sp) t.sp++;
        t.poin += r.pelanggaran.poin;
        t.alpa += r.hadir.alpa;
    });
    return t;
});

function warnaPersen(p) {
    if (p === null) return 'text-neutral-400';
    if (p >= 90) return 'text-success';
    if (p >= 75) return 'text-warning';
    return 'text-danger';
}
</script>

<template>
    <AppLayout :title="modeWali ? 'Kelas Saya' : 'Rekap Kelas'">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">{{ modeWali ? 'Kelas Saya (Wali Kelas)' : 'Rekap Kehadiran & Pelanggaran' }}</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}<span v-if="kelas?.wali"> - Wali kelas: {{ kelas.wali }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select v-model="kelasId" class="input-field w-auto" @change="terapkan">
                        <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
                    </select>
                    <select v-model="semester" class="input-field w-auto" @change="terapkan">
                        <option value="ganjil">Semester ganjil</option>
                        <option value="genap">Semester genap</option>
                        <option value="semua">Satu tahun</option>
                    </select>
                    <a v-if="kelas" :href="unduhUrl" class="btn-secondary"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
                </div>
            </div>

            <div v-if="!kelas" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="groups" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada kelas untuk ditampilkan.</p>
            </div>

            <template v-else>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Jumlah siswa</p><p class="mt-1 text-2xl font-bold text-neutral-900">{{ ringkas.siswa }}</p></div>
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Total alpa</p><p class="mt-1 text-2xl font-bold text-danger">{{ ringkas.alpa }}</p></div>
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Total poin pelanggaran</p><p class="mt-1 text-2xl font-bold text-warning">{{ ringkas.poin }}</p></div>
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Siswa kena SP</p><p class="mt-1 text-2xl font-bold text-danger">{{ ringkas.sp }}</p></div>
                </div>

                <div class="card overflow-hidden">
                    <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                        <div class="relative max-w-md">
                            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                            <input v-model="pencarian" type="text" placeholder="Cari nama atau NIS..." class="input-field pl-10" />
                        </div>
                    </div>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-neutral-200 bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                    <th class="w-12 px-3 py-3">No</th>
                                    <th class="px-3 py-3">Nama</th>
                                    <th class="px-2 py-3 text-center">Hadir</th>
                                    <th class="px-2 py-3 text-center">Dispen</th>
                                    <th class="px-2 py-3 text-center">Sakit</th>
                                    <th class="px-2 py-3 text-center">Izin</th>
                                    <th class="px-2 py-3 text-center">Alpa</th>
                                    <th class="px-2 py-3 text-center">Proses</th>
                                    <th class="px-2 py-3 text-center">% Hadir</th>
                                    <th class="px-2 py-3 text-center">Poin</th>
                                    <th class="px-3 py-3">SP</th>
                                    <th class="px-3 py-3 text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="(r, i) in tersaring" :key="r.id" class="transition-colors hover:bg-neutral-50">
                                    <td class="px-3 py-3 text-neutral-500">{{ i + 1 }}</td>
                                    <td class="px-3 py-3"><p class="font-medium text-neutral-800">{{ r.nama }}</p><p class="text-xs text-neutral-400">{{ r.nis }}</p></td>
                                    <td class="px-2 py-3 text-center">{{ r.hadir.hadir }}</td>
                                    <td class="px-2 py-3 text-center">{{ r.hadir.dispen }}</td>
                                    <td class="px-2 py-3 text-center">{{ r.hadir.sakit }}</td>
                                    <td class="px-2 py-3 text-center">{{ r.hadir.izin }}</td>
                                    <td class="px-2 py-3 text-center font-semibold" :class="r.hadir.alpa ? 'text-danger' : ''">{{ r.hadir.alpa }}</td>
                                    <td class="px-2 py-3 text-center text-orange-600">{{ r.hadir.tidak_masuk }}</td>
                                    <td class="px-2 py-3 text-center font-semibold" :class="warnaPersen(r.hadir.persen)">{{ r.hadir.persen !== null ? r.hadir.persen + '%' : '-' }}</td>
                                    <td class="px-2 py-3 text-center font-semibold" :class="r.pelanggaran.poin ? 'text-warning' : 'text-neutral-400'">{{ r.pelanggaran.poin }}</td>
                                    <td class="px-3 py-3"><span v-if="r.pelanggaran.sp" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ r.pelanggaran.sp }}</span><span v-else class="text-neutral-300">-</span></td>
                                    <td class="px-3 py-3 text-right">
                                        <Link :href="route('rekap.siswa', r.id)" class="btn-ghost inline-flex p-1.5" title="Lihat detail"><MaterialIcon name="chevron_right" class="text-lg" /></Link>
                                    </td>
                                </tr>
                                <tr v-if="!tersaring.length"><td colspan="12" class="px-4 py-6 text-center text-neutral-400">Tidak ada siswa.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-3 p-4 md:hidden">
                        <Link v-for="r in tersaring" :key="r.id" :href="route('rekap.siswa', r.id)" class="block rounded-lg border border-neutral-200 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-neutral-800">{{ r.nama }}</p>
                                    <p class="text-xs text-neutral-400">{{ r.nis }}</p>
                                </div>
                                <span v-if="r.pelanggaran.sp" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ r.pelanggaran.sp }}</span>
                            </div>
                            <p class="mt-2 text-xs text-neutral-600">
                                H {{ r.hadir.hadir }} - S {{ r.hadir.sakit }} - I {{ r.hadir.izin }} -
                                <span class="font-semibold text-danger">A {{ r.hadir.alpa }}</span> -
                                <span :class="warnaPersen(r.hadir.persen)" class="font-semibold">{{ r.hadir.persen !== null ? r.hadir.persen + '%' : '-' }}</span>
                            </p>
                            <p class="mt-1 text-xs text-neutral-600">Poin pelanggaran: <span class="font-semibold">{{ r.pelanggaran.poin }}</span></p>
                        </Link>
                        <p v-if="!tersaring.length" class="text-center text-sm text-neutral-400">Tidak ada siswa.</p>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
