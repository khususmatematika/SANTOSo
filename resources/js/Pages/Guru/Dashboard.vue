<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    labelHariIni: String,
    jadwalHariIni: { type: Array, default: () => [] },
    rekapJurnal: Object,
    stats: Object,
    pembelajarans: Array,
    tahunAjaranAktif: Object,
});

function hariIni() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

const namaGuru = computed(() => usePage().props.auth.user?.nama ?? '');

function statusInfo(progress) {
    if (progress >= 100) return { label: 'Lengkap', badge: 'bg-green-50 text-success', bar: 'bg-success' };
    if (progress > 0) return { label: 'Berjalan', badge: 'bg-yellow-50 text-warning', bar: 'bg-warning' };
    return { label: 'Belum Mulai', badge: 'bg-neutral-100 text-neutral-500', bar: 'bg-neutral-300' };
}

function buttonLabel(progress) {
    if (progress >= 100) return 'Edit Nilai';
    if (progress > 0) return 'Lanjutkan Input';
    return 'Mulai Input';
}

function buttonClass(progress) {
    if (progress >= 100) return 'bg-neutral-100 text-primary-700 hover:bg-neutral-200';
    return 'bg-primary-700 text-white hover:bg-primary-800';
}
</script>

<template>
    <AppLayout title="Dashboard Guru">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Selamat Datang, {{ namaGuru }}</h1>
                <p class="mt-1 text-base text-neutral-500">Jadwal mengajar hari ini, rekap jurnal, dan progres penilaian Anda semester ini.</p>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                <section class="card p-5 lg:col-span-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold tracking-tight text-neutral-900">Jadwal Hari Ini</h2>
                            <p class="text-sm text-neutral-500">{{ labelHariIni }}</p>
                        </div>
                        <Link :href="route('guru.jurnal.index')" class="btn-action">Semua jadwal <MaterialIcon name="arrow_right_alt" class="text-base" /></Link>
                    </div>

                    <div class="mt-4 space-y-3">
                        <p v-if="!jadwalHariIni.length" class="rounded-xl bg-neutral-50 py-8 text-center text-sm text-neutral-500">Tidak ada jadwal mengajar hari ini.</p>
                        <div v-for="j in jadwalHariIni" :key="j.jadwal_id" class="flex items-center gap-3 rounded-xl border border-neutral-200 p-3 transition-colors hover:border-primary-200 hover:bg-primary-50/40">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="j.terisi ? 'bg-green-50 text-success' : 'bg-neutral-100 text-neutral-600'">
                                <MaterialIcon :name="j.terisi ? 'task_alt' : 'schedule'" class="text-xl" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold leading-tight text-neutral-900">{{ j.kelas }}</p>
                                <p class="truncate text-xs text-neutral-500">{{ j.jam }} &middot; {{ j.mata_pelajaran }}</p>
                            </div>
                            <Link :href="route('guru.jurnal.form', { jadwal: j.jadwal_id, tanggal: hariIni() })" class="btn-action shrink-0">
                                {{ j.terisi ? 'Ubah' : 'Isi Jurnal' }}
                            </Link>
                        </div>
                    </div>
                </section>

                <section class="card p-5 lg:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold tracking-tight text-neutral-900">Rekap Jurnal</h2>
                            <p class="text-sm text-neutral-500">{{ rekapJurnal.bulan_label }}</p>
                        </div>
                        <Link :href="route('guru.jurnal.index')" class="btn-action">Lihat <MaterialIcon name="arrow_right_alt" class="text-base" /></Link>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-primary-50 p-3">
                            <p class="text-2xl font-bold text-primary-900">{{ rekapJurnal.total }}</p>
                            <p class="text-xs text-primary-800">Jurnal terisi</p>
                        </div>
                        <div class="rounded-xl p-3" :class="rekapJurnal.belum_terisi ? 'bg-orange-50' : 'bg-green-50'">
                            <p class="text-2xl font-bold" :class="rekapJurnal.belum_terisi ? 'text-orange-600' : 'text-success'">{{ rekapJurnal.belum_terisi }}</p>
                            <p class="text-xs" :class="rekapJurnal.belum_terisi ? 'text-orange-700' : 'text-green-700'">Belum diisi</p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-neutral-500">
                        Kehadiran siswa: <b class="text-green-700">{{ rekapJurnal.hadir }}</b> hadir &middot;
                        <b class="text-orange-600">{{ rekapJurnal.tidak_masuk }}</b> tidak masuk &middot;
                        <b class="text-blue-700">{{ rekapJurnal.dispen }}</b> dispen
                    </p>

                    <ul class="mt-4 divide-y divide-neutral-100">
                        <li v-for="r in rekapJurnal.terbaru" :key="r.id" class="py-2.5">
                            <p class="text-xs text-neutral-400">{{ r.label_tanggal }} &middot; {{ r.kelas }}</p>
                            <p class="line-clamp-2 text-sm text-neutral-800">{{ r.materi }}</p>
                        </li>
                        <li v-if="!rekapJurnal.terbaru.length" class="py-6 text-center text-sm text-neutral-400">Belum ada jurnal bulan ini.</li>
                    </ul>
                </section>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="card flex h-32 flex-col justify-between p-4">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-medium uppercase tracking-wide text-neutral-500">Kelas Diampu</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <MaterialIcon name="meeting_room" class="text-lg" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-neutral-900">{{ stats.total_kelas }} <span class="text-sm font-normal text-neutral-500">Rombel</span></div>
                </div>

                <div class="card flex h-32 flex-col justify-between p-4">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-medium uppercase tracking-wide text-neutral-500">Mata Pelajaran</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <MaterialIcon name="menu_book" class="text-lg" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-neutral-900">{{ stats.total_mapel }} <span class="text-sm font-normal text-neutral-500">Mapel</span></div>
                </div>

                <div class="card flex h-32 flex-col justify-between p-4">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-medium uppercase tracking-wide text-neutral-500">Total Siswa</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <MaterialIcon name="group" class="text-lg" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-neutral-900">{{ stats.total_siswa }} <span class="text-sm font-normal text-neutral-500">Siswa</span></div>
                </div>

                <div class="card relative flex h-32 flex-col justify-between overflow-hidden p-4">
                    <div class="absolute bottom-0 left-0 h-1 w-full bg-neutral-100">
                        <div class="h-full bg-success" :style="{ width: stats.rata_rata_progress + '%' }" />
                    </div>
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-medium uppercase tracking-wide text-neutral-500">Rata-rata Progress</span>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-50 text-success">
                            <MaterialIcon name="analytics" class="text-lg" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-neutral-900">
                        {{ stats.rata_rata_progress }}%
                        <span class="ml-1 inline-flex items-center text-sm font-medium text-success">
                            <MaterialIcon name="arrow_upward" class="text-sm" /> Selesai
                        </span>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="flex items-end justify-between border-b border-neutral-200 pb-2">
                    <h2 class="text-lg font-semibold text-neutral-900">Daftar Kelas & Progress Penilaian</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="p in pembelajarans" :key="p.id" class="card flex flex-col gap-4 p-5 transition-colors hover:border-neutral-300">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-base font-semibold leading-none text-neutral-900">{{ p.kelas_nama }}</h3>
                                <p class="mt-1 text-xs text-neutral-500">{{ p.mata_pelajaran }}</p>
                            </div>
                            <span class="rounded-full px-2 py-1 text-xs font-semibold" :class="statusInfo(p.progress).badge">
                                {{ statusInfo(p.progress).label }}
                            </span>
                        </div>

                        <div class="flex items-center gap-4 text-xs text-neutral-500">
                            <div class="flex items-center gap-1">
                                <MaterialIcon name="group" class="text-base" /> {{ p.total_siswa }} Siswa
                            </div>
                            <div class="flex items-center gap-1">
                                <MaterialIcon name="assignment" class="text-base" /> {{ p.jumlah_tp }} TP
                            </div>
                        </div>

                        <div class="mt-auto space-y-2">
                            <div class="flex justify-between text-xs font-medium text-neutral-500">
                                <span>Progress Input</span>
                                <span class="text-neutral-800">{{ p.progress }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-100">
                                <div class="h-full rounded-full" :class="statusInfo(p.progress).bar" :style="{ width: p.progress + '%' }" />
                            </div>
                        </div>

                        <Link :href="route('guru.input-nilai.show', p.id)" class="mt-2 w-full rounded py-2 text-center text-sm font-medium transition-colors" :class="buttonClass(p.progress)">
                            {{ buttonLabel(p.progress) }}
                        </Link>
                    </div>

                    <p v-if="pembelajarans.length === 0" class="col-span-full py-8 text-center text-sm text-neutral-400">
                        Anda belum ditugaskan mengajar mata pelajaran apapun pada semester ini.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
