<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { KATEGORI_PELANGGARAN } from '@/utils/kehadiran';

defineProps({
    jenis: Array,
    sp: Array,
});

// ---------- Jenis pelanggaran ----------
const showJenis = ref(false);
const editJenis = ref(null);
const formJenis = useForm({ kode: '', nama: '', kategori: 'ringan', poin: 5, aktif: true });

function bukaJenis(j = null) {
    editJenis.value = j;
    formJenis.clearErrors();
    if (j) {
        formJenis.kode = j.kode;
        formJenis.nama = j.nama;
        formJenis.kategori = j.kategori;
        formJenis.poin = j.poin;
        formJenis.aktif = j.aktif;
    } else {
        formJenis.reset();
    }
    showJenis.value = true;
}

function simpanJenis() {
    const opt = { preserveScroll: true, onSuccess: () => (showJenis.value = false) };
    if (editJenis.value) formJenis.put(route('tatib.aturan-poin.jenis.update', editJenis.value.id), opt);
    else formJenis.post(route('tatib.aturan-poin.jenis.store'), opt);
}

function hapusJenis(j) {
    if (!confirm(`Hapus jenis pelanggaran "${j.nama}"?`)) return;
    router.delete(route('tatib.aturan-poin.jenis.destroy', j.id), { preserveScroll: true });
}

// ---------- Tingkat SP ----------
const showSp = ref(false);
const editSp = ref(null);
const formSp = useForm({ nama: '', ambang_poin: 25, tindakan: '' });

function bukaSp(s = null) {
    editSp.value = s;
    formSp.clearErrors();
    if (s) {
        formSp.nama = s.nama;
        formSp.ambang_poin = s.ambang_poin;
        formSp.tindakan = s.tindakan ?? '';
    } else {
        formSp.reset();
    }
    showSp.value = true;
}

function simpanSp() {
    const opt = { preserveScroll: true, onSuccess: () => (showSp.value = false) };
    if (editSp.value) formSp.put(route('tatib.aturan-poin.sp.update', editSp.value.id), opt);
    else formSp.post(route('tatib.aturan-poin.sp.store'), opt);
}

function hapusSp(s) {
    if (!confirm(`Hapus tingkat "${s.nama}"?`)) return;
    router.delete(route('tatib.aturan-poin.sp.destroy', s.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Aturan Poin & SP">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Aturan Poin &amp; Surat Peringatan</h1>
                <p class="mt-1 text-sm text-neutral-500">Tentukan jenis pelanggaran beserta poinnya, serta pada total poin berapa siswa mendapat SP.</p>
            </div>

            <!-- Tingkat SP -->
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-danger"><MaterialIcon name="warning" /></div>
                        <h2 class="font-semibold text-neutral-900">Ambang Poin SP</h2>
                    </div>
                    <button @click="bukaSp()" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tingkat SP</span>
                    </button>
                </div>
                <div v-if="!sp.length" class="flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="verified" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada tingkat SP.</p>
                </div>
                <ul v-else class="divide-y divide-neutral-100">
                    <li v-for="s in sp" :key="s.id" class="flex items-start justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-medium text-neutral-900">
                                {{ s.nama }}
                                <span class="badge bg-red-100 font-semibold text-danger">&ge; {{ s.ambang_poin }} poin</span>
                            </p>
                            <p v-if="s.tindakan" class="mt-0.5 text-sm text-neutral-500">{{ s.tindakan }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <button @click="bukaSp(s)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-lg" /></button>
                            <button @click="hapusSp(s)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Jenis pelanggaran -->
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600"><MaterialIcon name="gavel" /></div>
                        <h2 class="font-semibold text-neutral-900">Jenis Pelanggaran</h2>
                    </div>
                    <button @click="bukaJenis()" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Jenis</span>
                    </button>
                </div>

                <div v-if="!jenis.length" class="flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="gavel" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada jenis pelanggaran.</p>
                </div>

                <template v-else>
                    <!-- Kartu (mobile) -->
                    <ul class="divide-y divide-neutral-100 md:hidden">
                        <li v-for="j in jenis" :key="j.id" class="p-4" :class="j.aktif ? '' : 'opacity-50'">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs text-neutral-400">{{ j.kode }}</p>
                                    <p class="font-medium text-neutral-900">{{ j.nama }}</p>
                                </div>
                                <span class="shrink-0 text-lg font-bold text-neutral-900">{{ j.poin }}</span>
                            </div>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <span class="badge" :class="KATEGORI_PELANGGARAN[j.kategori]">{{ j.kategori }}</span>
                                    <span class="badge" :class="j.aktif ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ j.aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                                <span class="flex gap-1">
                                    <button @click="bukaJenis(j)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-lg" /></button>
                                    <button @click="hapusJenis(j)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                                </span>
                            </div>
                        </li>
                    </ul>

                    <!-- Tabel (desktop) -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-neutral-200 text-sm">
                            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">Kode</th>
                                    <th class="px-4 py-3 text-left">Pelanggaran</th>
                                    <th class="px-4 py-3 text-left">Kategori</th>
                                    <th class="px-4 py-3 text-center">Poin</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="j in jenis" :key="j.id" class="hover:bg-neutral-50" :class="j.aktif ? '' : 'opacity-50'">
                                    <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ j.kode }}</td>
                                    <td class="px-4 py-3 font-medium text-neutral-900">{{ j.nama }}</td>
                                    <td class="px-4 py-3"><span class="badge" :class="KATEGORI_PELANGGARAN[j.kategori]">{{ j.kategori }}</span></td>
                                    <td class="px-4 py-3 text-center font-semibold text-neutral-900">{{ j.poin }}</td>
                                    <td class="px-4 py-3"><span class="badge" :class="j.aktif ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ j.aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <button @click="bukaJenis(j)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-lg" /></button>
                                        <button @click="hapusJenis(j)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <p class="flex items-start gap-1.5 border-t border-neutral-100 px-5 py-3 text-xs text-neutral-400">
                    <MaterialIcon name="info" class="text-base" />
                    Mengubah poin tidak memengaruhi pelanggaran yang sudah tercatat. Jenis yang sudah dipakai sebaiknya dinonaktifkan, bukan dihapus.
                </p>
            </div>
        </div>

        <!-- Modal jenis -->
        <div v-if="showJenis" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="gavel" /></div>
                    <h2 class="text-lg font-semibold text-neutral-900">{{ editJenis ? 'Edit' : 'Tambah' }} Jenis Pelanggaran</h2>
                </div>
                <div class="mt-5 space-y-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-neutral-700">Kode</label>
                            <input v-model="formJenis.kode" type="text" class="input-field mt-1" />
                            <p v-if="formJenis.errors.kode" class="mt-1 text-xs text-danger">{{ formJenis.errors.kode }}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-neutral-700">Kategori</label>
                            <select v-model="formJenis.kategori" class="input-field mt-1">
                                <option value="ringan">Ringan</option><option value="sedang">Sedang</option><option value="berat">Berat</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nama pelanggaran</label>
                        <input v-model="formJenis.nama" type="text" class="input-field mt-1" />
                        <p v-if="formJenis.errors.nama" class="mt-1 text-xs text-danger">{{ formJenis.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Poin</label>
                        <input v-model="formJenis.poin" type="number" min="1" class="input-field mt-1" />
                        <p v-if="formJenis.errors.poin" class="mt-1 text-xs text-danger">{{ formJenis.errors.poin }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-neutral-700"><input v-model="formJenis.aktif" type="checkbox" class="rounded border-neutral-300 text-primary-600 focus:ring-primary-500" /> Aktif (dapat dipilih saat mencatat pelanggaran)</label>
                </div>
                <div class="mt-6 flex justify-end gap-2 border-t border-neutral-100 pt-4">
                    <button @click="showJenis = false" class="btn-ghost">Batal</button>
                    <button @click="simpanJenis" :disabled="formJenis.processing" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="check" class="text-lg" />
                        Simpan
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal SP -->
        <div v-if="showSp" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-md sm:rounded-2xl">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-50 text-danger"><MaterialIcon name="warning" /></div>
                    <h2 class="text-lg font-semibold text-neutral-900">{{ editSp ? 'Edit' : 'Tambah' }} Tingkat SP</h2>
                </div>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nama (mis. SP 1)</label>
                        <input v-model="formSp.nama" type="text" class="input-field mt-1" />
                        <p v-if="formSp.errors.nama" class="mt-1 text-xs text-danger">{{ formSp.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Diberikan pada total poin &ge;</label>
                        <input v-model="formSp.ambang_poin" type="number" min="1" class="input-field mt-1" />
                        <p v-if="formSp.errors.ambang_poin" class="mt-1 text-xs text-danger">{{ formSp.errors.ambang_poin }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Tindakan / pembinaan (opsional)</label>
                        <textarea v-model="formSp.tindakan" rows="3" class="input-field mt-1"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2 border-t border-neutral-100 pt-4">
                    <button @click="showSp = false" class="btn-ghost">Batal</button>
                    <button @click="simpanSp" :disabled="formSp.processing" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="check" class="text-lg" />
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
