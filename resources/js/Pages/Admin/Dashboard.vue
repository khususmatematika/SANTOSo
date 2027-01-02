<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    stats: Object,
    tahunAjaranAktif: Object,
    langkah: { type: Array, default: () => [] },
    namaPengguna: String,
    hariIni: String,
    peringatanSemester: { type: Object, default: null },
    akses: { type: Object, default: () => ({ utama: true, kurikulum: false, kesiswaan: false }) },
});

// Siapa boleh melihat apa: u = Admin Utama, k = Kurikulum, s = Kesiswaan (Admin Utama melihat semuanya).
const boleh = (u) => props.akses.utama || (props.akses.kurikulum && u.includes('k')) || (props.akses.kesiswaan && u.includes('s'));
const UNTUK_RUTE = {
    'admin.tahun-ajaran.index': 'u', 'admin.pengguna.index': 'u', 'admin.kop-surat.edit': 'u', 'admin.pengaturan-cetak.edit': 'u',
    'admin.siswa.index': 'ks', 'ekstra.kelola': 's', 'tatib.aturan-poin.index': 's', 'admin.buku-tatib.index': 's', 'admin.akun-siswa.index': 'ks',
    'admin.kegiatan.index': 'ks', 'panggilan.index': 'ks', 'profil-siswa.index': 'ks',
};
const untukRute = (r) => UNTUK_RUTE[r] ?? 'k';

const langkahTampil = computed(() => props.langkah.filter((l) => boleh(untukRute(l.route))));
const selesai = computed(() => langkahTampil.value.filter((l) => l.status === 'selesai').length);
const persen = computed(() => (langkahTampil.value.length ? Math.round((selesai.value / langkahTampil.value.length) * 100) : 0));
const berikutnya = computed(() => langkahTampil.value.find((l) => l.status === 'perlu') ?? null);
const lihatKurikulum = computed(() => props.akses.utama || props.akses.kurikulum);
const persenJurnal = computed(() => (props.stats.jadwal_hari_ini ? Math.min(100, Math.round((props.stats.jurnal_hari_ini / props.stats.jadwal_hari_ini) * 100)) : 0));

// Cincin progres untuk hero
const R = 34;
const KELILING = 2 * Math.PI * R;
const offset = computed(() => KELILING * (1 - persen.value / 100));

const GAYA = {
    selesai: { ikon: 'check', lingkar: 'bg-success text-white', label: 'Selesai', badge: 'bg-green-50 text-success' },
    perlu: { ikon: 'priority_high', lingkar: 'bg-amber-100 text-amber-700', label: 'Perlu dikerjakan', badge: 'bg-amber-50 text-amber-700' },
    opsional: { ikon: 'remove', lingkar: 'bg-neutral-100 text-neutral-400', label: 'Opsional', badge: 'bg-neutral-100 text-neutral-500' },
};

const pantauSemua = [
    { label: 'Status Penilaian', route: 'bersama.status-penilaian', icon: 'monitoring', warna: 'bg-blue-50 text-blue-700' },
    { label: 'Monitoring Jurnal', route: 'admin.jurnal.index', icon: 'fact_check', warna: 'bg-emerald-50 text-emerald-700' },
    { label: 'Piket KBM', route: 'piket.dashboard', icon: 'assignment_ind', warna: 'bg-violet-50 text-violet-700' },
    { label: 'Rencana Pembelajaran', route: 'admin.rpp.index', icon: 'folder_open', warna: 'bg-amber-50 text-amber-700' },
    { label: 'Pembinaan Wali Kelas', route: 'bersama.pembinaan-wali', icon: 'diversity_3', warna: 'bg-rose-50 text-rose-700' },
    { label: 'Kegiatan Sekolah', route: 'admin.kegiatan.index', icon: 'event', warna: 'bg-sky-50 text-sky-700' },
    { label: 'Panggilan Siswa', route: 'panggilan.index', icon: 'campaign', warna: 'bg-orange-50 text-orange-700' },
    { label: 'Aturan Poin & SP', route: 'tatib.aturan-poin.index', icon: 'rule', warna: 'bg-red-50 text-red-700' },
    { label: 'Buku Tata Tertib', route: 'admin.buku-tatib.index', icon: 'menu_book', warna: 'bg-teal-50 text-teal-700' },
];
const pantau = computed(() => pantauSemua.filter((m) => boleh(untukRute(m.route))));

const kelompokSemua = [
    {
        judul: 'Data Master',
        item: [
            { label: 'Pengguna', route: 'admin.pengguna.index', icon: 'person' },
            { label: 'Guru', route: 'admin.guru.index', icon: 'group' },
            { label: 'Siswa', route: 'admin.siswa.index', icon: 'school' },
            { label: 'Mata Pelajaran', route: 'admin.mata-pelajaran.index', icon: 'menu_book' },
            { label: 'Ekstra & BI', route: 'ekstra.kelola', icon: 'sports_kabaddi' },
            { label: 'Akun Siswa & Orang Tua', route: 'admin.akun-siswa.index', icon: 'manage_accounts' },
        ],
    },
    {
        judul: 'Akademik',
        item: [
            { label: 'Tahun Ajaran', route: 'admin.tahun-ajaran.index', icon: 'calendar_today' },
            { label: 'Kenaikan Kelas', route: 'admin.kenaikan-kelas.index', icon: 'upgrade' },
            { label: 'Kelas Reguler', route: 'admin.kelas-reguler.index', icon: 'apartment' },
            { label: 'Kelas Pilihan', route: 'admin.kelas-pilihan.index', icon: 'domain' },
            { label: 'Pembelajaran', route: 'admin.pembelajaran.index', icon: 'assignment' },
            { label: 'Jadwal', route: 'admin.jadwal.index', icon: 'schedule' },
            { label: 'Perubahan Jadwal', route: 'admin.perubahan-jadwal.index', icon: 'edit_calendar' },
            { label: 'Mapping Rapor', route: 'admin.mapping-pembelajaran.index', icon: 'grid_view' },
        ],
    },
    {
        judul: 'Cetak',
        item: [
            { label: 'Kop Surat', route: 'admin.kop-surat.edit', icon: 'newspaper' },
            { label: 'Pengaturan Cetak', route: 'admin.pengaturan-cetak.edit', icon: 'settings' },
        ],
    },
];
const kelompok = computed(() => kelompokSemua
    .map((k) => ({ ...k, item: k.item.filter((m) => boleh(untukRute(m.route))) }))
    .filter((k) => k.item.length));
</script>

<template>
    <AppLayout title="Dashboard Admin">
        <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
            <!-- Hero -->
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-900 via-primary-800 to-primary-600 p-6 text-white shadow-card md:p-8">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-white/5 blur-2xl"></div>

                <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm text-white/70">{{ hariIni }}</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight md:text-3xl">Selamat datang, {{ namaPengguna }}</h1>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 backdrop-blur">
                                <MaterialIcon name="calendar_today" class="text-base" />
                                {{ tahunAjaranAktif?.nama ?? 'Belum ada tahun ajaran aktif' }}
                            </span>
                            <span v-if="tahunAjaranAktif" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 capitalize backdrop-blur">
                                Semester {{ tahunAjaranAktif.semester_aktif }}
                            </span>
                        </div>

                        <p v-if="peringatanSemester" class="mt-3 inline-flex max-w-xl items-start gap-2 rounded-xl px-3 py-2 text-sm" :class="peringatanSemester.jenis === 'peringatan' ? 'bg-amber-400/90 text-amber-950' : 'bg-white/15 text-white'">
                            <MaterialIcon :name="peringatanSemester.jenis === 'peringatan' ? 'warning' : 'info'" class="mt-0.5 shrink-0 text-lg" /> {{ peringatanSemester.teks }}
                        </p>

                        <Link
                            v-if="berikutnya"
                            :href="route(berikutnya.route)"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-primary-900 shadow-sm transition hover:bg-primary-50"
                        >
                            <MaterialIcon name="play_arrow" class="text-lg" />
                            Lanjutkan: {{ berikutnya.judul }}
                        </Link>
                        <p v-else class="mt-5 inline-flex items-center gap-2 text-sm text-white/90">
                            <MaterialIcon name="verified" class="text-lg" /> Semua langkah awal semester sudah siap.
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-4 rounded-2xl bg-white/10 p-4 backdrop-blur">
                        <div class="relative h-20 w-20">
                            <svg viewBox="0 0 80 80" class="h-20 w-20 -rotate-90">
                                <circle cx="40" cy="40" :r="R" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="7" />
                                <circle cx="40" cy="40" :r="R" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" :stroke-dasharray="KELILING" :stroke-dashoffset="offset" class="transition-all duration-700" />
                            </svg>
                            <span class="absolute inset-0 flex items-center justify-center text-lg font-bold">{{ persen }}%</span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold">Kesiapan semester</p>
                            <p class="text-xs text-white/70">{{ selesai }} dari {{ langkahTampil.length }} langkah selesai</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Statistik -->
            <section class="grid grid-cols-2 gap-4" :class="lihatKurikulum ? 'lg:grid-cols-4' : 'lg:grid-cols-2'">
                <div v-if="lihatKurikulum" class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><MaterialIcon name="groups" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold text-neutral-900">{{ stats.total_guru }}</p><p class="text-xs font-medium text-neutral-500">Guru</p></div>
                </div>
                <div class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><MaterialIcon name="school" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold text-neutral-900">{{ stats.total_siswa }}</p><p class="text-xs font-medium text-neutral-500">Siswa aktif</p></div>
                </div>
                <div v-if="lihatKurikulum" class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><MaterialIcon name="meeting_room" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold text-neutral-900">{{ stats.total_kelas }}</p><p class="text-xs font-medium text-neutral-500">Kelas</p></div>
                </div>
                <div v-if="lihatKurikulum" class="card p-5">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><MaterialIcon name="edit_calendar" class="text-2xl" /></span>
                        <div>
                            <p class="text-2xl font-bold text-neutral-900">{{ stats.jurnal_hari_ini }}<span class="text-base font-medium text-neutral-400"> / {{ stats.jadwal_hari_ini }}</span></p>
                            <p class="text-xs font-medium text-neutral-500">Jurnal terisi hari ini</p>
                        </div>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-neutral-100"><div class="h-1.5 rounded-full bg-amber-500 transition-all" :style="{ width: persenJurnal + '%' }" /></div>
                </div>
            </section>

            <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
                <!-- Langkah awal semester -->
                <section class="card overflow-hidden xl:col-span-7">
                    <div class="flex items-center justify-between gap-3 border-b border-neutral-100 p-5">
                        <div>
                            <h2 class="flex items-center gap-2 text-base font-semibold text-neutral-900">
                                <MaterialIcon name="checklist" class="text-primary-700" /> Langkah Awal Semester
                            </h2>
                            <p class="mt-0.5 text-sm text-neutral-500">Kerjakan berurutan dari atas. Status dihitung otomatis dari data.</p>
                        </div>
                    </div>

                    <ol class="p-3 md:p-4">
                        <li v-for="(l, i) in langkahTampil" :key="l.route" class="relative">
                            <span v-if="i < langkahTampil.length - 1" class="absolute left-[27px] top-12 -bottom-1 w-px bg-neutral-200"></span>
                            <Link
                                :href="route(l.route)"
                                class="group relative flex items-start gap-3 rounded-xl p-3 transition-colors hover:bg-primary-50/50"
                                :class="berikutnya && berikutnya.route === l.route ? 'bg-primary-50/60 ring-1 ring-primary-200' : ''"
                            >
                                <span class="relative z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold" :class="GAYA[l.status].lingkar">
                                    <MaterialIcon v-if="l.status === 'selesai'" name="check" class="text-lg" />
                                    <template v-else>{{ i + 1 }}</template>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold text-neutral-900">{{ l.judul }}</p>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="GAYA[l.status].badge">{{ GAYA[l.status].label }}</span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-neutral-500">{{ l.deskripsi }}</p>
                                    <p class="mt-1 text-xs font-medium text-neutral-600">{{ l.info }}</p>
                                </div>
                                <MaterialIcon name="chevron_right" class="mt-2 shrink-0 text-neutral-300 transition group-hover:translate-x-0.5 group-hover:text-primary-700" />
                            </Link>
                        </li>
                    </ol>
                </section>

                <!-- Kanan: pantau + pengaturan -->
                <div class="space-y-6 xl:col-span-5">
                    <section class="card p-5">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-neutral-900">
                            <MaterialIcon name="insights" class="text-primary-700" /> Pantau
                        </h2>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <Link
                                v-for="m in pantau"
                                :key="m.route"
                                :href="route(m.route)"
                                class="group flex flex-col gap-3 rounded-xl border border-neutral-200 p-4 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover"
                            >
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg" :class="m.warna"><MaterialIcon :name="m.icon" class="text-xl" /></span>
                                <span class="text-sm font-semibold leading-tight text-neutral-800">{{ m.label }}</span>
                            </Link>
                        </div>
                    </section>

                    <section class="card p-5">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-neutral-900">
                            <MaterialIcon name="tune" class="text-primary-700" /> Pengaturan
                        </h2>
                        <div class="mt-4 space-y-5">
                            <div v-for="k in kelompok" :key="k.judul">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-neutral-400">{{ k.judul }}</p>
                                <div class="flex flex-wrap gap-2">
                                    <Link
                                        v-for="m in k.item"
                                        :key="m.route"
                                        :href="route(m.route)"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-medium text-neutral-700 transition-colors hover:border-primary-200 hover:bg-primary-50 hover:text-primary-900"
                                    >
                                        <MaterialIcon :name="m.icon" class="text-base text-primary-700" />
                                        {{ m.label }}
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
