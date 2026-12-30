<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    tanggal: String,
    labelTanggal: String,
    bisaMengingatkan: Boolean,
    adalahHariIni: Boolean,
    hariLibur: Boolean,
    ringkasan: Object,
    guru: Array,
    jamPelajaran: { type: Array, default: () => [] },
});

const tgl = ref(props.tanggal);
const cari = ref('');
const filter = ref('semua');
const terbuka = reactive({});

function muatTanggal(t) {
    tgl.value = t;
    router.get(route('piket.dashboard'), { tanggal: t }, { preserveState: true, replace: true });
}

function geser(hari) {
    const d = new Date(tgl.value + 'T00:00:00');
    d.setDate(d.getDate() + hari);
    const p = (n) => String(n).padStart(2, '0');
    muatTanggal(`${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`);
}

const STATUS_GURU = [
    ['hadir', 'Hadir'],
    ['sakit', 'Sakit'],
    ['izin', 'Izin'],
    ['dinas_luar', 'Dinas luar'],
    ['tanpa_keterangan', 'Tanpa keterangan'],
];

// Status guru (dihitung server): default HADIR; berhalangan bila kirim tugas / dicatat sakit, izin, dinas luar
const STATUS = {
    hadir: { label: 'Hadir', ikon: 'check_circle', pill: 'bg-green-100 text-green-700', garis: 'border-l-green-500', titik: 'bg-green-500' },
    berhalangan: { label: 'Berhalangan', ikon: 'assignment_late', pill: 'bg-amber-100 text-amber-700', garis: 'border-l-amber-500', titik: 'bg-amber-500' },
    belum_isi: { label: 'Belum mengisi jurnal', ikon: 'error', pill: 'bg-red-100 text-red-700', garis: 'border-l-red-500', titik: 'bg-red-500' },
    berlangsung: { label: 'Sedang mengajar', ikon: 'play_circle', pill: 'bg-blue-100 text-blue-700', garis: 'border-l-blue-500', titik: 'bg-blue-500' },
    belum_mulai: { label: 'Belum mulai', ikon: 'schedule', pill: 'bg-neutral-100 text-neutral-500', garis: 'border-l-neutral-300', titik: 'bg-neutral-300' },
};

const STATUS_SESI = {
    terisi: ['Jurnal terisi', 'text-green-700', 'bg-green-500'],
    tugas: ['Tugas dikirim', 'text-amber-700', 'bg-amber-500'],
    terlambat: ['Belum diisi', 'text-red-700', 'bg-red-500'],
    berlangsung: ['Berlangsung', 'text-blue-700', 'bg-blue-500'],
    belum_mulai: ['Belum mulai', 'text-neutral-400', 'bg-neutral-300'],
};

const FILTER = [
    ['semua', 'Semua'],
    ['hadir', 'Hadir'],
    ['berhalangan', 'Berhalangan'],
    ['belum_isi', 'Jurnal belum diisi'],
];

const tersaring = computed(() =>
    props.guru.filter((g) => {
        if (cari.value && !g.nama.toLowerCase().includes(cari.value.toLowerCase())) return false;
        if (filter.value === 'semua') return true;
        if (filter.value === 'belum_isi') return g.status === 'hadir' && g.terlambat > 0;
        return g.status === filter.value;
    })
);

const jumlahFilter = (k) => (k === 'semua' ? props.guru.length : k === 'belum_isi' ? props.guru.filter((g) => g.status === 'hadir' && g.terlambat > 0).length : props.guru.filter((g) => g.status === k).length);

// Tampilan: per guru atau per jam pelajaran (siapa yang belum mengisi jurnal pada jam tertentu).
const tampilan = ref('guru');
const slotDipilih = ref(null);
const filterJam = ref('semua');

const sesiSemua = computed(() =>
    props.guru.flatMap((g) => g.sesi.map((s) => ({ ...s, guru_id: g.guru_id, guru_status: g.status, bisa_diingatkan: g.bisa_diingatkan })))
);

// Jam pelajaran mengikuti bel sekolah hari itu (config/santoso.php). Celah antar jam = istirahat.
// Sesi yang berlangsung lebih dari satu jam tampil di setiap jam ke- yang dilewatinya.
const hm = (j) => [j.slice(0, 5), j.slice(8, 13)];
const slotList = computed(() => {
    const semua = sesiSemua.value;
    const dipakai = new Set();
    let akhirSebelumnya = null;
    const hasil = props.jamPelajaran.map((jp) => {
        const sesi = semua.filter((s) => {
            const [m, e] = hm(s.jam);
            const kena = m < jp.selesai && e > jp.mulai;
            if (kena) dipakai.add(s);
            return kena;
        });
        const jeda = akhirSebelumnya && jp.mulai > akhirSebelumnya ? `${akhirSebelumnya} - ${jp.mulai}` : null;
        akhirSebelumnya = jp.selesai;
        return {
            jam: `${jp.mulai} - ${jp.selesai}`,
            nomor: jp.nomor,
            istirahat: jeda,
            total: sesi.length,
            belum: sesi.filter((x) => x.status === 'terlambat').length,
            terisi: sesi.filter((x) => x.status === 'terisi' || x.status === 'tugas').length,
            sesi,
        };
    });

    // Sesi di luar jam bel (jadwal tidak biasa) tetap tampil sendiri agar tidak hilang.
    const sisa = semua.filter((s) => !dipakai.has(s));
    const peta = new Map();
    sisa.forEach((s) => peta.set(s.jam, [...(peta.get(s.jam) ?? []), s]));
    [...peta.entries()].forEach(([jam, sesi]) =>
        hasil.push({ jam, nomor: null, istirahat: null, total: sesi.length, belum: sesi.filter((x) => x.status === 'terlambat').length, terisi: sesi.filter((x) => x.status === 'terisi' || x.status === 'tugas').length, sesi })
    );

    return hasil;
});

function slotOtomatis() {
    const list = slotList.value;
    if (!list.length) return null;
    if (props.adalahHariIni) {
        const n = new Date();
        const hhmm = `${String(n.getHours()).padStart(2, '0')}:${String(n.getMinutes()).padStart(2, '0')}`;
        const sedang = list.find((x) => x.jam.slice(0, 5) <= hhmm && hhmm <= x.jam.slice(8, 13));
        if (sedang) return sedang.jam;
    }
    return (list.find((x) => x.belum > 0) ?? list[0]).jam;
}

const slotAktif = computed(() => slotList.value.find((x) => x.jam === slotDipilih.value) ?? slotList.value.find((x) => x.jam === slotOtomatis()) ?? null);

const sesiSlot = computed(() => {
    const q = cari.value.trim().toLowerCase();
    return (slotAktif.value?.sesi ?? [])
        .filter((x) => (filterJam.value === 'semua' ? true : filterJam.value === 'belum' ? x.status === 'terlambat' : x.status === 'terisi' || x.status === 'tugas'))
        .filter((x) => !q || x.guru_nama.toLowerCase().includes(q) || x.kelas.toLowerCase().includes(q) || x.mata_pelajaran.toLowerCase().includes(q))
        .sort((a, b) => a.kelas.localeCompare(b.kelas, 'id', { numeric: true }));
});

const persenJurnal = computed(() => (props.ringkasan.total ? Math.round(((props.ringkasan.terisi + props.ringkasan.tugas) / props.ringkasan.total) * 100) : 0));

// Edit catatan kehadiran manual
const edit = reactive({});

watch(
    () => props.guru,
    (rows) => {
        rows.forEach((g) => {
            edit[g.guru_id] = { status: g.kehadiran?.status ?? '', keterangan: g.kehadiran?.keterangan ?? '' };
        });
    },
    { immediate: true }
);

function berubah(g) {
    const e = edit[g.guru_id];
    return e && (e.status !== (g.kehadiran?.status ?? '') || (e.keterangan ?? '') !== (g.kehadiran?.keterangan ?? ''));
}

function simpan(g) {
    const e = edit[g.guru_id];
    router.put(route('piket.kehadiran-guru.simpan'), { guru_id: g.guru_id, tanggal: props.tanggal, status: e.status || null, keterangan: e.keterangan || null }, { preserveScroll: true });
}

function ingatkan(g) {
    router.post(route('piket.ingatkan'), { guru_id: g.guru_id, tanggal: props.tanggal }, { preserveScroll: true });
}

function ingatkanSemua() {
    if (!confirm(`Kirim pengingat ke ${props.ringkasan.guru_perlu_diingatkan} guru yang belum mengisi jurnal?`)) return;
    router.post(route('piket.ingatkan-semua'), { tanggal: props.tanggal }, { preserveScroll: true });
}

function inisial(nama) {
    return (nama || '?').replace(/^(Drs?\.|Dra\.)\s*/i, '').split(/\s+/).filter(Boolean).slice(0, 2).map((s) => s[0]).join('').toUpperCase();
}

// Perbarui otomatis tiap 60 detik saat melihat hari ini (tanpa mengganggu isian).
let timer = null;
onMounted(() => {
    timer = setInterval(() => {
        const sedangMengedit = props.guru.some((g) => berubah(g));
        if (props.adalahHariIni && !document.hidden && !sedangMengedit) {
            router.reload({ only: ['guru', 'ringkasan'], preserveScroll: true, preserveState: true });
        }
    }, 60000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <AppLayout title="Piket KBM">
        <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Piket KBM</h1>
                    <p class="mt-1 flex items-center gap-2 text-sm text-neutral-500">
                        {{ labelTanggal }}
                        <span v-if="adalahHariIni" class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-success"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-success"></span> Langsung</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center overflow-hidden rounded-lg border border-neutral-300 bg-white shadow-sm">
                        <button type="button" class="px-2.5 py-2 text-neutral-500 hover:bg-neutral-50" title="Hari sebelumnya" @click="geser(-1)"><MaterialIcon name="chevron_left" /></button>
                        <input v-model="tgl" type="date" class="border-0 py-2 text-sm focus:ring-0" @change="muatTanggal(tgl)" />
                        <button type="button" class="px-2.5 py-2 text-neutral-500 hover:bg-neutral-50" title="Hari berikutnya" @click="geser(1)"><MaterialIcon name="chevron_right" /></button>
                    </div>
                    <button v-if="!adalahHariIni" type="button" class="btn-secondary" @click="muatTanggal(new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10))">Hari ini</button>
                    <button v-if="bisaMengingatkan && ringkasan.guru_perlu_diingatkan" type="button" class="btn-primary" @click="ingatkanSemua">
                        <MaterialIcon name="notifications_active" class="text-lg" /> Ingatkan {{ ringkasan.guru_perlu_diingatkan }} guru
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-50 text-success"><MaterialIcon name="how_to_reg" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold leading-none text-neutral-900">{{ ringkasan.guru_hadir }}<span class="text-sm font-medium text-neutral-400"> / {{ ringkasan.guru_total }}</span></p><p class="mt-1 text-xs text-neutral-500">Guru hadir</p></div>
                </div>
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><MaterialIcon name="assignment_late" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold leading-none text-neutral-900">{{ ringkasan.guru_berhalangan }}</p><p class="mt-1 text-xs text-neutral-500">Berhalangan ({{ ringkasan.tugas }} sesi bertugas)</p></div>
                </div>
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-danger"><MaterialIcon name="error" class="text-2xl" /></span>
                    <div><p class="text-2xl font-bold leading-none text-neutral-900">{{ ringkasan.guru_belum_isi }}</p><p class="mt-1 text-xs text-neutral-500">Hadir, jurnal belum diisi</p></div>
                </div>
                <div class="card p-4">
                    <div class="flex items-baseline justify-between"><p class="text-2xl font-bold leading-none text-neutral-900">{{ persenJurnal }}%</p><p class="text-xs text-neutral-500">{{ ringkasan.terisi + ringkasan.tugas }} / {{ ringkasan.total }} sesi tertangani</p></div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-primary-900 transition-all" :style="{ width: persenJurnal + '%' }" /></div>
                    <p class="mt-1.5 text-xs text-neutral-400">Jurnal terisi atau tugas terkirim</p>
                </div>
            </div>

            <p v-if="hariLibur" class="card py-12 text-center text-sm text-neutral-500">Hari Minggu bukan hari sekolah.</p>
            <p v-else-if="!guru.length" class="card py-12 text-center text-sm text-neutral-500">Tidak ada jadwal mengajar pada tanggal ini.</p>

            <template v-else>
                <div class="inline-flex rounded-lg border border-neutral-200 bg-neutral-50 p-1">
                    <button
                        v-for="t in [{ v: 'guru', l: 'Per Guru', i: 'person' }, { v: 'jam', l: 'Per Jam Pelajaran', i: 'schedule' }]"
                        :key="t.v"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md px-4 py-1.5 text-sm font-medium transition"
                        :class="tampilan === t.v ? 'bg-white text-primary-900 shadow-sm' : 'text-neutral-500 hover:text-neutral-800'"
                        @click="tampilan = t.v"
                    ><MaterialIcon :name="t.i" class="text-base" /> {{ t.l }}</button>
                </div>

                <div v-if="tampilan === 'jam'" class="space-y-4">
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                        <template v-for="sl in slotList" :key="sl.jam">
                        <span v-if="sl.istirahat" class="flex shrink-0 flex-col items-center justify-center rounded-xl border border-dashed border-amber-300 bg-amber-50 px-3 py-2 text-center text-amber-700">
                            <MaterialIcon name="free_breakfast" class="text-base" />
                            <span class="text-[11px] font-bold uppercase">Istirahat</span>
                            <span class="text-xs font-semibold">{{ sl.istirahat }}</span>
                        </span>
                        <button
                            type="button"
                            class="shrink-0 rounded-xl border px-3.5 py-2 text-left transition"
                            :class="slotAktif?.jam === sl.jam ? 'border-primary-900 bg-primary-900 text-white shadow-sm' : 'border-neutral-200 bg-white text-neutral-700 hover:border-primary-200 hover:bg-primary-50'"
                            @click="slotDipilih = sl.jam"
                        >
                            <span class="block text-[11px] font-semibold uppercase tracking-wide opacity-70">{{ sl.nomor ? 'Jam ke-' + sl.nomor : (sl.jam.startsWith('06:30 - 08:00') ? 'Kegiatan pagi' : 'Lainnya') }}</span>
                            <span class="block text-sm font-bold">{{ sl.jam }}</span>
                            <span class="mt-0.5 flex items-center gap-1.5 text-[11px]">
                                <span v-if="sl.belum" class="rounded-full px-1.5 py-0.5 font-bold" :class="slotAktif?.jam === sl.jam ? 'bg-red-500 text-white' : 'bg-red-100 text-red-700'">{{ sl.belum }} belum isi</span>
                                <span v-else class="rounded-full px-1.5 py-0.5 font-semibold" :class="slotAktif?.jam === sl.jam ? 'bg-white/20' : sl.total ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-400'">{{ sl.total ? `${sl.terisi}/${sl.total} tertangani` : 'Tidak ada sesi' }}</span>
                            </span>
                        </button>
                        </template>
                    </div>

                    <div v-if="slotAktif" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="f in [['semua', 'Semua', slotAktif.total], ['belum', 'Belum mengisi', slotAktif.belum], ['sudah', 'Sudah tertangani', slotAktif.terisi]]"
                                :key="f[0]"
                                type="button"
                                class="rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors"
                                :class="filterJam === f[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:border-primary-200 hover:bg-primary-50'"
                                @click="filterJam = f[0]"
                            >{{ f[1] }} <span class="ml-1 opacity-70">{{ f[2] }}</span></button>
                        </div>
                        <div class="relative lg:w-72">
                            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                            <input v-model="cari" type="search" class="input-field pl-10" placeholder="Cari guru, kelas, atau mapel..." />
                        </div>
                    </div>

                    <div v-if="slotAktif" class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card">
                        <div v-for="s in sesiSlot" :key="s.jadwal_id" class="flex flex-wrap items-center gap-3 border-b border-neutral-100 px-4 py-3 last:border-b-0" :class="s.status === 'terlambat' ? 'bg-red-50/50' : ''">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="STATUS_SESI[s.status][2]" />
                            <span class="w-20 shrink-0 text-sm font-bold text-primary-900">{{ s.kelas }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-neutral-800">{{ s.guru_nama }}</p>
                                <p class="truncate text-xs text-neutral-500">{{ s.mata_pelajaran }}</p>
                            </div>
                            <span v-if="s.guru_status === 'berhalangan'" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Guru berhalangan</span>
                            <span class="shrink-0 text-xs font-semibold" :class="STATUS_SESI[s.status][1]">{{ STATUS_SESI[s.status][0] }}</span>
                            <button v-if="bisaMengingatkan && s.status === 'terlambat' && s.bisa_diingatkan" type="button" class="btn-action shrink-0" @click="ingatkan(s)"><MaterialIcon name="notifications_active" class="text-base" /> Ingatkan</button>
                        </div>
                        <p v-if="!sesiSlot.length" class="py-8 text-center text-sm text-neutral-400">Tidak ada sesi pada filter ini.</p>
                    </div>
                </div>

                <div v-if="tampilan === 'guru'" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="f in FILTER"
                            :key="f[0]"
                            type="button"
                            class="rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="filter === f[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:border-primary-200 hover:bg-primary-50'"
                            @click="filter = f[0]"
                        >
                            {{ f[1] }} <span class="ml-1 opacity-70">{{ jumlahFilter(f[0]) }}</span>
                        </button>
                    </div>
                    <div class="relative lg:w-72">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="cari" type="search" class="input-field pl-10" placeholder="Cari nama guru..." />
                    </div>
                </div>

                <div v-if="tampilan === 'guru'" class="grid gap-4 xl:grid-cols-2">
                    <article v-for="g in tersaring" :key="g.guru_id" class="card overflow-hidden border-l-4" :class="STATUS[g.status].garis">
                        <div class="flex items-start gap-3 p-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-900 text-sm font-semibold text-white">{{ inisial(g.nama) }}</span>
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate font-bold text-neutral-900">{{ g.nama }}</h2>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="STATUS[g.status].pill">
                                        <MaterialIcon :name="STATUS[g.status].ikon" class="text-sm" /> {{ STATUS[g.status].label }}
                                    </span>
                                    <span v-if="g.status === 'hadir' && g.terlambat" class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">{{ g.terlambat }} jurnal belum diisi</span>
                                    <span v-if="g.kehadiran && g.status !== 'hadir'" class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs text-neutral-600">{{ STATUS_GURU.find((s) => s[0] === g.kehadiran.status)?.[1] }}</span>
                                </div>
                                <p v-if="g.pengingat" class="mt-1 text-xs text-neutral-500">
                                    Diingatkan {{ g.pengingat.jumlah }}x, terakhir {{ g.pengingat.jam }} &middot;
                                    <span :class="g.pengingat.dibaca ? 'text-green-600' : 'text-orange-600'">{{ g.pengingat.dibaca ? 'sudah dibaca' : 'belum dibaca' }}</span>
                                </p>
                            </div>
                            <button v-if="bisaMengingatkan && g.bisa_diingatkan" type="button" class="btn-action shrink-0" @click="ingatkan(g)"><MaterialIcon name="notifications_active" class="text-base" /> Ingatkan</button>
                        </div>

                        <ul class="space-y-1 border-t border-neutral-100 px-4 py-3">
                            <li v-for="s in g.sesi" :key="s.jadwal_id" class="flex items-center gap-3 text-sm">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="STATUS_SESI[s.status][2]" />
                                <span class="w-24 shrink-0 text-xs font-semibold text-primary-900">{{ s.jam }}</span>
                                <span class="min-w-0 flex-1 truncate text-neutral-800"><b>{{ s.kelas }}</b> <span class="text-neutral-500">{{ s.mata_pelajaran }}</span></span>
                                <span class="shrink-0 text-xs font-medium" :class="STATUS_SESI[s.status][1]">{{ STATUS_SESI[s.status][0] }}</span>
                            </li>
                        </ul>

                        <div v-if="g.tugas.length" class="space-y-2 border-t border-amber-100 bg-amber-50/60 px-4 py-3">
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-amber-800"><MaterialIcon name="assignment" class="text-base" /> Tugas untuk siswa</p>
                            <div v-for="(t, i) in g.tugas" :key="i" class="rounded-lg bg-white p-3 text-sm shadow-sm">
                                <p class="text-xs text-neutral-500">{{ t.kelas }} &middot; {{ t.jam }} &middot; {{ t.alasan }}</p>
                                <p class="font-semibold text-neutral-900">{{ t.judul }}</p>
                                <p class="mt-0.5 line-clamp-2 whitespace-pre-line text-xs text-neutral-600">{{ t.instruksi }}</p>
                                <div v-if="t.lampiran_url || t.tautan" class="mt-1.5 flex flex-wrap gap-3 text-xs font-semibold text-primary-900">
                                    <a v-if="t.lampiran_url" :href="t.lampiran_url" target="_blank" class="hover:underline">{{ t.lampiran_nama }}</a>
                                    <a v-if="t.tautan" :href="t.tautan" target="_blank" rel="noopener" class="hover:underline">Tautan</a>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-neutral-100 px-4 py-2">
                            <button type="button" class="flex w-full items-center justify-between text-xs font-medium text-neutral-500 hover:text-primary-900" @click="terbuka[g.guru_id] = !terbuka[g.guru_id]">
                                Catat kehadiran manual
                                <MaterialIcon :name="terbuka[g.guru_id] ? 'expand_less' : 'expand_more'" class="text-lg" />
                            </button>
                            <div v-if="terbuka[g.guru_id]" class="mt-2 flex flex-col gap-2 pb-2 sm:flex-row">
                                <select v-model="edit[g.guru_id].status" class="input-field sm:w-44">
                                    <option value="">Belum dicatat</option>
                                    <option v-for="s in STATUS_GURU" :key="s[0]" :value="s[0]">{{ s[1] }}</option>
                                </select>
                                <input v-if="edit[g.guru_id].status && edit[g.guru_id].status !== 'hadir'" v-model="edit[g.guru_id].keterangan" type="text" placeholder="Keterangan" class="input-field sm:flex-1" />
                                <button v-if="berubah(g)" type="button" class="btn-primary" @click="simpan(g)">Simpan</button>
                            </div>
                        </div>
                    </article>
                </div>
                <p v-if="tampilan === 'guru' && !tersaring.length" class="py-8 text-center text-sm text-neutral-400">Tidak ada guru pada filter ini.</p>
            </template>
        </div>
    </AppLayout>
</template>
