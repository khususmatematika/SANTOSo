<script setup>
import { computed, ref, reactive } from 'vue';
import { Link, usePage, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    labelHariIni: String,
    jadwalHariIni: { type: Array, default: () => [] },
    rekapJurnal: Object,
    jadwalMingguan: { type: Array, default: () => [] },
    permintaanJadwal: { type: Array, default: () => [] },
    hariList: { type: Object, default: () => ({}) },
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

// ---- Jadwal mengajar mingguan + pengajuan perubahan (perlu persetujuan admin) ----
const hariIni_ = new Date().getDay();
const jadwalHari = (h) => props.jadwalMingguan.filter((j) => j.hari === h);
const ajukan = ref(null);
const formUbah = useForm({ hari: 1, jam_mulai: '', jam_selesai: '', ruang: '', alasan: '' });

function bukaAjuan(j) {
    ajukan.value = j;
    formUbah.reset();
    formUbah.clearErrors();
    formUbah.hari = j.hari;
    formUbah.jam_mulai = j.jam_mulai;
    formUbah.jam_selesai = j.jam_selesai;
    formUbah.ruang = j.ruang ?? '';
}

function kirimAjuan() {
    formUbah.post(route('guru.jadwal.perubahan.store', ajukan.value.id), { preserveScroll: true, onSuccess: () => (ajukan.value = null) });
}

function batalAjuan(p) {
    if (confirm('Batalkan pengajuan ini?')) useForm({}).delete(route('guru.jadwal.perubahan.batal', p.id), { preserveScroll: true });
}

const STATUS_AJUAN = {
    menunggu: ['Menunggu admin', 'bg-amber-100 text-amber-700'],
    disetujui: ['Disetujui', 'bg-green-100 text-green-700'],
    ditolak: ['Ditolak', 'bg-red-100 text-red-700'],
    dibatalkan: ['Dibatalkan', 'bg-neutral-100 text-neutral-500'],
};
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

            <section class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold tracking-tight text-neutral-900">Jadwal Mengajar Saya</h2>
                        <p class="text-sm text-neutral-500">Jadwal semester ini. Jika ada yang keliru, klik ikon kalender untuk mengajukan perubahan; jadwal baru berlaku setelah disetujui admin.</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div v-for="(nama, h) in hariList" :key="h" class="rounded-xl border border-neutral-200 p-3" :class="Number(h) === hariIni_ ? 'border-primary-300 bg-primary-50/40' : ''">
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="font-bold text-neutral-900">{{ nama }}</h3>
                            <span v-if="Number(h) === hariIni_" class="rounded-full bg-primary-900 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Hari ini</span>
                        </div>
                        <p v-if="!jadwalHari(Number(h)).length" class="py-3 text-center text-xs text-neutral-400">Tidak ada jadwal.</p>
                        <div class="space-y-2">
                            <div v-for="j in jadwalHari(Number(h))" :key="j.id" class="rounded-lg border border-neutral-200 bg-white p-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-primary-900">{{ j.jam_mulai }} - {{ j.jam_selesai }}</p>
                                        <p class="font-semibold leading-tight text-neutral-900">{{ j.kelas }}</p>
                                        <p class="break-words text-xs text-neutral-500">{{ j.mata_pelajaran }}<span v-if="j.ruang"> &middot; {{ j.ruang }}</span></p>
                                    </div>
                                    <span v-if="j.menunggu" class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Menunggu</span>
                                    <button v-else type="button" class="shrink-0 rounded-lg p-1.5 text-neutral-500 hover:bg-primary-50 hover:text-primary-700" title="Ajukan perubahan jadwal" aria-label="Ajukan perubahan jadwal" @click="bukaAjuan(j)"><MaterialIcon name="edit_calendar" class="text-lg" /></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="permintaanJadwal.length" class="mt-5 border-t border-neutral-100 pt-4">
                    <h3 class="text-sm font-bold text-neutral-900">Pengajuan Perubahan Terakhir</h3>
                    <ul class="mt-2 space-y-2">
                        <li v-for="p in permintaanJadwal" :key="p.id" class="rounded-xl border border-neutral-200 p-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-neutral-900">{{ p.mapel }}</p>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="STATUS_AJUAN[p.status][1]">{{ STATUS_AJUAN[p.status][0] }}</span>
                            </div>
                            <p class="mt-1 text-neutral-600">{{ p.lama }} &rarr; <b>{{ p.baru }}</b></p>
                            <p class="text-xs text-neutral-500">Alasan: {{ p.alasan }}</p>
                            <p v-if="p.catatan_admin" class="text-xs text-neutral-600">Catatan admin: {{ p.catatan_admin }}</p>
                            <button v-if="p.status === 'menunggu'" type="button" class="mt-2 text-xs font-semibold text-red-600 hover:underline" @click="batalAjuan(p)">Batalkan pengajuan</button>
                        </li>
                    </ul>
                </div>
            </section>

            <div v-if="ajukan" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4" @click.self="ajukan = null">
                <form class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-lg sm:rounded-2xl" @submit.prevent="kirimAjuan">
                    <h3 class="text-lg font-bold text-neutral-900">Ajukan Perubahan Jadwal</h3>
                    <p class="text-sm text-neutral-500">{{ ajukan.mata_pelajaran }} &middot; {{ ajukan.kelas }}<br />Saat ini: {{ ajukan.hari_nama }}, {{ ajukan.jam_mulai }} - {{ ajukan.jam_selesai }}</p>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <label class="col-span-2 text-sm font-semibold text-neutral-700">Hari
                            <select v-model="formUbah.hari" class="input-field mt-1 w-full">
                                <option v-for="(nama, h) in hariList" :key="h" :value="Number(h)">{{ nama }}</option>
                            </select>
                        </label>
                        <label class="text-sm font-semibold text-neutral-700">Jam mulai
                            <input v-model="formUbah.jam_mulai" type="time" class="input-field mt-1 w-full" />
                            <span v-if="formUbah.errors.jam_mulai" class="text-xs text-red-600">{{ formUbah.errors.jam_mulai }}</span>
                        </label>
                        <label class="text-sm font-semibold text-neutral-700">Jam selesai
                            <input v-model="formUbah.jam_selesai" type="time" class="input-field mt-1 w-full" />
                            <span v-if="formUbah.errors.jam_selesai" class="text-xs text-red-600">{{ formUbah.errors.jam_selesai }}</span>
                        </label>
                        <label class="col-span-2 text-sm font-semibold text-neutral-700">Ruang (opsional)
                            <input v-model="formUbah.ruang" type="text" maxlength="50" class="input-field mt-1 w-full" />
                        </label>
                        <label class="col-span-2 text-sm font-semibold text-neutral-700">Alasan perubahan
                            <textarea v-model="formUbah.alasan" rows="3" maxlength="500" class="input-field mt-1 w-full" placeholder="Mis. jam di jadwal tertulis bentrok dengan kelas lain."></textarea>
                            <span v-if="formUbah.errors.alasan" class="text-xs text-red-600">{{ formUbah.errors.alasan }}</span>
                        </label>
                    </div>
                    <p v-if="formUbah.errors.perubahan" class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ formUbah.errors.perubahan }}</p>
                    <p class="mt-3 text-xs text-neutral-500">Jadwal tidak langsung berubah. Admin akan memeriksa dan menyetujui atau menolak pengajuan ini.</p>

                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="ajukan = null">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="formUbah.processing">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
