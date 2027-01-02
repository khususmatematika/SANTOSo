<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import Pagination from '@/Components/UI/Pagination.vue';

const props = defineProps({ tamu: Object, filters: Object, sekolah: String });

const form = useForm({ nama: '', instansi: '', no_hp: '', jumlah_tamu: 1, bertemu: '', bertemu_user_id: '', keperluan: '' });

// Pilih orang yang ditemui (pegawai) -> otomatis dikirimi notifikasi
const cariStaf = ref('');
const hasilStaf = ref([]);
const terpilih = ref(null);
let timerStaf = null;
function onCariStaf() {
    clearTimeout(timerStaf);
    form.bertemu = cariStaf.value;
    form.bertemu_user_id = '';
    terpilih.value = null;
    if (cariStaf.value.trim().length < 2) return (hasilStaf.value = []);
    timerStaf = setTimeout(async () => {
        try {
            hasilStaf.value = (await window.axios.get(route('tamu.cari-staf'), { params: { q: cariStaf.value.trim() } })).data;
        } catch (e) {
            hasilStaf.value = [];
        }
    }, 250);
}
function pilihStaf(u) {
    terpilih.value = u;
    form.bertemu_user_id = u.id;
    form.bertemu = u.nama;
    cariStaf.value = u.nama;
    hasilStaf.value = [];
}
function simpan() {
    form.post(route('tamu.store'), { preserveScroll: true, onSuccess: () => { form.reset(); cariStaf.value = ''; terpilih.value = null; } });
}

const f = reactive({ dari: props.filters.dari, sampai: props.filters.sampai, cari: props.filters.cari ?? '' });
function terapkan() {
    router.get(route('tamu.index'), { dari: f.dari || undefined, sampai: f.sampai || undefined, cari: f.cari || undefined }, { preserveState: true, replace: true });
}
function pulang(t) {
    router.patch(route('tamu.pulang', t.id), {}, { preserveScroll: true });
}
function hapus(t) {
    if (confirm(`Hapus catatan tamu ${t.nama}?`)) router.delete(route('tamu.destroy', t.id), { preserveScroll: true });
}
function cetak() {
    const q = new URLSearchParams({ format: 'xlsx' });
    ['dari', 'sampai', 'cari'].forEach((k) => f[k] && q.set(k, f[k]));
    window.location.href = route('tamu.cetak') + '?' + q.toString();
}
</script>

<template>
    <AppLayout title="Buku Tamu">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Buku Tamu</h1>
                    <p class="mt-1 text-sm text-neutral-500">Catat tamu sekolah (umum). Untuk perizinan siswa oleh orang tua, gunakan Buku Tamu Perizinan di akun tatib.</p>
                </div>
                <button type="button" class="btn-primary inline-flex shrink-0 items-center gap-1.5" @click="cetak"><MaterialIcon name="download" class="text-lg" /> Unduh Excel</button>
            </div>

            <form class="card space-y-4 p-4 md:p-5" @submit.prevent="simpan">
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Nama tamu</label>
                        <input v-model="form.nama" type="text" class="input-field w-full" />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-danger">{{ form.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Instansi / asal</label>
                        <input v-model="form.instansi" type="text" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">No. HP</label>
                        <input v-model="form.no_hp" type="text" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Jumlah tamu</label>
                        <input v-model="form.jumlah_tamu" type="number" min="1" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Bertemu dengan</label>
                        <div class="relative">
                            <input v-model="cariStaf" type="text" class="input-field w-full" placeholder="Ketik nama guru / pegawai" @input="onCariStaf" />
                            <div v-if="hasilStaf.length" class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                                <button v-for="u in hasilStaf" :key="u.id" type="button" class="block w-full px-4 py-2 text-left text-sm hover:bg-neutral-50" @click="pilihStaf(u)">{{ u.nama }}</button>
                            </div>
                        </div>
                        <p v-if="terpilih" class="mt-1 text-xs text-green-700">{{ terpilih.nama }} akan menerima notifikasi.</p>
                        <p v-else-if="cariStaf" class="mt-1 text-xs text-neutral-400">Pilih dari daftar agar yang bersangkutan mendapat notifikasi.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Keperluan</label>
                        <input v-model="form.keperluan" type="text" maxlength="400" class="input-field w-full" />
                        <p v-if="form.errors.keperluan" class="mt-1 text-xs text-danger">{{ form.errors.keperluan }}</p>
                    </div>
                </div>
                <p class="text-xs text-neutral-500">Jam datang tercatat otomatis saat disimpan.</p>
                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing" class="btn-primary inline-flex items-center gap-1.5"><MaterialIcon name="save" class="text-lg" /> Simpan</button>
                </div>
            </form>

            <div class="space-y-3">
                <div class="card grid gap-2 p-3 sm:grid-cols-4">
                    <input v-model="f.dari" type="date" class="input-field" />
                    <input v-model="f.sampai" type="date" class="input-field" />
                    <input v-model="f.cari" type="text" class="input-field" placeholder="Cari nama / instansi / keperluan" @keyup.enter="terapkan" />
                    <button type="button" class="btn-primary inline-flex items-center justify-center gap-1.5" @click="terapkan"><MaterialIcon name="filter_alt" class="text-lg" /> Terapkan</button>
                </div>

                <div v-if="!tamu.data.length" class="card p-10 text-center text-sm text-neutral-400">Belum ada tamu pada rentang ini.</div>

                <div v-for="t in tamu.data" :key="t.id" class="card flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0 space-y-0.5 text-sm">
                        <p><span class="font-semibold text-neutral-900">{{ t.nama }}</span> <span class="text-xs text-neutral-500">{{ t.instansi }} - {{ t.jumlah }} orang</span></p>
                        <p class="text-neutral-700">{{ t.keperluan }}</p>
                        <p class="text-xs text-neutral-500">Bertemu {{ t.bertemu }}<span v-if="t.status_temu" class="ml-1 rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="t.status_temu === 'ditemui' ? 'bg-green-100 text-green-800' : t.status_temu === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800'">{{ t.status_temu_label }}</span><span v-if="t.catatan_tanggapan"> ({{ t.catatan_tanggapan }})</span> - {{ t.tanggal }} datang {{ t.datang }}<span v-if="t.pulang"> - pulang {{ t.pulang }}</span> - dicatat {{ t.petugas }}</p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <button v-if="!t.pulang" class="rounded-lg bg-neutral-100 px-3 py-1.5 text-xs font-medium text-neutral-700" @click="pulang(t)">Catat pulang</button>
                        <button class="btn-icon btn-icon-danger" title="Hapus" @click="hapus(t)"><MaterialIcon name="delete" class="text-lg" /></button>
                    </div>
                </div>
                <Pagination :links="tamu.links" />
            </div>
        </div>
    </AppLayout>
</template>
