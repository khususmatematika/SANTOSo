<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';

const props = defineProps({
    kegiatan: Array,
    bisaKelola: Boolean,
    jenisOptions: Array,
    hariOptions: Array,
    pembinaOptions: { type: Array, default: () => [] },
    tahunAjaran: String,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);
const showImport = ref(false);
const cariPembina = ref('');
const pembinaTerpilih = ref([]); // [{ id, nama }]
const hasilPembina = computed(() => {
    const q = cariPembina.value.trim().toLowerCase();
    if (q.length < 2) return [];
    return props.pembinaOptions.filter((u) => u.nama.toLowerCase().includes(q) && !form.pembina_ids.includes(u.id)).slice(0, 8);
});
function tambahPembina(u) {
    form.pembina_ids.push(u.id);
    pembinaTerpilih.value.push({ id: u.id, nama: u.nama });
    cariPembina.value = '';
    pembinaTerpilih.value = k ? k.pembina.map((p) => ({ id: p.id, nama: p.nama })) : [];
}
function hapusPembina(id) {
    form.pembina_ids = form.pembina_ids.filter((x) => x !== id);
    pembinaTerpilih.value = pembinaTerpilih.value.filter((p) => p.id !== id);
}
function toggleHari(kode) {
    form.hari = form.hari.includes(kode) ? form.hari.filter((x) => x !== kode) : [...form.hari, kode].sort();
}

const edit = ref(null); // null = tutup, 0 = baru, id = ubah
const form = useForm({ nama: '', jenis: 'ekstrakurikuler', hari: [], keterangan: '', aktif: true, pembina_ids: [] });

function buka(k) {
    edit.value = k ? k.id : 0;
    cariPembina.value = '';
    form.defaults({ nama: k?.nama ?? '', jenis: k?.jenis ?? 'ekstrakurikuler', hari: k?.hari ? [...k.hari] : [], keterangan: k?.keterangan ?? '', aktif: k?.aktif ?? true, pembina_ids: k ? k.pembina.map((p) => p.id) : [] }).reset();
    form.clearErrors();
}
function simpan() {
    const opsi = { preserveScroll: true, onSuccess: () => (edit.value = null) };
    edit.value ? form.put(route('ekstra.update', edit.value), opsi) : form.post(route('ekstra.store'), opsi);
}
function hapus(k) {
    if (confirm(`Hapus kegiatan "${k.nama}" beserta seluruh presensinya?`)) router.delete(route('ekstra.destroy', k.id));
}
const BADGE = { pramuka: 'bg-amber-100 text-amber-800', bakat_istimewa: 'bg-purple-100 text-purple-800', ekstrakurikuler: 'bg-blue-100 text-blue-800' };
</script>

<template>
    <AppLayout title="Ekstra dan BI">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">{{ bisaKelola ? 'Kelola Ekstra dan BI' : 'Kegiatan Saya' }}</h1>
                    <p class="mt-1 text-sm text-neutral-500">Pramuka, ekstrakurikuler, dan latihan Bakat Istimewa (BI) - tahun ajaran {{ tahunAjaran ?? '-' }}. {{ bisaKelola ? 'Atur kegiatan, pembina, dan anggota.' : 'Isi jurnal dan presensi (hadir / tidak hadir) kegiatan yang Anda bina.' }}</p>
                </div>
                <div v-if="bisaKelola" class="flex shrink-0 flex-wrap gap-2">
                    <a :href="route('ekstra.template')" class="btn-secondary inline-flex items-center gap-1.5"><MaterialIcon name="download" class="text-lg" /> Unduh Template</a>
                    <button class="btn-secondary inline-flex items-center gap-1.5" @click="showImport = true"><MaterialIcon name="upload" class="text-lg" /> Impor Excel</button>
                    <button class="btn-primary inline-flex items-center gap-1.5" @click="buka(null)"><MaterialIcon name="add" class="text-lg" /> Tambah Kegiatan</button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} kegiatan berhasil diproses.</p>
                <ul v-if="importResult.info?.length" class="mt-1 list-disc pl-5 text-xs text-neutral-600"><li v-for="(m, i) in importResult.info" :key="i">{{ m }}</li></ul>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger"><li v-for="(m, i) in importResult.gagal" :key="i">{{ m }}</li></ul>
                </div>
            </div>

            <div v-if="!kegiatan.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="sports_kabaddi" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">{{ bisaKelola ? 'Belum ada kegiatan. Tambahkan kegiatan lalu pilih pembinanya, atau gunakan Impor Excel (kegiatan, hari, pembina).' : 'Belum ada kegiatan yang Anda bina. Hubungi admin.' }}</p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div v-for="k in kegiatan" :key="k.id" class="card space-y-3 p-4" :class="k.aktif ? '' : 'opacity-60'">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-neutral-900">{{ k.nama }}</p>
                            <p class="text-xs text-neutral-500">{{ k.hari_label ?? 'Hari bebas' }}<span v-if="!k.aktif"> - nonaktif</span></p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="BADGE[k.jenis]">{{ k.jenis_label }}</span>
                    </div>
                    <p class="text-sm text-neutral-600">{{ k.anggota }} anggota - {{ k.pertemuan }} pertemuan</p>
                    <p class="text-xs text-neutral-500">Pembina: {{ k.pembina.length ? k.pembina.map((p) => p.nama).join(', ') : 'belum ditentukan' }}</p>
                    <div class="flex items-center gap-3">
                        <Link v-if="bisaKelola" :href="route('ekstra.anggota', k.id)" class="btn-primary inline-flex items-center gap-1.5 text-sm"><MaterialIcon name="groups" class="text-lg" /> Anggota</Link>
                        <Link v-else :href="route('ekstra.show', k.id)" class="btn-primary inline-flex items-center gap-1.5 text-sm"><MaterialIcon name="fact_check" class="text-lg" /> Presensi &amp; Rekap</Link>
                        <template v-if="bisaKelola">
                            <button class="btn-icon btn-icon-edit" title="Ubah kegiatan" @click="buka(k)"><MaterialIcon name="edit" class="text-lg" /></button>
                            <button class="btn-icon btn-icon-danger" title="Hapus kegiatan" @click="hapus(k)"><MaterialIcon name="delete" class="text-lg" /></button>
                        </template>
                    </div>
                </div>
            </div>

            <div v-if="edit !== null" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4" @click.self="edit = null">
                <form class="max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-t-2xl bg-white p-5 sm:rounded-2xl" @submit.prevent="simpan">
                    <h2 class="text-lg font-semibold">{{ edit ? 'Ubah kegiatan' : 'Tambah kegiatan' }}</h2>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Nama kegiatan</label>
                        <input v-model="form.nama" type="text" class="input-field w-full" placeholder="mis. Pramuka, Paskibra, Latihan OSN Matematika" />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-danger">{{ form.errors.nama }}</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Jenis</label>
                            <select v-model="form.jenis" class="input-field w-full"><option v-for="j in jenisOptions" :key="j.kode" :value="j.kode">{{ j.label }}</option></select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Hari latihan (boleh lebih dari satu)</label>
                            <div class="flex flex-wrap gap-1.5">
                                <button v-for="h in hariOptions" :key="h.kode" type="button" class="rounded-full px-3 py-1 text-xs font-semibold" :class="form.hari.includes(h.kode) ? 'bg-primary-600 text-white' : 'bg-neutral-100 text-neutral-600'" @click="toggleHari(h.kode)">{{ h.label }}</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Pembina</label>
                        <div v-if="pembinaTerpilih.length" class="mb-2 flex flex-wrap gap-1.5">
                            <span v-for="p in pembinaTerpilih" :key="p.id" class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-800">{{ p.nama }}
                                <button type="button" class="text-primary-600 hover:text-danger" title="Hapus pembina" @click="hapusPembina(p.id)"><MaterialIcon name="close" class="text-sm" /></button></span>
                        </div>
                        <div class="relative">
                            <input v-model="cariPembina" type="text" class="input-field w-full text-sm" placeholder="Cari nama guru untuk ditambahkan sebagai pembina" />
                            <div v-if="hasilPembina.length" class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                                <button v-for="u in hasilPembina" :key="u.id" type="button" class="block w-full px-4 py-2 text-left text-sm hover:bg-neutral-50" @click="tambahPembina(u)">{{ u.nama }}</button>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-neutral-500">Boleh lebih dari satu pembina. Yang dipilih otomatis mendapat peran Ekstra dan BI. Pembina dari luar sekolah: buat akunnya dulu di menu Pengguna dengan peran Ekstra dan BI.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Keterangan</label>
                        <input v-model="form.keterangan" type="text" maxlength="300" class="input-field w-full" />
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input v-model="form.aktif" type="checkbox" class="rounded border-neutral-300" /> Kegiatan aktif</label>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-700" @click="edit = null">Batal</button>
                        <button type="submit" :disabled="form.processing" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
        <ImportFileModal :show="showImport" title="Impor Kegiatan Ekstra & BI" import-route="ekstra.import" @close="showImport = false" />
    </AppLayout>
</template>
