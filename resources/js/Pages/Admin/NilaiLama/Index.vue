<script setup>
import { reactive, ref, computed } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EligibleTabs from '@/Components/Eligible/EligibleTabs.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    level: Object,
    jumlahNilai: Number,
    jumlahSiswa: Number,
    hasilImpor: Object,
});

const LEVELS = ['X', 'XI', 'XII'];
const tab = ref('pengaturan');

// ---- Pengaturan per jenjang ----
const pengaturan = reactive({});
for (const l of LEVELS) {
    const p = props.level[l];
    pengaturan[l] = {
        bobot: Array.from({ length: p.semester }, (_, i) => (p.bobot ? p.bobot[i] : 1)),
        kuota: p.kuota ?? '',
        exclude: [...(p.exclude ?? [])],
        errors: {},
        simpan: false,
    };
}
function toggleMapel(l, nama, ikut) {
    const ex = pengaturan[l].exclude;
    const i = ex.findIndex((x) => x.toLowerCase() === nama.toLowerCase());
    if (ikut && i >= 0) ex.splice(i, 1);
    if (!ikut && i < 0) ex.push(nama);
}
function simpanPengaturan(l) {
    const p = pengaturan[l];
    p.simpan = true;
    router.put(route('admin.nilai-lama.pengaturan', l), { bobot: p.bobot, kuota: p.kuota, exclude: p.exclude }, {
        preserveScroll: true,
        onError: (e) => (p.errors = e),
        onSuccess: () => (p.errors = {}),
        onFinish: () => (p.simpan = false),
    });
}

// ---- Impor ----
const formImpor = useForm({ berkas: [], ganti_semua: false });
function pilihBerkas(e) {
    formImpor.berkas = Array.from(e.target.files);
}
function impor() {
    formImpor.post(route('admin.nilai-lama.impor'), { forceFormData: true, preserveScroll: true, onSuccess: () => formImpor.reset('berkas') });
}

// ---- Koreksi per siswa ----
const q = ref('');
const hasil = ref([]);
const edit = ref(null);
const nilaiEdit = reactive({});
const mapelBaru = ref('');
const galatEdit = ref('');
let timer = null;

function cari() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        if (q.value.trim().length < 2) return (hasil.value = []);
        const r = await fetch(route('admin.nilai-lama.cari', { q: q.value }), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        hasil.value = await r.json();
    }, 250);
}
async function pilih(s) {
    const r = await fetch(route('admin.nilai-lama.siswa', s.id), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    const d = await r.json();
    edit.value = d;
    Object.keys(nilaiEdit).forEach((k) => delete nilaiEdit[k]);
    Object.assign(nilaiEdit, d.d);
    daftarMapel.value = [...new Set([...Object.keys(d.d).map((k) => k.split('|')[0])])].sort();
    hasil.value = [];
    q.value = '';
    galatEdit.value = '';
}
const daftarMapel = ref([]);
function tambahMapel() {
    const m = mapelBaru.value.trim();
    if (m && !daftarMapel.value.includes(m)) daftarMapel.value.push(m);
    mapelBaru.value = '';
}
function simpanSiswa() {
    const values = {};
    for (const m of daftarMapel.value) {
        for (let s = 1; s <= edit.value.max; s++) values[m + '|' + s] = nilaiEdit[m + '|' + s] ?? '';
    }
    router.put(route('admin.nilai-lama.siswa.simpan', edit.value.siswa.id), { values }, {
        preserveScroll: true,
        onError: (e) => (galatEdit.value = e.values ?? 'Periksa isian.'),
        onSuccess: () => (galatEdit.value = ''),
    });
}
</script>

<template>
    <AppLayout title="Impor & Pengaturan Eligible">
        <div class="mx-auto max-w-5xl space-y-4 p-4 md:p-6">
            <EligibleTabs />
            <div>
                <h1 class="text-xl font-bold text-neutral-900">Nilai Lama &amp; Pengaturan Eligible</h1>
                <p class="text-sm text-neutral-500">{{ jumlahNilai }} nilai lama tersimpan untuk {{ jumlahSiswa }} siswa. Eligible dan nilai semester lalu hanya memakai nilai yang Anda impor; nilai di Input Nilai (untuk memantau proses siswa) tidak ikut.</p>
                <div class="mt-2 flex flex-wrap gap-3 text-sm">
                    <Link :href="route('nilai-lama.index')" class="text-primary-700 hover:underline">Lihat nilai semester lalu</Link>
                    <Link :href="route('eligible.index')" class="text-primary-700 hover:underline">Lihat potensi eligible</Link>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button v-for="t in [['pengaturan', 'Pengaturan eligible'], ['impor', 'Impor nilai'], ['siswa', 'Koreksi per siswa']]" :key="t[0]" type="button" class="rounded-full border px-4 py-1.5 text-sm font-medium transition" :class="tab === t[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white hover:bg-neutral-50'" @click="tab = t[0]">{{ t[1] }}</button>
            </div>

            <!-- Pengaturan -->
            <div v-if="tab === 'pengaturan'" class="space-y-4">
                <div v-for="l in LEVELS" :key="l" class="card space-y-3 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-neutral-900">Kelas {{ l }} <span class="text-xs font-normal text-neutral-500">(semester 1-{{ level[l].semester }}, {{ level[l].total }} siswa, {{ level[l].lengkap }} nilai lengkap)</span></p>
                        <button class="btn-primary text-sm" :disabled="pengaturan[l].simpan" @click="simpanPengaturan(l)">Simpan</button>
                    </div>
                    <div class="grid gap-3 md:grid-cols-[2fr_1fr]">
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Bobot tiap semester</label>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <div v-for="(b, i) in pengaturan[l].bobot" :key="i" class="w-20">
                                    <input v-model="pengaturan[l].bobot[i]" type="number" min="0" step="any" class="input-field" />
                                    <p class="mt-0.5 text-center text-[11px] text-neutral-400">Smt {{ i + 1 }}</p>
                                </div>
                            </div>
                            <p v-if="level[l].bobot_lama" class="mt-1 text-xs text-amber-700">Bobot lama tidak sesuai jumlah semester; isi ulang.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Kuota potensi eligible (%)</label>
                            <input v-model="pengaturan[l].kuota" type="number" min="0" max="100" step="any" class="input-field mt-1" placeholder="mis. 40" />
                        </div>
                    </div>
                    <p v-if="pengaturan[l].errors.bobot || pengaturan[l].errors.kuota" class="text-xs text-danger">{{ pengaturan[l].errors.bobot || pengaturan[l].errors.kuota }}</p>
                    <div v-if="level[l].mapel.length">
                        <p class="text-xs font-medium text-neutral-600">Mapel yang ikut perhitungan <span class="font-normal text-neutral-400">(hilangkan centang untuk mengecualikan)</span></p>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                            <label v-for="m in level[l].mapel" :key="m.nama" class="inline-flex items-center gap-1.5 text-sm" :class="m.tetap ? 'text-neutral-400' : ''">
                                <input type="checkbox" :disabled="m.tetap" :checked="m.tetap ? false : !pengaturan[l].exclude.some((x) => x.toLowerCase() === m.nama.toLowerCase())" @change="toggleMapel(l, m.nama, $event.target.checked)" />
                                {{ m.nama }} <span class="text-xs text-neutral-400">({{ m.jumlah }})</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Impor -->
            <div v-if="tab === 'impor'" class="card space-y-3 p-4">
                <p class="text-sm text-neutral-600">Tiga format didukung: <b>ekspor e-rapor</b> per kelas dan semester (semester dibaca otomatis dari kelas dan judul), <b>leger lama</b> (sheet &quot;Kelas X&quot; / &quot;Kelas XI&quot; berkolom Smt1, Smt2, ... per mapel; beberapa berkas boleh sekaligus), atau <b>template SANTOSo</b> (NIS, NISN, Nama, Mapel, Semester, Nilai). Siswa dicocokkan lewat NIS/NISN, jadi impor Data Siswa lebih dulu.</p>
                <a :href="route('admin.nilai-lama.template')" class="inline-flex items-center gap-1 text-sm text-primary-700 hover:underline"><MaterialIcon name="download" class="text-base" /> Unduh template</a>
                <input type="file" multiple accept=".xlsx" class="block w-full text-sm" @change="pilihBerkas" />
                <label class="flex items-center gap-2 text-sm"><input v-model="formImpor.ganti_semua" type="checkbox" /> Ganti seluruh nilai lama yang sudah ada <span class="text-xs text-neutral-400">(jangan dicentang saat menambah semester baru)</span></label>
                <p v-if="formImpor.errors.berkas" class="text-sm text-danger">{{ formImpor.errors.berkas }}</p>
                <button class="btn-primary text-sm" :disabled="formImpor.processing || !formImpor.berkas.length" @click="impor">Impor nilai</button>

                <div v-if="hasilImpor" class="rounded-lg bg-neutral-50 p-3 text-sm">
                    <p class="font-medium text-neutral-800">{{ hasilImpor.siswa }} siswa, {{ hasilImpor.nilai }} nilai.</p>
                    <ul class="mt-1 list-disc pl-5 text-neutral-600"><li v-for="i in hasilImpor.info" :key="i">{{ i }}</li></ul>
                    <div v-if="hasilImpor.tidak_ditemukan.length" class="mt-2 text-amber-800">
                        <p class="font-medium">{{ hasilImpor.tidak_ditemukan.length }} siswa tidak ditemukan di Data Siswa:</p>
                        <ul class="list-disc pl-5"><li v-for="m in hasilImpor.tidak_ditemukan" :key="m">{{ m }}</li></ul>
                    </div>
                </div>
            </div>

            <!-- Koreksi -->
            <div v-if="tab === 'siswa'" class="card space-y-3 p-4">
                <div class="relative max-w-md">
                    <label class="block text-xs font-medium text-neutral-600">Cari siswa</label>
                    <input v-model="q" class="input-field mt-1" placeholder="Nama, NIS, atau NISN" @input="cari" />
                    <ul v-if="hasil.length" class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-neutral-200 bg-white shadow-card-hover">
                        <li v-for="s in hasil" :key="s.id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-neutral-50" @click="pilih(s)">{{ s.nama }} <span class="text-xs text-neutral-400">{{ s.nis }}</span></button></li>
                    </ul>
                </div>

                <div v-if="edit">
                    <p class="font-semibold text-neutral-900">{{ edit.siswa.nama }} <span class="text-xs font-normal text-neutral-500">kelas {{ edit.siswa.level ?? '-' }} (semester 1-{{ edit.max }})</span></p>
                    <div class="mt-2 overflow-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-xs uppercase text-neutral-500"><tr><th class="py-1 pr-3">Mapel</th><th v-for="s in edit.max" :key="s" class="px-1 text-center">Smt {{ s }}</th></tr></thead>
                            <tbody>
                                <tr v-for="m in daftarMapel" :key="m" class="border-t border-neutral-100">
                                    <td class="py-1 pr-3">{{ m }}</td>
                                    <td v-for="s in edit.max" :key="s" class="px-1"><input v-model="nilaiEdit[m + '|' + s]" class="input-field w-16 text-center" inputmode="decimal" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex flex-wrap items-end gap-2">
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Tambah mapel</label>
                            <input v-model="mapelBaru" list="daftar-mapel-lama" class="input-field mt-1" placeholder="Pilih atau ketik nama mapel" />
                            <datalist id="daftar-mapel-lama"><option v-for="m in edit.mapel" :key="m" :value="m" /></datalist>
                        </div>
                        <button class="btn-secondary text-sm" @click="tambahMapel">Tambah</button>
                        <button class="btn-primary text-sm" @click="simpanSiswa">Simpan nilai</button>
                    </div>
                    <p v-if="galatEdit" class="mt-1 text-xs text-danger">{{ galatEdit }}</p>
                    <p class="mt-2 text-xs text-neutral-400">Kosongkan kotak untuk menghapus nilai.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
