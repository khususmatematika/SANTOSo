<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PenggunaFormModal from '@/Components/Pengguna/FormModal.vue';
import ImportPenggunaModal from '@/Components/Pengguna/ImportModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    penggunas: Array,
    roles: Array,
    siswaOptions: Array,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showFormModal = ref(false);
const editing = ref(null);
const showImportModal = ref(false);

function openCreate() {
    editing.value = null;
    showFormModal.value = true;
}

function openEdit(p) {
    editing.value = p;
    showFormModal.value = true;
}

function beralih(p) {
    if (!confirm(`Masuk sebagai "${p.nama}"?\n\nAnda bisa kembali ke akun admin lewat banner di atas halaman.`)) return;
    router.post(route('admin.beralih-akun.masuk', p.id));
}

function hapus(p) {
    if (!confirm(`Hapus pengguna "${p.nama}"?`)) return;
    router.delete(route('admin.pengguna.destroy', p.id));
}

function statusBadgeClass(status) {
    return status === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500';
}

const LABEL_ROLE = {
    admin: 'Kurikulum (Admin)',
    guru: 'Guru',
    tatib: 'Petugas Tatib',
    bk: 'Guru BK',
    piket: 'Piket KBM',
    kepala_sekolah: 'Kepala Sekolah',
    siswa: 'Siswa',
    orang_tua: 'Orang Tua',
};

function roleLabel(roles) {
    return (roles ?? []).map((r) => LABEL_ROLE[r] ?? r).join(', ') || '-';
}

const URUTAN_KELOMPOK = ['admin', 'guru', 'siswa', 'tatib', 'bk', 'piket', 'kepala_sekolah', 'orang_tua'];

// Hitung anggota per kelompok peran (pengguna dengan beberapa peran muncul di tiap kelompoknya).
const kelompok = computed(() => {
    const daftar = URUTAN_KELOMPOK.map((r) => ({ kunci: r, label: LABEL_ROLE[r] ?? r, jumlah: props.penggunas.filter((p) => p.roles.includes(r)).length }));
    const tanpa = props.penggunas.filter((p) => !(p.roles ?? []).length).length;
    if (tanpa) daftar.push({ kunci: '_tanpa', label: 'Tanpa peran', jumlah: tanpa });
    return daftar;
});

const aktifKelompok = ref('admin');

const pencarian = ref('');
const penggunaTersaring = computed(() => {
    const k = aktifKelompok.value;
    let daftar = props.penggunas;
    if (k === '_tanpa') daftar = daftar.filter((p) => !(p.roles ?? []).length);
    else if (k !== 'semua') daftar = daftar.filter((p) => p.roles.includes(k));
    if (!pencarian.value.trim()) return daftar;
    const kata = pencarian.value.toLowerCase();
    return daftar.filter((p) => p.nama.toLowerCase().includes(kata) || p.username.toLowerCase().includes(kata) || p.email.toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Data Pengguna">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Data Pengguna</h1>
                    <p class="mt-1 text-sm text-neutral-500">Kelola akun admin, guru, dan peran lain beserta hak aksesnya.</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.pengguna.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="showImportModal = true" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="upload" class="text-lg" />
                        <span>Impor</span>
                    </button>
                    <button @click="openCreate" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} baris berhasil diimport.</p>
                <p v-for="(pesan, i) in importResult.info" :key="'info' + i" class="mt-1 text-xs text-neutral-600">{{ pesan }}</p>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                        <li v-for="(pesan, i) in importResult.gagal" :key="i">{{ pesan }}</li>
                    </ul>
                </div>
            </div>

            <div class="-mx-4 overflow-x-auto px-4 md:mx-0 md:px-0">
                <div class="flex w-max gap-2 md:w-auto md:flex-wrap">
                    <button
                        v-for="k in kelompok"
                        :key="k.kunci"
                        type="button"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                        :class="aktifKelompok === k.kunci ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'"
                        @click="aktifKelompok = k.kunci"
                    >
                        {{ k.label }}
                        <span class="rounded-full px-1.5 text-xs" :class="aktifKelompok === k.kunci ? 'bg-white/20' : 'bg-neutral-100 text-neutral-500'">{{ k.jumlah }}</span>
                    </button>
                    <button
                        type="button"
                        class="whitespace-nowrap rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                        :class="aktifKelompok === 'semua' ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'"
                        @click="aktifKelompok = 'semua'"
                    >
                        Semua <span class="ml-1 text-xs opacity-70">{{ penggunas.length }}</span>
                    </button>
                </div>
            </div>

            <div class="relative w-full sm:max-w-xs">
                <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                <input v-model="pencarian" type="text" placeholder="Cari nama, username, atau email..." class="input-field w-full pl-10" />
            </div>

            <div class="space-y-3 md:hidden">
                <div v-for="p in penggunaTersaring" :key="p.id" class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-neutral-800">{{ p.nama }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(p.status)">{{ p.status }}</span>
                    </div>
                    <p class="mt-1 text-xs text-neutral-500">@{{ p.username }} &middot; {{ p.email }}</p>
                    <p class="mt-1 text-xs text-neutral-500">Role: <span class="font-medium">{{ roleLabel(p.roles) }}</span></p>
                    <p v-if="p.roles.includes('guru')" class="mt-1 text-xs text-neutral-500">NIP: {{ p.nip ?? '-' }}</p>
                    <div class="mt-3 flex justify-end gap-1 border-t border-neutral-100 pt-3">
                        <button v-if="$page.props.adalahAdminUtama && !p.roles.includes('admin') && p.status === 'aktif'" @click="beralih(p)" class="btn-icon btn-icon-warn" title="Masuk sebagai pengguna ini">
                                        <MaterialIcon name="switch_account" class="text-lg" />
                                    </button>
                                    <button @click="openEdit(p)" class="btn-icon btn-icon-edit" title="Edit">
                            <MaterialIcon name="edit" class="text-lg" />
                        </button>
                        <button @click="hapus(p)" class="btn-icon btn-icon-danger" title="Hapus">
                            <MaterialIcon name="delete" class="text-lg" />
                        </button>
                    </div>
                </div>
                <p v-if="penggunaTersaring.length === 0" class="py-8 text-center text-sm text-neutral-400">Tidak ada pengguna di kelompok ini.</p>
            </div>

            <div class="hidden overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card md:block">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Username</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Nama</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Role</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">NIP</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Email</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-neutral-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="p in penggunaTersaring" :key="p.id" class="group hover:bg-neutral-50">
                            <td class="px-4 py-3 text-neutral-600">{{ p.username }}</td>
                            <td class="px-4 py-3 font-medium text-neutral-800">{{ p.nama }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ roleLabel(p.roles) }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ p.roles.includes('guru') ? (p.nip ?? '-') : '-' }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ p.email }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(p.status)">{{ p.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button v-if="$page.props.adalahAdminUtama && !p.roles.includes('admin') && p.status === 'aktif'" @click="beralih(p)" class="btn-icon btn-icon-warn" title="Masuk sebagai pengguna ini">
                                        <MaterialIcon name="switch_account" class="text-lg" />
                                    </button>
                                    <button @click="openEdit(p)" class="btn-icon btn-icon-edit" title="Edit">
                                        <MaterialIcon name="edit" class="text-lg" />
                                    </button>
                                    <button @click="hapus(p)" class="btn-icon btn-icon-danger" title="Hapus">
                                        <MaterialIcon name="delete" class="text-lg" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="penggunaTersaring.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-neutral-400">Tidak ada pengguna di kelompok ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <PenggunaFormModal :show="showFormModal" :editing="editing" :roles="roles" :siswa-options="siswaOptions" @close="showFormModal = false" />
        <ImportPenggunaModal :show="showImportModal" @close="showImportModal = false" />
    </AppLayout>
</template>
