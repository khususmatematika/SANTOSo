<script setup>
import { reactive, ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    baru: Array,
    diproses: Array,
    selesai: Array,
    tahunAjaran: Object,
    kelasList: Array,
    keWali: Array,
});

const tab = ref(props.baru.length ? 'baru' : 'diproses');
const hariIni = new Date().toISOString().slice(0, 10);
const sesi = reactive({});
const ringkasan = reactive({});
const galat = reactive({});

function form(id) {
    if (!sesi[id]) sesi[id] = { tanggal: hariIni, catatan: '', tindak_lanjut: '' };
    return sesi[id];
}

function terima(p) {
    router.patch(route('bk.rujukan.terima', p.id), {}, { preserveScroll: true });
}

function simpanSesi(p) {
    const f = form(p.id);
    router.post(route('bk.rujukan.sesi', p.id), f, {
        preserveScroll: true,
        onError: (e) => (galat[p.id] = e.catatan ?? e.tanggal ?? 'Periksa isian.'),
        onSuccess: () => {
            sesi[p.id] = { tanggal: hariIni, catatan: '', tindak_lanjut: '' };
            galat[p.id] = '';
        },
    });
}

function tutup(p) {
    router.patch(route('bk.rujukan.selesai', p.id), { ringkasan_wali: ringkasan[p.id] ?? '' }, { preserveScroll: true });
}

function buka(p) {
    router.patch(route('bk.rujukan.buka', p.id), {}, { preserveScroll: true });
}

// ---- Rujukan balik: BK -> wali kelas ----
const formWali = useForm({ kelas_reguler_id: '', siswa_id: '', penanganan_bk_id: null, pesan: '' });
const siswaKelas = ref([]);
const memuatSiswa = ref(false);
const kelasTerpilih = computed(() => props.kelasList.find((k) => k.id === formWali.kelas_reguler_id));

async function muatSiswa(kelasId, siswaId = '') {
    siswaKelas.value = [];
    formWali.siswa_id = '';
    if (!kelasId) return;
    memuatSiswa.value = true;
    try {
        const res = await fetch(route('kelas-reguler.siswa', kelasId), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        siswaKelas.value = (await res.json()).siswa ?? [];
        formWali.siswa_id = siswaId;
    } finally {
        memuatSiswa.value = false;
    }
}

function rujukKeWali(p) {
    tab.value = 'wali';
    formWali.reset();
    formWali.kelas_reguler_id = p.kelas_id ?? '';
    formWali.penanganan_bk_id = p.id;
    muatSiswa(p.kelas_id, p.siswa_id);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function kirimWali() {
    formWali.post(route('bk.rujukan-wali.store'), {
        preserveScroll: true,
        onSuccess: () => {
            formWali.reset();
            siswaKelas.value = [];
        },
    });
}

function batalWali(r) {
    if (!confirm('Batalkan rujukan ini?')) return;
    router.delete(route('bk.rujukan-wali.destroy', r.id), { preserveScroll: true });
}

const TAB = [
    { v: 'baru', l: 'Baru' },
    { v: 'diproses', l: 'Ditangani' },
    { v: 'selesai', l: 'Selesai' },
];
const daftar = computed(() => ({ baru: props.baru, diproses: props.diproses, selesai: props.selesai })[tab.value] ?? []);
</script>

<template>
    <AppLayout title="Rujukan Wali Kelas">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Rujukan Wali Kelas</h1>
                <p class="mt-1 text-sm text-neutral-500">Siswa yang dirujuk wali kelas lewat jurnal pembinaan. Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in TAB"
                    :key="t.v"
                    type="button"
                    class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
                    :class="tab === t.v ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 text-neutral-600 hover:bg-neutral-50'"
                    @click="tab = t.v"
                >{{ t.l }} ({{ { baru, diproses, selesai }[t.v].length }})</button>
                <button
                    type="button"
                    class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
                    :class="tab === 'wali' ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 text-neutral-600 hover:bg-neutral-50'"
                    @click="tab = 'wali'"
                >Ke wali kelas ({{ keWali.length }})</button>
            </div>

            <div v-if="tab === 'wali'" class="space-y-4">
                <div class="card space-y-3 p-4">
                    <p class="text-sm font-semibold text-neutral-800">Rujuk siswa ke wali kelas</p>
                    <p class="text-xs text-neutral-500">Kirim rekomendasi atau permintaan pemantauan kepada wali kelas siswa. Wali kelas melihatnya di Jurnal Pembinaan.</p>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Kelas</label>
                            <select v-model="formWali.kelas_reguler_id" class="input-field mt-1" @change="muatSiswa(formWali.kelas_reguler_id)">
                                <option value="">Pilih kelas</option>
                                <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}{{ k.wali ? ' - wali: ' + k.wali : ' - belum ada wali' }}</option>
                            </select>
                            <p v-if="formWali.errors.kelas_reguler_id" class="mt-1 text-xs text-danger">{{ formWali.errors.kelas_reguler_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-600">Siswa</label>
                            <select v-model="formWali.siswa_id" class="input-field mt-1" :disabled="!siswaKelas.length">
                                <option value="">{{ memuatSiswa ? 'Memuat...' : 'Pilih siswa' }}</option>
                                <option v-for="s in siswaKelas" :key="s.id" :value="s.id">{{ s.nama }} ({{ s.nis }})</option>
                            </select>
                            <p v-if="formWali.errors.siswa_id" class="mt-1 text-xs text-danger">{{ formWali.errors.siswa_id }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-neutral-600">Pesan untuk wali kelas</label>
                        <textarea v-model="formWali.pesan" rows="3" class="input-field mt-1" placeholder="Mis. Mohon dipantau kehadiran dan perilaku di kelas, hubungi orang tua bila perlu."></textarea>
                        <p v-if="formWali.errors.pesan" class="mt-1 text-xs text-danger">{{ formWali.errors.pesan }}</p>
                    </div>
                    <p v-if="kelasTerpilih && !kelasTerpilih.wali" class="text-xs text-danger">Kelas ini belum memiliki wali kelas, rujukan tidak dapat dikirim.</p>
                    <button class="btn-primary text-sm" :disabled="formWali.processing || !formWali.siswa_id || !formWali.pesan" @click="kirimWali">Kirim ke wali kelas</button>
                </div>

                <div v-for="r in keWali" :key="r.id" class="card p-4 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-neutral-900">{{ r.siswa_nama }} <span class="font-normal text-neutral-500">&middot; {{ r.kelas }} &middot; wali {{ r.wali ?? '-' }}</span></p>
                            <p class="text-xs text-neutral-500">{{ r.tanggal }} &middot; oleh {{ r.konselor }}</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.status === 'baru' ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700'">{{ r.status_label }}</span>
                    </div>
                    <p class="mt-2 text-neutral-700">{{ r.pesan }}</p>
                    <p v-if="r.tanggapan" class="mt-2 rounded-lg bg-green-50 px-3 py-2 text-green-900">Tanggapan wali: {{ r.tanggapan }}</p>
                    <button v-if="r.milik_saya && r.status === 'baru'" class="mt-2 text-xs text-danger hover:underline" @click="batalWali(r)">Batalkan</button>
                </div>
                <div v-if="keWali.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="inbox" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada rujukan ke wali kelas.</p>
                </div>
            </div>

            <div v-for="p in daftar" :key="p.id" class="card p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-neutral-900">{{ p.siswa_nama }} <span class="text-sm font-normal text-neutral-500">&middot; NIS {{ p.siswa_nis }} &middot; {{ p.kelas }}</span></p>
                        <p class="text-xs text-neutral-500">Dirujuk {{ p.tanggal_rujuk }} oleh wali kelas {{ p.wali }}<template v-if="p.konselor"> &middot; konselor {{ p.konselor }}</template></p>
                    </div>
                </div>

                <div class="mt-3 rounded-lg bg-neutral-50 p-3 text-sm">
                    <p class="font-medium text-neutral-800">{{ p.topik }}</p>
                    <dl class="mt-2 grid gap-3 md:grid-cols-3">
                        <div><dt class="text-xs font-medium text-neutral-400">Kondisi / masalah</dt><dd class="mt-0.5 text-neutral-700">{{ p.uraian }}</dd></div>
                        <div><dt class="text-xs font-medium text-neutral-400">Pembinaan wali kelas</dt><dd class="mt-0.5 text-neutral-700">{{ p.tindakan_wali }}</dd></div>
                        <div><dt class="text-xs font-medium text-neutral-400">Tindak lanjut wali</dt><dd class="mt-0.5 text-neutral-700">{{ p.tindak_lanjut_wali || '-' }}</dd></div>
                    </dl>
                </div>

                <div v-if="p.sesi.length" class="mt-3 space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-400">Sesi konseling</p>
                    <div v-for="s in p.sesi" :key="s.id" class="rounded-lg border border-neutral-200 p-3 text-sm">
                        <p class="text-xs text-neutral-500">{{ s.tanggal }}</p>
                        <p class="text-neutral-800">{{ s.catatan }}</p>
                        <p v-if="s.tindak_lanjut" class="text-xs text-neutral-500">Tindak lanjut: {{ s.tindak_lanjut }}</p>
                    </div>
                </div>

                <div v-if="p.kelas_id" class="mt-3">
                    <button class="text-xs font-medium text-primary-700 hover:underline" @click="rujukKeWali(p)">Rujuk ke wali kelas</button>
                </div>

                <div v-if="p.status === 'baru'" class="mt-3">
                    <button class="btn-primary inline-flex items-center gap-1.5 text-sm" @click="terima(p)">
                        <MaterialIcon name="how_to_reg" class="text-base" /> Terima dan tangani
                    </button>
                </div>

                <div v-if="p.status === 'diproses'" class="mt-4 space-y-3 border-t border-neutral-100 pt-4">
                    <p class="text-sm font-semibold text-neutral-800">Catat sesi konseling</p>
                    <div class="grid gap-3 md:grid-cols-4">
                        <input v-model="form(p.id).tanggal" type="date" :max="hariIni" class="input-field" />
                        <textarea v-model="form(p.id).catatan" rows="2" class="input-field md:col-span-3" placeholder="Catatan konseling"></textarea>
                    </div>
                    <input v-model="form(p.id).tindak_lanjut" type="text" class="input-field" placeholder="Tindak lanjut (opsional)" />
                    <p v-if="galat[p.id]" class="text-xs text-danger">{{ galat[p.id] }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button class="btn-primary text-sm" @click="simpanSesi(p)">Simpan sesi</button>
                    </div>

                    <div class="rounded-lg bg-blue-50 p-3">
                        <label class="block text-xs font-medium text-blue-900">Ringkasan untuk wali kelas (opsional, terlihat oleh wali)</label>
                        <textarea v-model="ringkasan[p.id]" rows="2" class="input-field mt-1" placeholder="Mis. Siswa sudah konseling 3 kali, kondisi membaik. Mohon dipantau di kelas."></textarea>
                        <button class="btn-secondary mt-2 text-sm" @click="tutup(p)">Tandai selesai</button>
                    </div>
                </div>

                <div v-if="p.status === 'selesai'" class="mt-3 space-y-2 text-sm">
                    <p v-if="p.ringkasan_wali" class="rounded-lg bg-blue-50 px-3 py-2 text-blue-900">Ringkasan untuk wali: {{ p.ringkasan_wali }}</p>
                    <button class="text-xs text-primary-700 hover:underline" @click="buka(p)">Buka kembali</button>
                </div>
            </div>

            <div v-if="tab !== 'wali' && daftar.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="inbox" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Tidak ada rujukan pada tab ini.</p>
            </div>
        </div>
    </AppLayout>
</template>
