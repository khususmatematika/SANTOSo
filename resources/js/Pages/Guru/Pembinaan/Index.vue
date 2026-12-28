<script setup>
import { reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    jurnal: Array,
    rujukanBk: { type: Array, default: () => [] },
    kelas: Object,
    siswaList: Array,
    opsi: Object,
    filters: Object,
    tahunAjaran: Object,
    bulanIni: String,
});

const f = reactive({ ...props.filters });
const bulan = ref(props.bulanIni);

watch(f, () => {
    const q = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
    router.get(route('guru.pembinaan.index'), q, { preserveState: true, preserveScroll: true, replace: true });
});

const tanggapan = reactive({});
const galatTanggapan = reactive({});

function tanggapi(r) {
    router.patch(route('guru.pembinaan.rujukan-bk.tanggapi', r.id), { tanggapan: tanggapan[r.id] ?? '' }, {
        preserveScroll: true,
        onError: (e) => (galatTanggapan[r.id] = e.tanggapan ?? 'Periksa isian.'),
        onSuccess: () => (galatTanggapan[r.id] = ''),
    });
}

const hariIni = new Date().toISOString().slice(0, 10);
const buka = ref(false);
const editId = ref(null);

const form = useForm({
    sasaran: 'individu',
    siswa_id: '',
    tanggal: hariIni,
    bidang: 'akademik',
    topik: '',
    uraian: '',
    tindakan: '',
    tindak_lanjut: '',
    status: 'dipantau',
});

function baru() {
    editId.value = null;
    form.reset();
    form.clearErrors();
    buka.value = true;
}

function ubah(j) {
    editId.value = j.id;
    form.clearErrors();
    form.sasaran = j.sasaran;
    form.siswa_id = j.siswa_id ?? '';
    form.tanggal = j.tanggal;
    form.bidang = j.bidang;
    form.topik = j.topik;
    form.uraian = j.uraian;
    form.tindakan = j.tindakan;
    form.tindak_lanjut = j.tindak_lanjut ?? '';
    form.status = j.status;
    buka.value = true;
}

function simpan() {
    const opsi = { preserveScroll: true, onSuccess: () => (buka.value = false) };
    if (editId.value) form.put(route('guru.pembinaan.update', editId.value), opsi);
    else form.post(route('guru.pembinaan.store'), opsi);
}

function hapus(j) {
    if (!confirm(`Hapus jurnal "${j.topik}"?`)) return;
    router.delete(route('guru.pembinaan.destroy', j.id), { preserveScroll: true });
}

const WARNA = {
    selesai: 'bg-green-50 text-success',
    dipantau: 'bg-amber-50 text-amber-700',
    rujuk_bk: 'bg-blue-50 text-blue-700',
};
</script>

<template>
    <AppLayout title="Jurnal Pembinaan Wali">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Jurnal Pembinaan Wali Kelas</h1>
                    <p class="mt-1 text-sm text-neutral-500">Kelas {{ kelas?.nama ?? '-' }} &middot; Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input v-model="bulan" type="month" class="input-field w-40" />
                    <a :href="route('guru.pembinaan.cetak', { bulan })" target="_blank" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="print" class="text-lg" /> Cetak
                    </a>
                    <button class="btn-primary inline-flex items-center gap-1.5" @click="baru">
                        <MaterialIcon name="add" class="text-lg" /> Tambah
                    </button>
                </div>
            </div>

            <div v-if="rujukanBk.length" class="card space-y-3 border-l-4 border-l-primary-900 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-neutral-800">
                    <MaterialIcon name="support_agent" class="text-lg text-primary-900" /> Rujukan dari Guru BK
                    <span v-if="rujukanBk.filter((r) => r.status === 'baru').length" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">{{ rujukanBk.filter((r) => r.status === 'baru').length }} baru</span>
                </p>
                <div v-for="r in rujukanBk" :key="r.id" class="rounded-lg border border-neutral-200 p-3 text-sm">
                    <p class="font-medium text-neutral-900">{{ r.siswa_nama }} <span class="text-xs font-normal text-neutral-500">&middot; dari {{ r.konselor }} &middot; {{ r.tanggal }}</span></p>
                    <p class="mt-1 text-neutral-700">{{ r.pesan }}</p>
                    <p v-if="r.status === 'ditindaklanjuti'" class="mt-2 rounded-lg bg-green-50 px-3 py-2 text-green-900">Tindak lanjut Anda: {{ r.tanggapan }}</p>
                    <div v-else class="mt-2 space-y-2">
                        <textarea v-model="tanggapan[r.id]" rows="2" class="input-field" placeholder="Tindak lanjut yang Anda lakukan"></textarea>
                        <p v-if="galatTanggapan[r.id]" class="text-xs text-danger">{{ galatTanggapan[r.id] }}</p>
                        <button class="btn-secondary text-sm" @click="tanggapi(r)">Tandai sudah ditindaklanjuti</button>
                    </div>
                </div>
            </div>

            <div class="card grid grid-cols-1 gap-3 p-4 md:grid-cols-3">
                <select v-model="f.siswa" class="input-field">
                    <option value="">Semua siswa</option>
                    <option v-for="s in siswaList" :key="s.id" :value="s.id">{{ s.nama }}</option>
                </select>
                <select v-model="f.bidang" class="input-field">
                    <option value="">Semua bidang</option>
                    <option v-for="(t, k) in opsi.bidang" :key="k" :value="k">{{ t }}</option>
                </select>
                <select v-model="f.status" class="input-field">
                    <option value="">Semua status</option>
                    <option v-for="(t, k) in opsi.status" :key="k" :value="k">{{ t }}</option>
                </select>
            </div>

            <div v-if="jurnal.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="diversity_3" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada jurnal pembinaan.</p>
            </div>

            <div v-for="j in jurnal" :key="j.id" class="card p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-neutral-500">
                            {{ j.label_tanggal }} &middot; {{ j.sasaran === 'klasikal' ? 'Seluruh kelas' : j.siswa_nama }} &middot; {{ j.bidang_label }}
                        </p>
                        <p class="font-semibold text-neutral-900">{{ j.topik }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="WARNA[j.status]">{{ j.status_label }}</span>
                </div>
                <dl class="mt-3 grid gap-3 text-sm md:grid-cols-3">
                    <div><dt class="text-xs font-medium text-neutral-400">Kondisi / masalah</dt><dd class="mt-0.5 text-neutral-700">{{ j.uraian }}</dd></div>
                    <div><dt class="text-xs font-medium text-neutral-400">Pembinaan dilakukan</dt><dd class="mt-0.5 text-neutral-700">{{ j.tindakan }}</dd></div>
                    <div><dt class="text-xs font-medium text-neutral-400">Tindak lanjut</dt><dd class="mt-0.5 text-neutral-700">{{ j.tindak_lanjut || '-' }}</dd></div>
                </dl>
                <div v-if="j.bk" class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-900">
                    <span class="font-medium">BK: {{ j.bk.status_label }}</span>
                    <span v-if="j.bk.ringkasan"> &middot; {{ j.bk.ringkasan }}</span>
                </div>
                <div class="mt-3 flex justify-end gap-3 text-sm">
                    <button class="text-primary-700 hover:underline" @click="ubah(j)">Edit</button>
                    <button class="text-danger hover:underline" @click="hapus(j)">Hapus</button>
                </div>
            </div>
        </div>

        <div v-if="buka" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" @click.self="buka = false">
            <form class="card my-6 w-full max-w-2xl space-y-4 p-5" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-neutral-900">{{ editId ? 'Edit' : 'Tambah' }} jurnal pembinaan</h3>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Sasaran</label>
                        <div class="mt-1 grid grid-cols-2 gap-3">
                            <label
                                v-for="o in [{ v: 'individu', t: 'Individu (satu siswa)' }, { v: 'klasikal', t: 'Klasikal (seluruh kelas)' }]"
                                :key="o.v"
                                class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                :class="form.sasaran === o.v ? 'border-primary-900 bg-primary-50 text-primary-900' : 'border-neutral-300 text-neutral-700 hover:bg-neutral-50'"
                            >
                                <input v-model="form.sasaran" type="radio" :value="o.v" class="sr-only" />
                                {{ o.t }}
                            </label>
                        </div>
                    </div>

                    <div v-if="form.sasaran === 'individu'" class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Siswa</label>
                        <select v-model="form.siswa_id" class="input-field mt-1">
                            <option value="" disabled>Pilih siswa</option>
                            <option v-for="s in siswaList" :key="s.id" :value="s.id">{{ s.nama }} ({{ s.nis }})</option>
                        </select>
                        <p v-if="form.errors.siswa_id" class="mt-1 text-xs text-danger">{{ form.errors.siswa_id }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Tanggal</label>
                        <input v-model="form.tanggal" type="date" :max="hariIni" class="input-field mt-1" />
                        <p v-if="form.errors.tanggal" class="mt-1 text-xs text-danger">{{ form.errors.tanggal }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Bidang</label>
                        <select v-model="form.bidang" class="input-field mt-1">
                            <option v-for="(t, k) in opsi.bidang" :key="k" :value="k">{{ t }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Topik</label>
                        <input v-model="form.topik" type="text" class="input-field mt-1" placeholder="Mis. Sering terlambat masuk kelas" />
                        <p v-if="form.errors.topik" class="mt-1 text-xs text-danger">{{ form.errors.topik }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Kondisi / masalah yang ditemukan</label>
                        <textarea v-model="form.uraian" rows="3" class="input-field mt-1"></textarea>
                        <p v-if="form.errors.uraian" class="mt-1 text-xs text-danger">{{ form.errors.uraian }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Pembinaan yang dilakukan</label>
                        <textarea v-model="form.tindakan" rows="3" class="input-field mt-1"></textarea>
                        <p v-if="form.errors.tindakan" class="mt-1 text-xs text-danger">{{ form.errors.tindakan }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Tindak lanjut (opsional)</label>
                        <textarea v-model="form.tindak_lanjut" rows="2" class="input-field mt-1"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Status</label>
                        <select v-model="form.status" class="input-field mt-1">
                            <option v-for="(t, k) in opsi.status" :key="k" :value="k">{{ t }}</option>
                        </select>
                        <p v-if="form.status === 'rujuk_bk'" class="mt-1 text-xs text-blue-700">Siswa akan masuk antrean rujukan guru BK. Rujukan hanya untuk pembinaan individu.</p>
                        <p v-if="form.errors.status" class="mt-1 text-xs text-danger">{{ form.errors.status }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn-secondary" @click="buka = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
