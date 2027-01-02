<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({ bulan: String, labelBulan: String, kegiatan: Array, kelasList: Array });

const HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const PILIHAN_SASARAN = [
    ['semua', '', 'Semua kelas'],
    ['tingkat', '10', 'Kelas X'],
    ['tingkat', '11', 'Kelas XI'],
    ['tingkat', '12', 'Kelas XII'],
    ['kelas', '', 'Per kelas'],
];

const hariIni = new Date().toISOString().slice(0, 10);
const pad = (n) => String(n).padStart(2, '0');

const bulanAngka = computed(() => {
    const [y, m] = props.bulan.split('-').map(Number);
    return { y, m };
});

const selHari = computed(() => {
    const { y, m } = bulanAngka.value;
    const jumlah = new Date(y, m, 0).getDate();
    const mulai = (new Date(y, m - 1, 1).getDay() + 6) % 7; // Senin = 0
    const grid = [];
    for (let i = 0; i < mulai; i++) grid.push(null);
    for (let d = 1; d <= jumlah; d++) {
        const tgl = `${y}-${pad(m)}-${pad(d)}`;
        grid.push({ d, tgl, items: props.kegiatan.filter((k) => k.tanggal_mulai <= tgl && k.tanggal_selesai >= tgl), akhirPekan: [5, 6].includes((mulai + d - 1) % 7) });
    }
    while (grid.length % 7) grid.push(null);
    return grid;
});

function pindah(delta) {
    const { y, m } = bulanAngka.value;
    const d = new Date(y, m - 1 + delta, 1);
    router.get(route('admin.kegiatan.index'), { bulan: `${d.getFullYear()}-${pad(d.getMonth() + 1)}` }, { preserveScroll: true, preserveState: true });
}

function labelTgl(k) {
    const f = (t) => new Date(t + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    return k.tanggal_mulai === k.tanggal_selesai ? f(k.tanggal_mulai) : `${f(k.tanggal_mulai)} - ${f(k.tanggal_selesai)}`;
}

// ---------- Form ----------
const tampil = ref(false);
const edit = ref(null);
const form = useForm({ nama: '', keterangan: '', tanggal_mulai: '', tanggal_selesai: '', jam_mulai: '07:00', jam_selesai: '10:00', sasaran: 'semua', tingkat: '', kelas_ids: [] });

function buka(k = null, tgl = null) {
    edit.value = k;
    form.clearErrors();
    if (k) {
        form.nama = k.nama; form.keterangan = k.keterangan ?? ''; form.tanggal_mulai = k.tanggal_mulai;
        form.tanggal_selesai = k.tanggal_selesai === k.tanggal_mulai ? '' : k.tanggal_selesai;
        form.jam_mulai = k.jam_mulai; form.jam_selesai = k.jam_selesai; form.sasaran = k.sasaran; form.tingkat = k.tingkat ?? ''; form.kelas_ids = [...k.kelas_ids];
    } else {
        form.reset();
        form.tanggal_mulai = tgl ?? hariIni;
        form.jam_mulai = '07:00'; form.jam_selesai = '10:00'; form.sasaran = 'semua'; form.kelas_ids = [];
    }
    tampil.value = true;
}

function pilihSasaran(p) {
    form.sasaran = p[0];
    form.tingkat = p[1];
}
const aktifSasaran = (p) => form.sasaran === p[0] && (p[0] !== 'tingkat' || form.tingkat === p[1]);

const kelasPerTingkat = computed(() => ['10', '11', '12'].map((t) => ({ tingkat: t, label: { 10: 'X', 11: 'XI', 12: 'XII' }[t], kelas: props.kelasList.filter((k) => k.tingkat === t) })).filter((g) => g.kelas.length));
function toggleTingkat(g) {
    const ids = g.kelas.map((k) => k.id);
    const semua = ids.every((i) => form.kelas_ids.includes(i));
    form.kelas_ids = semua ? form.kelas_ids.filter((i) => !ids.includes(i)) : [...new Set([...form.kelas_ids, ...ids])];
}

function simpan() {
    const opt = { preserveScroll: true, onSuccess: () => (tampil.value = false) };
    if (edit.value) form.put(route('admin.kegiatan.update', edit.value.id), opt);
    else form.post(route('admin.kegiatan.store'), opt);
}
function hapus(k) {
    if (confirm(`Hapus kegiatan "${k.nama}"?`)) router.delete(route('admin.kegiatan.destroy', k.id), { preserveScroll: true });
}
const WARNA = ['bg-blue-100 text-blue-800', 'bg-emerald-100 text-emerald-800', 'bg-amber-100 text-amber-800', 'bg-violet-100 text-violet-800', 'bg-rose-100 text-rose-800'];
const warna = (k) => WARNA[k.id % WARNA.length];
</script>

<template>
    <AppLayout title="Kegiatan">
        <div class="space-y-5 p-4 md:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Kegiatan Sekolah</h1>
                    <p class="mt-1 max-w-2xl text-sm text-neutral-500">Atur kegiatan berdasarkan tanggal, kelas, dan jam. Pada jam yang beririsan dengan jam mengajar, guru tidak wajib mengisi jurnal dan jurnalnya terisi otomatis dengan nama kegiatan.</p>
                </div>
                <button type="button" class="btn-primary inline-flex items-center gap-1.5" @click="buka()"><MaterialIcon name="add" class="text-lg" /> Tambah Kegiatan</button>
            </div>

            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
                <!-- Kalender -->
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b border-neutral-100 px-4 py-3">
                        <button type="button" class="btn-icon" aria-label="Bulan sebelumnya" @click="pindah(-1)"><MaterialIcon name="chevron_left" /></button>
                        <h2 class="text-lg font-bold text-neutral-900">{{ labelBulan }}</h2>
                        <button type="button" class="btn-icon" aria-label="Bulan berikutnya" @click="pindah(1)"><MaterialIcon name="chevron_right" /></button>
                    </div>
                    <div class="grid grid-cols-7 border-b border-neutral-100 bg-neutral-50 text-center text-[11px] font-bold uppercase tracking-wide text-neutral-500">
                        <div v-for="h in HARI" :key="h" class="py-2" :class="h === 'Min' ? 'text-red-500' : ''">{{ h }}</div>
                    </div>
                    <div class="grid grid-cols-7">
                        <div v-for="(c, i) in selHari" :key="i" class="min-h-[64px] border-b border-r border-neutral-100 p-1 md:min-h-[92px]" :class="c ? (c.akhirPekan ? 'bg-neutral-50/70' : 'cursor-pointer hover:bg-primary-50/40') : 'bg-neutral-50/40'" @click="c && buka(null, c.tgl)">
                            <template v-if="c">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold" :class="c.tgl === hariIni ? 'bg-primary-900 text-white' : 'text-neutral-600'">{{ c.d }}</span>
                                <div class="mt-0.5 hidden space-y-0.5 md:block">
                                    <button v-for="k in c.items.slice(0, 2)" :key="k.id" type="button" class="block w-full truncate rounded px-1.5 py-0.5 text-left text-[11px] font-semibold" :class="warna(k)" :title="k.nama" @click.stop="buka(k)">{{ k.jam_mulai }} {{ k.nama }}</button>
                                    <p v-if="c.items.length > 2" class="px-1 text-[11px] font-semibold text-neutral-500">+{{ c.items.length - 2 }} lagi</p>
                                </div>
                                <div class="mt-1 flex flex-wrap gap-0.5 md:hidden"><span v-for="k in c.items.slice(0, 4)" :key="k.id" class="h-1.5 w-1.5 rounded-full bg-primary-600"></span></div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Daftar kegiatan -->
                <div class="card h-fit overflow-hidden">
                    <div class="flex items-center justify-between border-b border-neutral-100 px-4 py-3">
                        <h2 class="font-semibold text-neutral-900">Daftar kegiatan</h2>
                        <span class="badge bg-neutral-100 text-neutral-600">{{ kegiatan.length }}</span>
                    </div>
                    <div v-if="!kegiatan.length" class="flex flex-col items-center gap-2 p-10 text-center">
                        <MaterialIcon name="event_busy" class="text-3xl text-neutral-300" />
                        <p class="text-sm text-neutral-400">Belum ada kegiatan di bulan ini.</p>
                    </div>
                    <ul v-else class="max-h-[640px] divide-y divide-neutral-100 overflow-y-auto">
                        <li v-for="k in kegiatan" :key="k.id" class="flex items-start gap-3 px-4 py-3">
                            <div class="flex w-14 shrink-0 flex-col items-center rounded-xl px-1 py-1.5 text-center" :class="warna(k)">
                                <span class="text-[11px] font-bold leading-tight">{{ labelTgl(k) }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug text-neutral-900">{{ k.nama }}</p>
                                <p class="text-xs text-neutral-500">{{ k.jam_mulai }} - {{ k.jam_selesai }} &middot; {{ k.label_sasaran }}</p>
                                <p v-if="k.keterangan" class="mt-0.5 text-xs text-neutral-400">{{ k.keterangan }}</p>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" class="btn-icon btn-icon-edit" title="Ubah" @click="buka(k)"><MaterialIcon name="edit" class="text-lg" /></button>
                                <button type="button" class="btn-icon btn-icon-danger" title="Hapus" @click="hapus(k)"><MaterialIcon name="delete" class="text-lg" /></button>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div v-if="tampil" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-lg sm:rounded-2xl">
                <h2 class="text-lg font-semibold text-neutral-900">{{ edit ? 'Ubah' : 'Tambah' }} Kegiatan</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nama kegiatan</label>
                        <input v-model="form.nama" type="text" class="input-field mt-1" placeholder="Mis. Classmeeting, Upacara HUT RI, Asesmen" />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-danger">{{ form.errors.nama }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Tanggal</label>
                            <input v-model="form.tanggal_mulai" type="date" class="input-field mt-1" />
                            <p v-if="form.errors.tanggal_mulai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_mulai }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Sampai (opsional)</label>
                            <input v-model="form.tanggal_selesai" type="date" :min="form.tanggal_mulai" class="input-field mt-1" />
                            <p v-if="form.errors.tanggal_selesai" class="mt-1 text-xs text-danger">{{ form.errors.tanggal_selesai }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Jam mulai</label>
                            <input v-model="form.jam_mulai" type="time" class="input-field mt-1" />
                            <p v-if="form.errors.jam_mulai" class="mt-1 text-xs text-danger">{{ form.errors.jam_mulai }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Jam selesai</label>
                            <input v-model="form.jam_selesai" type="time" class="input-field mt-1" />
                            <p v-if="form.errors.jam_selesai" class="mt-1 text-xs text-danger">{{ form.errors.jam_selesai }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Kelas</label>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <button v-for="p in PILIHAN_SASARAN" :key="p[2]" type="button" class="rounded-full px-3 py-1.5 text-xs font-semibold" :class="aktifSasaran(p) ? 'bg-primary-900 text-white' : 'bg-neutral-100 text-neutral-600'" @click="pilihSasaran(p)">{{ p[2] }}</button>
                        </div>
                        <p v-if="form.errors.tingkat" class="mt-1 text-xs text-danger">{{ form.errors.tingkat }}</p>
                        <div v-if="form.sasaran === 'kelas'" class="mt-3 space-y-3 rounded-xl border border-neutral-200 p-3">
                            <div v-for="g in kelasPerTingkat" :key="g.tingkat">
                                <div class="mb-1.5 flex items-center justify-between">
                                    <p class="text-xs font-bold uppercase tracking-wide text-neutral-500">Kelas {{ g.label }}</p>
                                    <button type="button" class="text-xs font-semibold text-primary-700" @click="toggleTingkat(g)">Pilih semua</button>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <label v-for="k in g.kelas" :key="k.id" class="cursor-pointer">
                                        <input v-model="form.kelas_ids" type="checkbox" :value="k.id" class="peer sr-only" />
                                        <span class="inline-block rounded-lg border border-neutral-200 px-2.5 py-1 text-xs font-semibold text-neutral-600 peer-checked:border-primary-900 peer-checked:bg-primary-900 peer-checked:text-white">{{ k.nama }}</span>
                                    </label>
                                </div>
                            </div>
                            <p v-if="!kelasPerTingkat.length" class="text-xs text-neutral-400">Belum ada kelas pada tahun ajaran aktif.</p>
                            <p v-if="form.errors.kelas_ids" class="text-xs text-danger">{{ form.errors.kelas_ids }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Keterangan (opsional)</label>
                        <textarea v-model="form.keterangan" rows="2" class="input-field mt-1"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2 border-t border-neutral-100 pt-4">
                    <button type="button" class="btn-ghost" @click="tampil = false">Batal</button>
                    <button type="button" class="btn-primary inline-flex items-center gap-1.5" :disabled="form.processing" @click="simpan"><MaterialIcon name="check" class="text-lg" /> Simpan</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
