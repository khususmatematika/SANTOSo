<script setup>
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    kelasList: Array,
    tahunAjaranAktif: Object,
});

const tingkat = ref('semua');
const cari = ref('');
const buka = ref({});

const tingkatList = computed(() => ['semua', ...new Set(props.kelasList.map((k) => String(k.tingkat)))]);

const tampil = computed(() => {
    const q = cari.value.trim().toLowerCase();
    return props.kelasList.filter((k) => (tingkat.value === 'semua' || String(k.tingkat) === tingkat.value) && (!q || k.nama_kelas.toLowerCase().includes(q)));
});

const totalSiswa = computed(() => props.kelasList.reduce((n, k) => n + k.siswa.length, 0));

function urutSiswa(list) {
    return [...list].sort((a, b) => String(a.nama).localeCompare(String(b.nama), 'id', { sensitivity: 'base' }));
}

function toggle(k) {
    buka.value[k.id] = !buka.value[k.id];
}
</script>

<template>
    <AppLayout title="Cetak Rapor & Leger">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Cetak Rapor &amp; Leger</h1>
                <p class="text-sm text-neutral-500">
                    Satu tempat untuk mengunduh leger nilai (PDF/Excel) dan rapor (PDF) per kelas.
                    Tahun ajaran {{ tahunAjaranAktif?.nama ?? '-' }}, Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }}.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700"><MaterialIcon name="meeting_room" /></span>
                    <div><p class="text-2xl font-bold text-neutral-900">{{ kelasList.length }}</p><p class="text-xs text-neutral-500">Kelas reguler</p></div>
                </div>
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700"><MaterialIcon name="groups" /></span>
                    <div><p class="text-2xl font-bold text-neutral-900">{{ totalSiswa }}</p><p class="text-xs text-neutral-500">Siswa</p></div>
                </div>
                <div class="card col-span-2 flex items-center gap-3 p-4 lg:col-span-1">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><MaterialIcon name="info" /></span>
                    <p class="text-xs text-neutral-500">Leger memuat nilai seluruh mapel per kelas. Rapor dapat diunduh per siswa atau satu kelas sekaligus.</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="inline-flex rounded-lg border border-neutral-200 bg-neutral-50 p-1">
                    <button
                        v-for="t in tingkatList"
                        :key="t"
                        type="button"
                        class="rounded-md px-3.5 py-1.5 text-sm font-medium transition"
                        :class="tingkat === t ? 'bg-white text-primary-900 shadow-sm' : 'text-neutral-500 hover:text-neutral-800'"
                        @click="tingkat = t"
                    >{{ t === 'semua' ? 'Semua' : 'Kelas ' + t }}</button>
                </div>
                <div class="relative w-full sm:w-64">
                    <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                    <input v-model="cari" type="search" placeholder="Cari kelas..." class="input-field w-full pl-10" />
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card">
                <div class="hidden grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.4fr)] gap-4 border-b border-neutral-200 bg-neutral-50 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500 lg:grid">
                    <span>Kelas</span><span>Siswa</span><span>Leger</span><span class="text-right">Rapor</span>
                </div>

                <div v-for="k in tampil" :key="k.id" class="border-b border-neutral-100 last:border-b-0">
                    <div class="grid gap-3 px-4 py-3 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.4fr)] lg:items-center lg:gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ k.tingkat }}</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-neutral-800">{{ k.nama_kelas }}</p>
                                <p class="text-xs text-neutral-500 lg:hidden">{{ k.siswa.length }} siswa</p>
                            </div>
                        </div>
                        <p class="hidden text-sm text-neutral-600 lg:block">{{ k.siswa.length }} siswa</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-12 text-xs font-semibold uppercase text-neutral-400 lg:hidden">Leger</span>
                            <a :href="route('admin.cetak.leger.download', k.id)" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-800">
                                <MaterialIcon name="picture_as_pdf" class="text-base" /> PDF
                            </a>
                            <a :href="route('admin.cetak.leger.download-excel', k.id)" class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                                <MaterialIcon name="table_view" class="text-base" /> Excel
                            </a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                            <span class="w-12 text-xs font-semibold uppercase text-neutral-400 lg:hidden">Rapor</span>
                            <a v-if="k.siswa.length" :href="route('admin.cetak.rapor.download-sekelas', k.id)" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-800">
                                <MaterialIcon name="download" class="text-base" /> Satu kelas
                            </a>
                            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50" @click="toggle(k)">
                                Per siswa
                                <MaterialIcon :name="buka[k.id] ? 'expand_less' : 'expand_more'" class="text-base" />
                            </button>
                        </div>
                    </div>

                    <div v-if="buka[k.id]" class="border-t border-neutral-100 bg-neutral-50/60 px-4 py-3">
                        <p v-if="!k.siswa.length" class="py-4 text-center text-sm text-neutral-400">Belum ada anggota di kelas ini.</p>
                        <div v-else class="grid gap-1.5 md:grid-cols-2">
                            <div v-for="(s, i) in urutSiswa(k.siswa)" :key="s.id" class="flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 text-sm">
                                <span class="min-w-0 truncate"><span class="mr-2 text-xs text-neutral-400">{{ i + 1 }}.</span><span class="font-medium text-neutral-800">{{ s.nama }}</span> <span class="text-xs text-neutral-400">({{ s.nis }})</span></span>
                                <a :href="route('admin.cetak.rapor.download', [k.id, s.id])" target="_blank" class="inline-flex shrink-0 items-center gap-1 rounded-md border border-neutral-300 px-2 py-1 text-xs font-semibold text-neutral-700 hover:bg-neutral-50">
                                    <MaterialIcon name="picture_as_pdf" class="text-base" /> PDF
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="!tampil.length" class="flex flex-col items-center gap-2 py-12 text-center">
                    <MaterialIcon name="meeting_room" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">{{ kelasList.length ? 'Tidak ada kelas yang cocok.' : 'Belum ada kelas reguler untuk tahun ajaran aktif.' }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
