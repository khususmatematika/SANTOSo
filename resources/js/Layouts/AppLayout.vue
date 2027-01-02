<script setup>
import LogoSantoso from '@/Components/Auth/LogoSantoso.vue';
import { ref, computed, onMounted, watch } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import FlashMessage from '@/Components/UI/FlashMessage.vue';
import PengingatBanner from '@/Components/UI/PengingatBanner.vue';
import NotifikasiBell from '@/Components/UI/NotifikasiBell.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const beralihAkun = computed(() => page.props.beralihAkun);
const tahunAjaranAktif = computed(() => page.props.tahunAjaranAktif);

const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const userMenuOpen = ref(false);

onMounted(() => {
    sidebarCollapsed.value = localStorage.getItem('santoso-sidebar-collapsed') === '1';
});

function toggleCollapse() {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    localStorage.setItem('santoso-sidebar-collapsed', sidebarCollapsed.value ? '1' : '0');
}

const panggilanMenu = { label: 'Panggilan Siswa', route: 'panggilan.index', icon: 'campaign' };
const tamuMenu = { label: 'Tamu Saya', route: 'tamu-saya.index', icon: 'badge' };

const roleMenus = {
    // Pengaturan data (pengguna, siswa, kelas, jadwal, kop, dll.) diakses dari Dashboard Admin agar menu tetap ringkas.
    admin: [
        { label: 'Dashboard & Pengaturan', route: 'admin.dashboard', icon: 'dashboard' },
        { label: 'Piket KBM', route: 'piket.dashboard', icon: 'assignment_ind' },
        { label: 'Kegiatan', route: 'admin.kegiatan.index', icon: 'event' },
        { label: 'Buku Tata Tertib', route: 'admin.buku-tatib.index', icon: 'menu_book' },
        { label: 'Aturan Poin & SP', route: 'tatib.aturan-poin.index', icon: 'rule' },
        { label: 'Monitoring Jurnal', route: 'admin.jurnal.index', icon: 'fact_check' },
        { label: 'Rekap Kehadiran Guru', route: 'admin.rekap-kehadiran-guru.index', icon: 'how_to_reg' },
        { label: 'Status Penilaian', route: 'bersama.status-penilaian', icon: 'bar_chart' },
        { label: 'Rencana Pembelajaran', route: 'admin.rpp.index', icon: 'folder_open' },
        { label: 'Eligible', route: 'eligible.index', icon: 'workspace_premium', rute: ['eligible-prestasi.*', 'nilai-lama.index', 'admin.nilai-lama.*'] },
        { label: 'Data & Profil Siswa', route: 'admin.siswa.index', icon: 'school', rute: ['admin.siswa.*', 'admin.akun-siswa.*', 'profil-siswa.*'] },
        { label: 'Mapel Gabungan', route: 'gabungan.index', icon: 'merge_type' },
        { label: 'Bank Soal', route: 'bs.admin.dashboard', icon: 'quiz', rute: ['bs.admin.*', 'bs.guide'], syarat: 'adminBankSoal' },
        { label: 'Cetak Rapor & Leger', route: 'admin.cetak.index', icon: 'print' },
        { label: 'Notifikasi Guru', route: 'admin.notifikasi.index', icon: 'notifications' },
        { label: 'Kelola Ekstra & BI', route: 'ekstra.kelola', icon: 'sports_kabaddi', rute: ['ekstra.kelola', 'ekstra.anggota'] },
        panggilanMenu,
        { label: 'Audit Trail', route: 'admin.audit-trail.index', icon: 'verified_user' },
    ],
    admin_kurikulum: [
        { label: 'Dashboard & Pengaturan', route: 'admin.dashboard', icon: 'dashboard' },
        { label: 'Piket KBM', route: 'piket.dashboard', icon: 'assignment_ind' },
        { label: 'Kegiatan', route: 'admin.kegiatan.index', icon: 'event' },
        { label: 'Monitoring Jurnal', route: 'admin.jurnal.index', icon: 'fact_check' },
        { label: 'Rekap Kehadiran Guru', route: 'admin.rekap-kehadiran-guru.index', icon: 'how_to_reg' },
        { label: 'Status Penilaian', route: 'bersama.status-penilaian', icon: 'bar_chart' },
        { label: 'Rencana Pembelajaran', route: 'admin.rpp.index', icon: 'folder_open' },
        { label: 'Eligible', route: 'eligible.index', icon: 'workspace_premium', rute: ['eligible-prestasi.*', 'nilai-lama.index', 'admin.nilai-lama.*'] },
        { label: 'Data & Profil Siswa', route: 'admin.siswa.index', icon: 'school', rute: ['admin.siswa.*', 'admin.akun-siswa.*', 'profil-siswa.*'] },
        { label: 'Mapel Gabungan', route: 'gabungan.index', icon: 'merge_type' },
        { label: 'Bank Soal', route: 'bs.admin.dashboard', icon: 'quiz', rute: ['bs.admin.*', 'bs.guide'], syarat: 'adminBankSoal' },
        { label: 'Cetak Rapor & Leger', route: 'admin.cetak.index', icon: 'print' },
        { label: 'Notifikasi Guru', route: 'admin.notifikasi.index', icon: 'notifications' },
        panggilanMenu,
    ],
    admin_kesiswaan: [
        { label: 'Dashboard & Pengaturan', route: 'admin.dashboard', icon: 'dashboard' },
        { label: 'Kegiatan', route: 'admin.kegiatan.index', icon: 'event' },
        { label: 'Aturan Poin & SP', route: 'tatib.aturan-poin.index', icon: 'rule' },
        { label: 'Buku Tata Tertib', route: 'admin.buku-tatib.index', icon: 'menu_book' },
        { label: 'Kelola Ekstra & BI', route: 'ekstra.kelola', icon: 'sports_kabaddi', rute: ['ekstra.kelola', 'ekstra.anggota'] },
        { label: 'Data & Profil Siswa', route: 'admin.siswa.index', icon: 'school', rute: ['admin.siswa.*', 'admin.akun-siswa.*', 'profil-siswa.*'] },
        panggilanMenu,
    ],
    guru: [
        { label: 'Dashboard', route: 'guru.dashboard', icon: 'dashboard' },
        { label: 'Jurnal Mengajar', route: 'guru.jurnal.index', icon: 'edit_calendar' },
        { label: 'Tugas Pengganti', route: 'guru.tugas.index', icon: 'assignment_late' },
        { label: 'Dispensasi Siswa', route: 'guru.dispensasi.index', icon: 'event_available' },
        { label: 'Materi & Tujuan', route: 'guru.materi.index', icon: 'menu_book' },
        { label: 'Rencana Pembelajaran', route: 'guru.rpp.index', icon: 'upload_file' },
        { label: 'LKPD', route: 'guru.modul-ajar.index', icon: 'auto_stories' },
        { label: 'Input Nilai', route: 'guru.input-nilai.index', icon: 'edit_note' },
        { label: 'Bank Soal', route: 'bs.teacher.dashboard', icon: 'quiz', rute: ['bs.teacher.*', 'bs.guide'] },
        { label: 'Telaah Soal (Validator)', route: 'bs.validator.dashboard', icon: 'rule', rute: ['bs.validator.*'], syarat: 'validatorSoal' },
        { label: 'Mapel Gabungan', route: 'gabungan.index', icon: 'merge_type', syarat: 'gabungan' },
        { label: 'Status Penilaian', route: 'guru.status-penilaian.index', icon: 'assignment_turned_in' },
        { label: 'Eligible', route: 'eligible.index', icon: 'workspace_premium', rute: ['eligible-prestasi.*', 'nilai-lama.index', 'admin.nilai-lama.*'], syarat: 'eligible' },
        { label: 'Kelas Saya (Wali)', route: 'rekap.kelas', icon: 'groups', syarat: 'waliKelas' },
        { label: 'Jurnal Pembinaan Wali', route: 'guru.pembinaan.index', icon: 'diversity_3', syarat: 'waliKelas' },
        { label: 'Verifikasi Prestasi', route: 'guru.prestasi.index', icon: 'emoji_events', syarat: 'waliKelas' },
        { label: 'Profil Siswa', route: 'profil-siswa.index', icon: 'person_search', syarat: 'waliKelas' },
        panggilanMenu,
        tamuMenu,
    ],
    tatib: [
        { label: 'Dashboard Kesiswaan', route: 'tatib.dashboard', icon: 'shield_person' },
        { label: 'Verifikasi Kehadiran', route: 'tatib.kehadiran.index', icon: 'how_to_reg' },
        { label: 'Buku Tamu Izin', route: 'buku-tamu.index', icon: 'menu_book' },
        { label: 'Siswa Terlambat', route: 'terlambat.index', icon: 'alarm' },
        { label: 'Siswa Dijemput', route: 'penjemputan.index', icon: 'directions_car' },
        { label: 'Catat Pelanggaran', route: 'tatib.pelanggaran.index', icon: 'gavel' },
        { label: 'Prestasi Siswa', route: 'tatib.prestasi.index', icon: 'emoji_events' },
        { label: 'Rekap Kelas', route: 'rekap.kelas', icon: 'summarize' },
        { label: 'Konfirmasi Ekstra & BI', route: 'tatib.ekstra.index', icon: 'sports_kabaddi' },
        { label: 'Aturan Poin & SP', route: 'tatib.aturan-poin.index', icon: 'rule' },
        panggilanMenu,
    ],
    ekstra_bi: [
        { label: 'Kegiatan Saya', route: 'ekstra.index', icon: 'sports_kabaddi', rute: ['ekstra.index', 'ekstra.show'] },
    ],
    piket: [
        { label: 'Piket KBM', route: 'piket.dashboard', icon: 'assignment_ind' },
        { label: 'Siswa Dijemput', route: 'penjemputan.index', icon: 'directions_car' },
        { label: 'Buku Tamu', route: 'tamu.index', icon: 'menu_book' },
    ],
    bk: [
        { label: 'Dashboard BK', route: 'bk.dashboard', icon: 'psychology' },
        { label: 'Rujukan Wali Kelas', route: 'bk.rujukan.index', icon: 'support_agent' },
        { label: 'Pembinaan Wali Kelas', route: 'bersama.pembinaan-wali', icon: 'diversity_3' },
        { label: 'Rekap Kelas', route: 'rekap.kelas', icon: 'summarize' },
        panggilanMenu,
        tamuMenu,
        { label: 'Status Penilaian', route: 'bersama.status-penilaian', icon: 'bar_chart' },
        { label: 'Eligible', route: 'eligible.index', icon: 'workspace_premium', rute: ['eligible-prestasi.*', 'nilai-lama.index', 'admin.nilai-lama.*'] },
        { label: 'Profil Siswa', route: 'profil-siswa.index', icon: 'person_search' },
    ],
    kepala_sekolah: [
        { label: 'Pembinaan Wali Kelas', route: 'bersama.pembinaan-wali', icon: 'diversity_3' },
        { label: 'Status Penilaian', route: 'bersama.status-penilaian', icon: 'bar_chart' },
        { label: 'Eligible', route: 'eligible.index', icon: 'workspace_premium', rute: ['eligible-prestasi.*', 'nilai-lama.index', 'admin.nilai-lama.*'] },
        { label: 'Profil Siswa', route: 'profil-siswa.index', icon: 'person_search' },
        panggilanMenu,
        tamuMenu,
    ],
    validator_soal: [
        { label: 'Telaah Soal', route: 'bs.validator.dashboard', icon: 'rule', rute: ['bs.validator.*', 'bs.guide'] },
    ],
    siswa: [
        { label: 'Beranda', route: 'portal.dashboard', icon: 'home' },
        { label: 'Kehadiran', route: 'portal.kehadiran', icon: 'event_available' },
        { label: 'Tugas', route: 'portal.tugas', icon: 'assignment' },
        { label: 'LKPD', route: 'portal.modul-ajar', icon: 'auto_stories' },
        { label: 'Pelanggaran', route: 'portal.pelanggaran', icon: 'gavel' },
        { label: 'Buku Tata Tertib', route: 'portal.aturan', icon: 'menu_book' },
        { label: 'Prestasi', route: 'portal.prestasi', icon: 'emoji_events' },
        { label: 'Nilai', route: 'portal.nilai', icon: 'grade' },
    ],
    orang_tua: [
        { label: 'Beranda', route: 'portal.dashboard', icon: 'home' },
        { label: 'Kehadiran', route: 'portal.kehadiran', icon: 'event_available' },
        { label: 'Tugas', route: 'portal.tugas', icon: 'assignment' },
        { label: 'LKPD', route: 'portal.modul-ajar', icon: 'auto_stories' },
        { label: 'Pelanggaran', route: 'portal.pelanggaran', icon: 'gavel' },
        { label: 'Buku Tata Tertib', route: 'portal.aturan', icon: 'menu_book' },
        { label: 'Prestasi', route: 'portal.prestasi', icon: 'emoji_events' },
        { label: 'Nilai', route: 'portal.nilai', icon: 'grade' },
    ],
};

// Guru didahulukan: akun guru + peran lain tampil sebagai guru secara default.
const urutanRole = ['guru', 'admin', 'admin_kurikulum', 'admin_kesiswaan', 'tatib', 'bk', 'piket', 'ekstra_bi', 'kepala_sekolah', 'validator_soal', 'siswa', 'orang_tua'];

// Menu dibedakan per role. Pengguna dengan beberapa role (mis. guru + tatib) memakai pengalih role:
// hanya menu role yang aktif yang ditampilkan.
// Validator soal tidak ditampilkan sebagai pilihan "Masuk sebagai": menu Telaah Soal sudah ada di bawah Bank Soal pada peran guru.
// Pengecualian: akun yang hanya berperan validator soal tetap memakai menunya sendiri.
const rolesUser = computed(() => {
    const semua = urutanRole.filter((x) => (user.value?.roles ?? []).includes(x) && roleMenus[x]);
    const tanpaValidator = semua.filter((x) => x !== 'validator_soal');

    return tanpaValidator.length ? tanpaValidator : semua;
});
const roleAktif = ref(null);

const roleIkon = {
    admin: 'admin_panel_settings',
    admin_kurikulum: 'calendar_view_week',
    admin_kesiswaan: 'diversity_1',
    guru: 'co_present',
    tatib: 'shield_person',
    bk: 'psychology',
    piket: 'assignment_ind',
    ekstra_bi: 'sports_kabaddi',
    kepala_sekolah: 'workspace_premium',
    validator_soal: 'quiz',
    siswa: 'backpack',
    orang_tua: 'family_restroom',
};

function menuRole(r) {
    return (roleMenus[r] ?? []).filter(
        (item) => !(item.syarat === 'waliKelas' && !page.props.waliKelas) && !(item.syarat === 'adminBankSoal' && !page.props.adalahAdminBankSoal) && !(item.syarat === 'adminUtama' && !page.props.adalahAdminUtama) && !(item.syarat === 'eligible' && !page.props.aksesEligible) && !(item.syarat === 'gabungan' && !page.props.aksesGabungan) && !(item.syarat === 'validatorSoal' && !page.props.adalahValidatorSoal)
    );
}

function aktif(m) {
    return route().current(m.route) || (m.rute ?? []).some((x) => route().current(x));
}

function halamanDiMenu(r) {
    return menuRole(r).some((m) => aktif(m));
}

function sinkronRole() {
    const daftar = rolesUser.value;
    let simpan = null;
    try { simpan = localStorage.getItem('santoso-role-aktif'); } catch (e) { /* abaikan */ }

    // Peran pilihan: yang sedang aktif, atau yang tersimpan (layout dibuat ulang tiap pindah halaman).
    const pilihan = roleAktif.value && daftar.includes(roleAktif.value) ? roleAktif.value : (daftar.includes(simpan) ? simpan : null);

    // Halaman bersama (mis. Panggilan, Status Penilaian) ada di menu beberapa peran: tetap pada peran pilihan.
    // Hanya bila halaman bukan milik peran pilihan, pindah ke peran yang memuatnya.
    let baru;
    if (pilihan && halamanDiMenu(pilihan)) baru = pilihan;
    else baru = daftar.find(halamanDiMenu) ?? pilihan ?? daftar[0] ?? null;

    roleAktif.value = baru;
    if (baru && baru !== simpan) {
        try { localStorage.setItem('santoso-role-aktif', baru); } catch (e) { /* abaikan */ }
    }
}

function pilihRole(r) {
    roleAktif.value = r;
    try { localStorage.setItem('santoso-role-aktif', r); } catch (e) { /* abaikan */ }
    const pertama = menuRole(r)[0];
    if (pertama) router.visit(route(pertama.route));
}

sinkronRole();
watch(() => page.url, () => {
    sidebarOpen.value = false;
    sinkronRole();
});

const menuItems = computed(() => (roleAktif.value ? menuRole(roleAktif.value) : []));

// Navigasi bawah (ponsel): maksimal 5 slot; bila menu lebih banyak, 4 menu pertama + tombol "Menu" untuk daftar lengkap.
const menuBawah = computed(() => (menuItems.value.length > 5 ? menuItems.value.slice(0, 4) : menuItems.value));
const menuLainnya = computed(() => menuItems.value.length > 5);
const lainnyaAktif = computed(() => menuLainnya.value && !menuBawah.value.some((m) => aktif(m)) && menuItems.value.some((m) => aktif(m)));

const roleLabels = {
    admin: 'Admin Utama',
    admin_kurikulum: 'Admin Kurikulum',
    admin_kesiswaan: 'Admin Kesiswaan',
    guru: 'Guru',
    tatib: 'Petugas Tatib',
    bk: 'Guru BK',
    piket: 'Piket KBM',
    ekstra_bi: 'Ekstra dan BI',
    kepala_sekolah: 'Kepala Sekolah',
    validator_soal: 'Validator Soal',
    siswa: 'Siswa',
    orang_tua: 'Orang Tua',
};

const roleLabel = computed(() => roleLabels[roleAktif.value] ?? '');

const initials = computed(() => {
    const nama = user.value?.nama ?? '';
    return nama
        .split(' ')
        .slice(0, 2)
        .map((s) => s.charAt(0).toUpperCase())
        .join('');
});
</script>

<template>
    <div class="fixed inset-0 flex overflow-hidden bg-[#F1F5F9]">
        <Head v-if="title" :title="title" />

        <aside
            class="hidden w-72 flex-col bg-white transition-all duration-200 ease-in-out lg:flex lg:border-r lg:border-neutral-200"
            :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'"
        >
            <div class="flex items-center gap-3 border-b border-neutral-200 p-4" :class="sidebarCollapsed ? 'lg:justify-center' : ''">
                <LogoSantoso class="shrink-0 text-[2.5rem]" />
                <div :class="sidebarCollapsed ? 'lg:hidden' : ''">
                    <p class="logo-kata text-[1.55rem] leading-none text-primary-900">SANTOS<span class="logo-o">o</span></p>
                    <p class="text-xs text-neutral-500">{{ roleLabel }}</p>
                </div>
            </div>

            <nav class="tanpa-scrollbar flex-1 space-y-1 overflow-y-auto p-4">
                <Link
                    v-for="item in menuItems"
                    :key="item.route"
                    :href="route(item.route, item.params)"
                    :title="sidebarCollapsed ? item.label : null"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition-colors"
                    :class="[
                        aktif(item)
                            ? 'bg-primary-50 font-bold text-primary-900'
                            : 'text-neutral-600 hover:bg-neutral-50 hover:text-primary-700',
                        sidebarCollapsed ? 'lg:justify-center lg:px-2' : '',
                    ]"
                >
                    <MaterialIcon :name="item.icon" :filled="aktif(item)" />
                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
                </Link>
            </nav>

            <button
                class="hidden shrink-0 items-center justify-center gap-2 border-t border-neutral-200 py-3 text-xs font-medium text-neutral-400 transition-colors hover:bg-neutral-50 hover:text-primary-700 lg:flex"
                @click="toggleCollapse"
            >
                <MaterialIcon :name="sidebarCollapsed ? 'chevron_right' : 'chevron_left'" />
                <span v-if="!sidebarCollapsed">Ciutkan Menu</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="relative z-30 flex h-16 shrink-0 items-center justify-between border-b border-neutral-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-4">

                    <div class="flex items-center gap-2 lg:hidden">
                        <LogoSantoso class="text-[2rem]" />
                        <span class="logo-kata text-[1.35rem] text-primary-900">SANTOS<span class="logo-o">o</span></span>
                    </div>

                    <div class="hidden items-center gap-2 text-sm lg:flex">
                        <span class="text-neutral-500">{{ tahunAjaranAktif?.nama ?? '-' }}</span>
                        <MaterialIcon name="chevron_right" class="text-neutral-300" />
                        <span class="border-b-2 border-primary-700 pb-1 font-bold capitalize text-primary-900">
                            Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <NotifikasiBell />

                    <div class="relative">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-neutral-100">
                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-900 text-xs font-semibold text-white">
                                {{ initials }}
                            </div>
                            <div class="hidden text-left sm:block">
                                <p class="text-sm font-medium leading-tight text-neutral-800">{{ user?.nama }}</p>
                                <p class="text-xs leading-tight text-neutral-400">{{ roleLabel }}</p>
                            </div>
                        </button>

                        <div v-if="userMenuOpen" class="fixed inset-0 z-40" @click="userMenuOpen = false"></div>
                        <div
                            v-show="userMenuOpen"
                            class="absolute right-0 z-50 mt-2 max-h-[80vh] w-64 overflow-y-auto rounded-lg border border-neutral-200 bg-white py-1 shadow-lg"
                            @click="userMenuOpen = false"
                        >
                            <Link :href="route('profile.edit')" class="flex items-center gap-2 px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-50">
                                <MaterialIcon name="account_circle" /> Profil
                            </Link>
                            <div v-if="rolesUser.length > 1" class="border-t border-neutral-100 py-1">
                                <p class="px-3 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-neutral-400">Masuk sebagai</p>
                                <button
                                    v-for="r in rolesUser"
                                    :key="r"
                                    type="button"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors"
                                    :class="r === roleAktif ? 'bg-primary-50 font-semibold text-primary-900' : 'text-neutral-700 hover:bg-neutral-50'"
                                    @click="pilihRole(r)"
                                >
                                    <MaterialIcon :name="roleIkon[r]" class="text-lg" />
                                    <span class="flex-1">{{ roleLabels[r] }}</span>
                                    <MaterialIcon v-if="r === roleAktif" name="check" class="text-base text-primary-900" />
                                </button>
                            </div>
                            <div v-if="page.props.adalahAdminUtama && !beralihAkun" class="border-t border-neutral-100"></div>
                            <Link v-if="page.props.adalahAdminUtama && !beralihAkun" :href="route('admin.beralih-akun.index')" class="flex items-center gap-2 px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-50">
                                <MaterialIcon name="switch_account" /> Masuk sebagai pengguna lain
                            </Link>
                            <div class="border-t border-neutral-100"></div>
                            <Link :href="route('logout')" method="post" as="button" class="flex w-full items-center gap-2 px-3 py-2 text-sm text-danger hover:bg-red-50">
                                <MaterialIcon name="logout" /> Keluar
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <div v-if="beralihAkun" class="flex shrink-0 flex-wrap items-center justify-between gap-2 bg-amber-500 px-4 py-2 text-sm font-medium text-white sm:px-6">
                <span class="flex items-center gap-2">
                    <MaterialIcon name="switch_account" class="text-lg" />
                    Anda sedang masuk sebagai <strong>{{ user?.nama }}</strong> ({{ roleLabel }}) &middot; admin: {{ beralihAkun.admin_nama }}
                </span>
                <Link :href="route('beralih-akun.kembali')" method="post" as="button" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1 text-xs font-semibold text-amber-700 shadow-sm transition-colors hover:bg-amber-50">
                    <MaterialIcon name="undo" class="text-base" />
                    Kembali ke Admin
                </Link>
            </div>

            <main class="flex-1 overflow-y-auto">
                <PengingatBanner />
                <FlashMessage />
                <slot />
            </main>

            <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-neutral-900/40 lg:hidden" @click="sidebarOpen = false"></div>

            <!-- Navigasi bawah khusus ponsel -->
            <nav class="relative z-40 flex shrink-0 border-t border-neutral-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_12px_rgba(15,23,42,0.06)] lg:hidden" aria-label="Menu utama">
                <!-- Lembar menu: muncul di atas bilah bawah -->
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="translate-y-4 opacity-0"
                    enter-to-class="translate-y-0 opacity-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="translate-y-0 opacity-100"
                    leave-to-class="translate-y-4 opacity-0"
                >
                    <div v-if="sidebarOpen" class="absolute inset-x-0 bottom-full z-40 max-h-[70vh] overflow-y-auto rounded-t-3xl border border-b-0 border-neutral-200 bg-white p-4 shadow-[0_-12px_32px_rgba(15,23,42,0.18)]">
                        <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-neutral-200"></div>
                        <p class="mb-3 px-1 text-xs font-semibold uppercase tracking-wider text-neutral-400">Semua menu &middot; {{ roleLabel }}</p>
                        <div class="grid grid-cols-3 gap-2">
                            <Link
                                v-for="item in menuItems"
                                :key="item.route"
                                :href="route(item.route, item.params)"
                                class="flex flex-col items-center gap-1.5 rounded-2xl border px-2 py-3 text-center text-[11px] font-medium leading-tight transition-colors"
                                :class="aktif(item) ? 'border-primary-200 bg-primary-50 text-primary-900' : 'border-neutral-100 bg-neutral-50 text-neutral-600 active:bg-primary-50'"
                            >
                                <MaterialIcon :name="item.icon" :filled="aktif(item)" class="text-2xl" />
                                <span class="line-clamp-2">{{ item.label }}</span>
                            </Link>
                        </div>
                    </div>
                </Transition>

                <Link
                    v-for="item in menuBawah"
                    :key="item.route"
                    :href="route(item.route, item.params)"
                    class="flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 pb-1.5 pt-2 text-[10px] font-medium transition-colors"
                    :class="aktif(item) ? 'text-primary-900' : 'text-neutral-500'"
                >
                    <span class="flex h-7 w-12 items-center justify-center rounded-full transition-colors" :class="aktif(item) ? 'bg-primary-50' : ''">
                        <MaterialIcon :name="item.icon" :filled="aktif(item)" class="text-[22px]" />
                    </span>
                    <span class="line-clamp-2 min-h-[2.1em] w-full break-words text-center leading-[1.05rem]" :class="aktif(item) ? 'font-bold' : ''">{{ item.label }}</span>
                </Link>
                <button
                    v-if="menuLainnya"
                    type="button"
                    class="flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 pb-1.5 pt-2 text-[10px] font-medium"
                    :class="lainnyaAktif ? 'text-primary-900' : 'text-neutral-500'"
                    @click="sidebarOpen = !sidebarOpen"
                >
                    <span class="flex h-7 w-12 items-center justify-center rounded-full" :class="lainnyaAktif || sidebarOpen ? 'bg-primary-50' : ''"><MaterialIcon :name="sidebarOpen ? 'close' : 'apps'" class="text-[22px]" /></span>
                    <span>Menu</span>
                </button>
            </nav>
        </div>
    </div>
</template>