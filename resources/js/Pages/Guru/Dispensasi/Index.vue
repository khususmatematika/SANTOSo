<script setup>
import { ref, computed, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    rows: Array,
    batasMulai: String,
    hariIni: String,
});

const form = useForm({
    siswa_ids: [],
    tanggal_mulai: props.hariIni,
    tanggal_selesai: props.hariIni,
    jam_mulai: '',
    jam_selesai: '',
    alasan: '',
});

const terpilih = ref([]);
const cari = ref('');
const hasil = ref([]);
const mencari = ref(false);
const seluruhHari = ref(true);
let timer = null;
let urutan = 0;

watch(cari, (q) => {
    clearTimeout(timer);
    if (q.trim().length < 2) {
        hasil.value = [];
        return;
    }
    timer = setTimeout(async () => {
        const saya = ++urutan;
        mencari.value = true;
        try {
            const r = await fetch(route('guru.dispensasi.cari-siswa', { q: q.trim() }), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const data = r.ok ? await r.json() : [];
            if (saya === urutan) hasil.value = data;
        } catch (e) {
            if (saya === urutan) hasil.value = [];
        } finally {
            if (saya === urutan) mencari.value = false;
        }
    }, 300);
});

const belumDipilih = computed(() => hasil.value.filter((s) => !terpilih.value.some((t) => t.id === s.id)));

function tambah(s) {
    terpilih.value.push(s);
    cari.value = '';
    hasil.value = [];
}

function hapus(id) {
    terpilih.value = terpilih.value.filter((s) => s.id !== id);
}

watch(() => form.tanggal_mulai, (v) => {
    if (v && form.tanggal_selesai < v) form.tanggal_selesai = v;
});

function kirim() {
    form.siswa_ids = terpilih.value.map((s) => s.id);
    if (seluruhHari.value) {
        form.jam_mulai = '';
        form.jam_selesai = '';
    }
    form.post(route('guru.dispensasi.store'), {
        preserveScroll: true,
        onSuccess: () => {
            terpilih.value = [];
            form.reset('alasan', 'jam_mulai', 'jam_selesai');
            seluruhHari.value = true;
        },
    });
}

function batalkan(r) {
    if (!confirm(`Batalkan dispensasi ${r.siswa}? Status dispen pada jurnal akan dikembalikan menjadi hadir.`)) return;
    router.delete(route('guru.dispensasi.destroy', r.id), { preserveScroll: true });
}

const PILL = {
    berlangsung: ['Berlangsung', 'bg-blue-100 text-blue-700'],
    mendatang: ['Mendatang', 'bg-amber-100 text-amber-700'],
    selesai: ['Selesai', 'bg-neutral-100 text-neutral-500'],
};
</script>

<template>
    <AppLayout title="Dispensasi Siswa">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Dispensasi Siswa</h1>
                <p class="mt-1 text-sm text-neutral-500">Beri dispensasi (lomba, kegiatan sekolah, dsb). Siswa otomatis berstatus <b>dispen</b> di jurnal semua guru yang mengajar di kelasnya, tanpa perlu diisi satu per satu.</p>
            </div>

            <form class="card space-y-5 p-5 md:p-6" @submit.prevent="kirim">
                <div>
                    <label class="mb-2 block text-sm font-medium text-neutral-800">Siswa yang didispensasi</label>
                    <div v-if="terpilih.length" class="mb-2 flex flex-wrap gap-2">
                        <span v-for="s in terpilih" :key="s.id" class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 py-1 pl-3 pr-1.5 text-xs font-medium text-primary-900">
                            {{ s.nama }} <span class="text-primary-700/70">{{ s.kelas }}</span>
                            <button type="button" class="flex h-5 w-5 items-center justify-center rounded-full hover:bg-primary-100" :title="'Hapus ' + s.nama" @click="hapus(s.id)"><MaterialIcon name="close" class="text-sm" /></button>
                        </span>
                    </div>
                    <div class="relative">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="cari" type="search" class="input-field pl-10" placeholder="Cari nama atau NIS siswa (min. 2 huruf)..." autocomplete="off" />
                        <div v-if="cari.trim().length >= 2" class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                            <p v-if="mencari" class="px-4 py-3 text-sm text-neutral-400">Mencari...</p>
                            <p v-else-if="!belumDipilih.length" class="px-4 py-3 text-sm text-neutral-400">Siswa tidak ditemukan.</p>
                            <button v-for="s in belumDipilih" :key="s.id" type="button" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-primary-50" @click="tambah(s)">
                                <span class="min-w-0 truncate font-medium uppercase text-neutral-800">{{ s.nama }}</span>
                                <span class="shrink-0 text-xs text-neutral-500">{{ s.kelas }} &middot; {{ s.nis }}</span>
                            </button>
                        </div>
                    </div>
                    <p v-if="form.errors.siswa_ids" class="mt-1 text-xs text-red-600">{{ form.errors.siswa_ids }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-neutral-800">Tanggal mulai</label>
                        <input v-model="form.tanggal_mulai" type="date" :min="batasMulai" class="input-field" />
                        <p v-if="form.errors.tanggal_mulai" class="mt-1 text-xs text-red-600">{{ form.errors.tanggal_mulai }}</p>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-neutral-800">Tanggal selesai</label>
                        <input v-model="form.tanggal_selesai" type="date" :min="form.tanggal_mulai" class="input-field" />
                        <p v-if="form.errors.tanggal_selesai" class="mt-1 text-xs text-red-600">{{ form.errors.tanggal_selesai }}</p>
                    </div>
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm font-medium text-neutral-800">
                        <input v-model="seluruhHari" type="checkbox" class="rounded border-neutral-300 text-primary-900" /> Seluruh jam pelajaran
                    </label>
                    <div v-if="!seluruhHari" class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-neutral-500">Dari jam</label>
                            <input v-model="form.jam_mulai" type="time" class="input-field" />
                            <p v-if="form.errors.jam_mulai" class="mt-1 text-xs text-red-600">{{ form.errors.jam_mulai }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-neutral-500">Sampai jam</label>
                            <input v-model="form.jam_selesai" type="time" class="input-field" />
                            <p v-if="form.errors.jam_selesai" class="mt-1 text-xs text-red-600">{{ form.errors.jam_selesai }}</p>
                        </div>
                        <p class="text-xs text-neutral-400 sm:col-span-2">Hanya jam pelajaran yang beririsan dengan rentang ini yang menjadi dispen.</p>
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-neutral-800">Alasan / kegiatan</label>
                    <input v-model="form.alasan" type="text" maxlength="240" class="input-field" placeholder="Mis. Lomba OSN Matematika tingkat kabupaten" />
                    <p v-if="form.errors.alasan" class="mt-1 text-xs text-red-600">{{ form.errors.alasan }}</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary" :disabled="form.processing || !terpilih.length">
                        <MaterialIcon name="event_available" class="text-lg" />
                        {{ form.processing ? 'Menyimpan...' : 'Beri Dispensasi' + (terpilih.length ? ' (' + terpilih.length + ' siswa)' : '') }}
                    </button>
                </div>
            </form>

            <div>
                <h2 class="mb-3 text-lg font-bold tracking-tight text-neutral-900">Daftar Dispensasi <span class="text-sm font-normal text-neutral-400">(14 hari terakhir dan mendatang)</span></h2>
                <p v-if="!rows.length" class="card py-10 text-center text-sm text-neutral-500">Belum ada dispensasi.</p>
                <ul v-else class="space-y-3">
                    <li v-for="r in rows" :key="r.id" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate font-semibold uppercase text-neutral-900">{{ r.siswa }}</p>
                                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs text-neutral-600">{{ r.kelas }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="PILL[r.status][1]">{{ PILL[r.status][0] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-neutral-700">{{ r.alasan }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500">{{ r.label_periode }} &middot; {{ r.jam }} &middot; oleh {{ r.oleh }}</p>
                        </div>
                        <button v-if="r.milik_saya" type="button" class="btn-action shrink-0 text-red-600" @click="batalkan(r)"><MaterialIcon name="event_busy" class="text-base" /> Batalkan</button>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
