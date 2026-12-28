<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    anak: Array,
    siswa: Object,
    tahunAjaran: Object,
    rekap: Object,
    rataNilai: Number,
    jumlahMapelBernilai: Number,
    panggilan: Array,
    tugasBaru: { type: Array, default: () => [] },
});

const q = (name) => route(name, props.siswa ? { siswa_id: props.siswa.id } : {});
</script>

<template>
    <AppLayout title="Beranda">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.dashboard" />

            <div v-if="!siswa" class="card flex items-start gap-3 border-l-4 border-l-warning p-4">
                <MaterialIcon name="info" class="text-warning" />
                <p class="text-sm text-neutral-700">Akun Anda belum ditautkan dengan data siswa. Silakan hubungi bagian kurikulum sekolah.</p>
            </div>

            <template v-else>
                <div class="card flex flex-col gap-4 overflow-hidden p-5 sm:flex-row sm:items-center">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-primary-900 text-xl font-bold text-white">
                        {{ siswa.nama.charAt(0).toUpperCase() }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-neutral-500">Tahun ajaran {{ tahunAjaran?.nama ?? '-' }} &middot; Semester {{ tahunAjaran?.semester_aktif ?? '-' }}</p>
                        <h1 class="truncate text-2xl font-bold tracking-tight text-neutral-900">{{ siswa.nama }}</h1>
                        <div class="mt-1 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-neutral-100 px-2.5 py-1 font-medium text-neutral-600">NIS {{ siswa.nis }}</span>
                            <span v-if="siswa.kelas" class="rounded-full bg-primary-50 px-2.5 py-1 font-medium text-primary-700">Kelas {{ siswa.kelas }}</span>
                            <span v-if="siswa.wali_kelas" class="rounded-full bg-neutral-100 px-2.5 py-1 font-medium text-neutral-600">Wali: {{ siswa.wali_kelas }}</span>
                        </div>
                    </div>
                </div>

                <div v-for="p in panggilan" :key="p.id" class="card flex items-start gap-3 border-l-4 border-l-warning bg-yellow-50 p-4">
                    <MaterialIcon name="campaign" filled class="text-warning" />
                    <div>
                        <p class="font-semibold text-neutral-900">{{ siswa.nama }} sedang dipanggil oleh {{ p.dari }}</p>
                        <p class="text-sm text-neutral-600">{{ p.waktu }}<span v-if="p.alasan"> &middot; {{ p.alasan }}</span></p>
                    </div>
                </div>

                <div v-if="tugasBaru.length" class="card overflow-hidden border-l-4 border-l-amber-500">
                    <div class="flex items-center justify-between gap-3 bg-amber-50 px-4 py-3">
                        <p class="flex items-center gap-2 text-sm font-bold text-amber-900"><MaterialIcon name="assignment_late" filled class="text-amber-600" /> Tugas dari guru yang berhalangan hadir</p>
                        <Link :href="q('portal.tugas')" class="text-xs font-semibold text-primary-900 hover:underline">Lihat semua</Link>
                    </div>
                    <ul class="divide-y divide-neutral-100">
                        <li v-for="t in tugasBaru" :key="t.id" class="px-4 py-3 text-sm">
                            <p class="text-xs text-neutral-500">{{ t.penanda === 'hari_ini' ? 'Hari ini' : t.label_tanggal }} &middot; {{ t.jam }} &middot; {{ t.mata_pelajaran }} &middot; {{ t.guru }}</p>
                            <p class="font-semibold text-neutral-900">{{ t.judul }}</p>
                        </li>
                    </ul>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <Link :href="q('portal.kehadiran')" class="card group flex flex-col gap-3 p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-sm font-semibold text-neutral-700">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-green-50 text-success"><MaterialIcon name="event_available" /></span>
                                Kehadiran semester ini
                            </div>
                            <MaterialIcon name="chevron_right" class="text-neutral-300 group-hover:text-primary-700" />
                        </div>
                        <template v-if="rekap && rekap.total">
                            <p class="text-4xl font-bold tracking-tight text-neutral-900">{{ rekap.persen }}<span class="text-xl text-neutral-400">%</span></p>
                            <div class="h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-success" :style="{ width: rekap.persen + '%' }" /></div>
                            <p class="text-xs text-neutral-500">dari {{ rekap.total }} pertemuan (dispen dihitung hadir)</p>
                            <div class="flex flex-wrap gap-2 text-xs font-medium">
                                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-yellow-700">Sakit {{ rekap.sakit }}</span>
                                <span class="rounded-full bg-purple-100 px-2 py-0.5 text-purple-700">Izin {{ rekap.izin }}</span>
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-red-700">Alpa {{ rekap.alpa }}</span>
                                <span v-if="rekap.tidak_masuk" class="rounded-full bg-orange-100 px-2 py-0.5 text-orange-700">Menunggu verifikasi {{ rekap.tidak_masuk }}</span>
                            </div>
                        </template>
                        <p v-else class="text-sm text-neutral-400">Belum ada data kehadiran.</p>
                    </Link>

                    <Link :href="q('portal.nilai')" class="card group flex flex-col gap-3 p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-sm font-semibold text-neutral-700">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="grade" /></span>
                                Nilai semester ini
                            </div>
                            <MaterialIcon name="chevron_right" class="text-neutral-300 group-hover:text-primary-700" />
                        </div>
                        <template v-if="rataNilai !== null">
                            <p class="text-4xl font-bold tracking-tight text-neutral-900">{{ rataNilai }}</p>
                            <p class="text-xs text-neutral-500">rata-rata nilai akhir dari {{ jumlahMapelBernilai }} mata pelajaran</p>
                        </template>
                        <p v-else class="text-sm text-neutral-400">Nilai belum dipublikasikan oleh guru.</p>
                    </Link>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
