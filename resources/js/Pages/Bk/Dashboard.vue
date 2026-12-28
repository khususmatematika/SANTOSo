<script setup>
import { ref, computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    rows: Array,
    tingkatSp: Array,
    stats: Object,
});

const cari = ref('');
const filterSp = ref('');
const filterStatus = ref('');
const terbuka = ref(null);

const tersaring = computed(() => {
    const k = cari.value.trim().toLowerCase();
    return props.rows.filter((r) => {
        if (filterSp.value && String(r.sp_id) !== String(filterSp.value)) return false;
        if (filterStatus.value && r.status_pembinaan !== filterStatus.value) return false;
        return !k || r.nama.toLowerCase().includes(k) || String(r.nis).includes(k) || r.kelas.toLowerCase().includes(k);
    });
});

const LABEL_STATUS = {
    belum: { t: 'Belum dibina', c: 'bg-red-100 text-red-700' },
    proses: { t: 'Dalam pembinaan', c: 'bg-yellow-100 text-yellow-700' },
    selesai: { t: 'Selesai dibina', c: 'bg-green-100 text-green-700' },
};

const hariIni = new Date().toLocaleDateString('en-CA');

// Form pembinaan per siswa
const form = reactive({ siswa_id: null, tingkat_sp_id: null, id: null, tanggal: hariIni, catatan: '', status: 'proses', galat: {} });

function bukaForm(r, pembinaan = null) {
    form.siswa_id = r.siswa_id;
    form.tingkat_sp_id = r.sp_id;
    form.id = pembinaan?.id ?? null;
    form.tanggal = pembinaan?.tanggal ?? hariIni;
    form.catatan = pembinaan?.catatan ?? '';
    form.status = pembinaan?.status ?? 'proses';
    form.galat = {};
}

function tutupForm() {
    form.siswa_id = null;
    form.id = null;
}

function simpan() {
    const data = { tanggal: form.tanggal, catatan: form.catatan, status: form.status };
    const opt = {
        preserveScroll: true,
        onSuccess: () => tutupForm(),
        onError: (e) => (form.galat = e),
    };

    if (form.id) {
        router.put(route('bk.pembinaan.update', form.id), data, opt);
    } else {
        router.post(route('bk.pembinaan.store'), { ...data, siswa_id: form.siswa_id, tingkat_sp_id: form.tingkat_sp_id }, opt);
    }
}
</script>

<template>
    <AppLayout title="Dashboard BK">
        <div class="p-4 md:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-neutral-800 md:text-2xl">Pembinaan Siswa (BK)</h1>
                    <p class="text-sm text-neutral-500">Siswa yang total poin pelanggarannya telah melampaui ambang SP.</p>
                </div>
                <Link :href="route('panggilan.index')" class="rounded-md bg-primary-700 px-4 py-2 text-center text-sm font-medium text-white hover:bg-primary-800">Panggil Siswa</Link>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold">{{ stats.total }}</p><p class="text-xs text-neutral-500">Siswa melampaui SP</p></div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold text-red-600">{{ stats.belum }}</p><p class="text-xs text-neutral-500">Belum dibina</p></div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold text-yellow-600">{{ stats.proses }}</p><p class="text-xs text-neutral-500">Dalam pembinaan</p></div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold text-green-600">{{ stats.selesai }}</p><p class="text-xs text-neutral-500">Selesai dibina</p></div>
            </div>

            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                <input v-model="cari" type="text" placeholder="Cari nama, NIS, atau kelas..." class="input-field sm:max-w-xs" />
                <select v-model="filterSp" class="input-field sm:max-w-[10rem]">
                    <option value="">Semua SP</option>
                    <option v-for="t in tingkatSp" :key="t.id" :value="t.id">{{ t.nama }}</option>
                </select>
                <select v-model="filterStatus" class="input-field sm:max-w-[12rem]">
                    <option value="">Semua status</option>
                    <option value="belum">Belum dibina</option>
                    <option value="proses">Dalam pembinaan</option>
                    <option value="selesai">Selesai dibina</option>
                </select>
            </div>

            <p v-if="!tersaring.length" class="mt-6 text-center text-sm text-neutral-500">Tidak ada siswa yang memenuhi kriteria.</p>

            <div class="mt-3 space-y-3">
                <div v-for="r in tersaring" :key="r.siswa_id" class="rounded-lg border bg-white shadow-sm">
                    <button class="flex w-full items-center justify-between gap-3 p-4 text-left" @click="terbuka = terbuka === r.siswa_id ? null : r.siswa_id">
                        <div class="min-w-0">
                            <p class="font-semibold text-neutral-800">{{ r.nama }}</p>
                            <p class="text-xs text-neutral-500">{{ r.nis }} - {{ r.kelas }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span class="text-sm font-bold text-neutral-800">{{ r.total }} poin</span>
                            <span class="flex gap-1.5">
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">{{ r.sp_nama }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="LABEL_STATUS[r.status_pembinaan].c">{{ LABEL_STATUS[r.status_pembinaan].t }}</span>
                            </span>
                        </div>
                    </button>

                    <div v-if="terbuka === r.siswa_id" class="space-y-4 border-t border-neutral-100 p-4">
                        <p v-if="r.sp_tindakan" class="rounded-md bg-neutral-50 p-3 text-sm text-neutral-600"><b>Tindakan {{ r.sp_nama }}:</b> {{ r.sp_tindakan }}</p>

                        <div>
                            <h3 class="text-sm font-semibold text-neutral-700">Riwayat pelanggaran</h3>
                            <ul class="mt-1 divide-y divide-neutral-100 text-sm">
                                <li v-for="p in r.pelanggaran" :key="p.id" class="flex justify-between gap-3 py-1.5">
                                    <span class="text-neutral-700">{{ p.tanggal }} - {{ p.jenis }}<span v-if="p.keterangan" class="text-xs text-neutral-400"> ({{ p.keterangan }})</span></span>
                                    <span class="font-semibold text-red-600">+{{ p.poin }}</span>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-neutral-700">Catatan pembinaan</h3>
                                <button v-if="form.siswa_id !== r.siswa_id" @click="bukaForm(r)" class="text-sm text-primary-700 hover:underline">+ Tambah catatan</button>
                            </div>

                            <ul class="mt-1 space-y-2">
                                <li v-for="b in r.pembinaan" :key="b.id" class="rounded-md border border-neutral-200 p-3 text-sm">
                                    <div class="flex items-center justify-between text-xs text-neutral-500">
                                        <span>{{ b.label_tanggal }} - {{ b.sp }} - {{ b.konselor }}</span>
                                        <span class="flex items-center gap-2">
                                            <span class="rounded-full px-2 py-0.5" :class="b.status === 'selesai' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'">{{ b.status }}</span>
                                            <button @click="bukaForm(r, b)" class="text-primary-700 hover:underline">Ubah</button>
                                        </span>
                                    </div>
                                    <p class="mt-1 whitespace-pre-line text-neutral-700">{{ b.catatan }}</p>
                                </li>
                                <li v-if="!r.pembinaan.length" class="text-sm text-neutral-400">Belum ada catatan pembinaan.</li>
                            </ul>

                            <div v-if="form.siswa_id === r.siswa_id" class="mt-3 space-y-2 rounded-md border border-primary-200 bg-primary-50/40 p-3">
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <input v-model="form.tanggal" type="date" class="input-field" />
                                    <select v-model="form.status" class="input-field">
                                        <option value="proses">Dalam pembinaan</option>
                                        <option value="selesai">Selesai dibina</option>
                                    </select>
                                </div>
                                <textarea v-model="form.catatan" rows="3" placeholder="Catatan hasil pembinaan / konseling..." class="w-full rounded-md border-neutral-300 text-sm"></textarea>
                                <p v-for="(e, k) in form.galat" :key="k" class="text-xs text-red-600">{{ e }}</p>
                                <div class="flex justify-end gap-2">
                                    <button @click="tutupForm" class="rounded-md px-3 py-1.5 text-sm text-neutral-600 hover:bg-neutral-100">Batal</button>
                                    <button @click="simpan" class="rounded-md bg-primary-700 px-4 py-1.5 text-sm font-medium text-white hover:bg-primary-800">Simpan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
