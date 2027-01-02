<script setup>
import { ref, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { waLink } from '@/utils/wa';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { labelStatus, kelasStatus, KATEGORI_PELANGGARAN } from '@/utils/kehadiran';

const props = defineProps({
    siswa: Object,
    kehadiran: Object,
    tidakHadir: Array,
    pelanggaran: Object,
    filters: Object,
});

const semester = ref(props.filters.semester);

const unduhUrl = computed(() => route('rekap.siswa.unduh', { siswa: props.siswa.id, semester: semester.value }));

function ganti() {
    router.get(route('rekap.siswa', props.siswa.id), { semester: semester.value }, { preserveScroll: true, preserveState: true });
}

const KARTU = [
    ['hadir', 'Hadir', 'text-success', 'bg-green-50'],
    ['dispen', 'Dispen', 'text-blue-600', 'bg-blue-50'],
    ['sakit', 'Sakit', 'text-yellow-600', 'bg-yellow-50'],
    ['izin', 'Izin', 'text-purple-600', 'bg-purple-50'],
    ['alpa', 'Alpa', 'text-danger', 'bg-red-50'],
];

function linkWa(nomor) {
    return waLink(nomor);
}
</script>

<template>
    <AppLayout :title="siswa.nama">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <Link :href="route('rekap.kelas', { kelas: siswa.kelas_id })" class="inline-flex items-center gap-1 text-sm font-medium text-primary-700 hover:underline">
                    <MaterialIcon name="arrow_back" class="text-base" /> Kembali ke {{ siswa.kelas }}
                </Link>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">{{ siswa.nama }}</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ siswa.kelas }} - NIS {{ siswa.nis }} - NISN {{ siswa.nisn }}</p>
                    <p class="mt-1 text-sm text-neutral-500">Agama: {{ siswa.agama ?? '-' }}</p>
                    <p class="mt-1 flex items-center gap-2 text-sm text-neutral-700">
                        <MaterialIcon name="chat" class="text-base text-success" />
                        <template v-if="siswa.no_whatsapp">
                            <a :href="linkWa(siswa.no_whatsapp)" target="_blank" rel="noopener" class="font-medium text-primary-700 hover:underline">+{{ siswa.no_whatsapp }}</a>
                        </template>
                        <span v-else class="text-neutral-400">Nomor WhatsApp belum diisi siswa</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select v-model="semester" class="input-field w-auto" @change="ganti">
                        <option value="ganjil">Semester ganjil</option>
                        <option value="genap">Semester genap</option>
                        <option value="semua">Satu tahun</option>
                    </select>
                    <a :href="unduhUrl" class="btn-secondary"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</a>
                </div>
            </div>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-neutral-900">Kehadiran</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div v-for="k in KARTU" :key="k[0]" class="card p-4 text-center">
                        <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full text-lg font-bold" :class="[k[2], k[3]]">{{ kehadiran[k[0]] }}</div>
                        <p class="mt-2 text-xs font-medium text-neutral-500">{{ k[1] }}</p>
                    </div>
                </div>
                <div v-if="kehadiran.persen !== null" class="card p-4">
                    <div class="flex justify-between text-sm font-medium text-neutral-600">
                        <span>Persentase kehadiran</span><span class="text-neutral-900">{{ kehadiran.persen }}%</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-success" :style="{ width: kehadiran.persen + '%' }" /></div>
                </div>

                <div v-if="!tidakHadir.length" class="card p-6 text-center text-sm text-neutral-400">Tidak ada catatan ketidakhadiran.</div>
                <div class="space-y-2">
                    <div v-for="r in tidakHadir" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ r.tanggal }} - {{ r.jam }}</p>
                            <p class="font-semibold text-neutral-900">{{ r.mata_pelajaran }}</p>
                            <p v-if="r.keterangan" class="mt-1 text-xs italic text-neutral-500">{{ r.keterangan }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="kelasStatus(r.status)">{{ labelStatus(r.status) }}</span>
                    </div>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-neutral-900">Pelanggaran</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Total poin</p><p class="mt-1 text-3xl font-bold" :class="pelanggaran.total_poin ? 'text-danger' : 'text-success'">{{ pelanggaran.total_poin }}</p></div>
                    <div class="card p-4"><p class="text-xs font-medium text-neutral-500">Jumlah pelanggaran</p><p class="mt-1 text-3xl font-bold text-neutral-900">{{ pelanggaran.jumlah }}</p></div>
                    <div class="card p-4">
                        <p class="text-xs font-medium text-neutral-500">Status SP</p>
                        <p class="mt-1 text-lg font-bold" :class="pelanggaran.sp_saat_ini ? 'text-danger' : 'text-success'">{{ pelanggaran.sp_saat_ini ? pelanggaran.sp_saat_ini.nama : 'Belum ada SP' }}</p>
                        <p v-if="pelanggaran.sp_berikutnya" class="mt-1 text-xs text-neutral-500">{{ pelanggaran.sp_berikutnya.sisa }} poin lagi menuju {{ pelanggaran.sp_berikutnya.nama }}</p>
                    </div>
                </div>

                <div v-if="!pelanggaran.riwayat.length" class="card p-6 text-center text-sm text-neutral-400">Tidak ada catatan pelanggaran.</div>
                <div class="space-y-2">
                    <div v-for="r in pelanggaran.riwayat" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ r.tanggal }}<span v-if="r.pencatat"> - dicatat {{ r.pencatat }}</span></p>
                            <p class="font-semibold text-neutral-900">{{ r.nama }}</p>
                            <p v-if="r.keterangan" class="mt-1 text-xs italic text-neutral-500">{{ r.keterangan }}</p>
                            <span v-if="r.kategori" class="mt-2 inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize" :class="KATEGORI_PELANGGARAN[r.kategori]">{{ r.kategori }}</span>
                        </div>
                        <span class="shrink-0 rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-danger">+{{ r.poin }}</span>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
