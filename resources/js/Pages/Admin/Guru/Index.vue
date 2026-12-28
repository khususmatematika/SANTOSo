<script setup>
import { router, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ToggleSwitch from '@/Components/Shared/ToggleSwitch.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    gurus: Array,
    mataPelajarans: Array,
    tahunAjaranAktif: Object,
    pengaturan: Object,
});

const showKoordinasiModal = ref(false);
const guruDikelola = ref(null);

const koordinasiForm = useForm({
    mata_pelajaran_id: '',
});

function openKoordinasi(guru) {
    guruDikelola.value = guru;
    koordinasiForm.reset();
    showKoordinasiModal.value = true;
}

function tambahKoordinasi() {
    koordinasiForm.post(route('admin.guru.koordinator-mapel.store', guruDikelola.value.id), {
        preserveScroll: true,
        onSuccess: () => koordinasiForm.reset(),
    });
}

function hapusKoordinasi(km) {
    if (!confirm(`Hapus penetapan koordinator untuk "${km.nama_mapel}"?`)) return;
    router.delete(route('admin.koordinator-mapel.destroy', km.id), { preserveScroll: true });
}

function toggleIzinGlobal() {
    router.patch(route('admin.pengaturan.toggle-izin-lihat-nilai-guru-lain'), {}, { preserveScroll: true });
}

function simpanKode(guru, event) {
    const nilai = event.target.value.trim();
    if (String(guru.kode ?? '') === nilai) return;
    router.patch(route('admin.guru.kode.update', guru.id), { kode: nilai === '' ? null : nilai }, {
        preserveScroll: true,
        onError: (e) => { alert(e.kode ?? 'Kode tidak valid.'); event.target.value = guru.kode ?? ''; },
    });
}

const pencarian = ref('');
const guruTersaring = computed(() => {
    if (!pencarian.value.trim()) return props.gurus;
    const kata = pencarian.value.toLowerCase();
    return props.gurus.filter((g) => g.nama.toLowerCase().includes(kata) || g.email.toLowerCase().includes(kata) || String(g.kode ?? '') === kata || (g.nip ?? '').toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Data Guru">
        <div class="p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Manajemen Data Guru</h1>
                <p class="mt-1 text-sm text-neutral-500">
                    Kelola informasi guru, penugasan koordinator mata pelajaran, dan hak akses. Tahun ajaran aktif: {{ tahunAjaranAktif?.nama ?? '-' }}
                </p>
            </div>

            <div class="mt-4 flex items-start gap-3 rounded-lg border border-primary-100 bg-primary-50 p-4 text-sm text-primary-800">
                <MaterialIcon name="info" class="mt-0.5 shrink-0" />
                <p>
                    Data guru berasal dari Data Pengguna dengan role "guru". Untuk menambah guru baru atau mengubah NIP, buka
                    <Link :href="route('admin.pengguna.index')" class="font-semibold underline hover:text-primary-900">Data Pengguna</Link>.
                </p>
            </div>

            <div class="mt-4 flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 shadow-card">
                <div>
                    <p class="text-sm font-medium text-neutral-800">Izin Lihat Nilai Guru Lain (Koordinator Mapel)</p>
                    <p class="text-xs text-neutral-500">Berlaku untuk <span class="font-medium">semua</span> koordinator mapel di semua mata pelajaran, bukan pengaturan per guru.</p>
                </div>
                <ToggleSwitch :model-value="pengaturan.boleh_lihat_nilai_guru_lain" @update:model-value="toggleIzinGlobal" />
            </div>

            <div class="mt-4 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card">
                <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                    <div class="relative max-w-md">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="pencarian" type="text" placeholder="Cari kode, NIP, atau nama guru..." class="input-field pl-10" />
                    </div>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="w-14 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">No</th>
                                <th class="w-24 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kode</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">NIP</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama Guru</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Email</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Koordinator Mapel</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(guru, index) in guruTersaring" :key="guru.id" class="group transition-colors hover:bg-neutral-50">
                                <td class="px-4 py-3 text-neutral-500">{{ index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <input
                                        type="number" min="1" max="9999" :value="guru.kode ?? ''" placeholder="-"
                                        class="input-field w-20 py-1 text-center font-semibold"
                                        @change="simpanKode(guru, $event)"
                                    />
                                </td>
                                <td class="px-4 py-3 text-neutral-600">{{ guru.nip ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ guru.nama }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ guru.email }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="km in guru.koordinatorMapel"
                                            :key="km.id"
                                            class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700"
                                        >
                                            {{ km.nama_mapel }}
                                            <button @click="hapusKoordinasi(km)" class="text-primary-400 hover:text-red-600">
                                                <MaterialIcon name="close" class="text-sm" />
                                            </button>
                                        </span>
                                        <span v-if="guru.koordinatorMapel.length === 0" class="text-xs text-neutral-400">Belum ada penetapan</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        @click="openKoordinasi(guru)"
                                        class="btn-action"
                                        title="Tetapkan Koordinator Mapel"
                                    >
                                        <MaterialIcon name="add_moderator" class="text-base" />
                                        Koordinasi
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="guruTersaring.length === 0">
                                <td colspan="7" class="px-4 py-6 text-center text-neutral-400">Tidak ada guru yang cocok.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="guru in guruTersaring" :key="guru.id" class="rounded-lg border border-neutral-200 p-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="font-semibold text-neutral-800">{{ guru.nama }}</p>
                                <p class="text-xs text-neutral-500">{{ guru.email }}</p>
                                <p class="text-xs text-neutral-500">NIP: {{ guru.nip ?? '-' }}</p>
                                <label class="mt-1 flex items-center gap-2 text-xs text-neutral-500">Kode
                                    <input type="number" min="1" max="9999" :value="guru.kode ?? ''" class="input-field w-20 py-1 text-center font-semibold" @change="simpanKode(guru, $event)" />
                                </label>
                            </div>
                            <button @click="openKoordinasi(guru)" class="btn-icon btn-icon-primary h-9 w-9">
                                <MaterialIcon name="add_moderator" />
                            </button>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5 border-t border-neutral-100 pt-3">
                            <span
                                v-for="km in guru.koordinatorMapel"
                                :key="km.id"
                                class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700"
                            >
                                {{ km.nama_mapel }}
                                <button @click="hapusKoordinasi(km)" class="text-primary-400 hover:text-red-600">
                                    <MaterialIcon name="close" class="text-sm" />
                                </button>
                            </span>
                            <span v-if="guru.koordinatorMapel.length === 0" class="text-xs text-neutral-400">Belum ada penetapan koordinator.</span>
                        </div>
                    </div>

                    <p v-if="guruTersaring.length === 0" class="text-center text-sm text-neutral-400">Tidak ada guru yang cocok.</p>
                </div>
            </div>
        </div>

        <div v-if="showKoordinasiModal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4">
            <div class="w-full rounded-t-lg bg-white p-5 shadow-lg sm:max-w-sm sm:rounded-lg">
                <h2 class="text-lg font-semibold text-neutral-800">Tetapkan Koordinator - {{ guruDikelola?.nama }}</h2>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-neutral-700">Mata Pelajaran</label>
                    <select v-model="koordinasiForm.mata_pelajaran_id" class="input-field mt-1">
                        <option value="" disabled>Pilih mata pelajaran</option>
                        <option v-for="mp in mataPelajarans" :key="mp.id" :value="mp.id">{{ mp.nama }}</option>
                    </select>
                    <p v-if="koordinasiForm.errors.mata_pelajaran_id" class="mt-1 text-xs text-red-600">{{ koordinasiForm.errors.mata_pelajaran_id }}</p>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button @click="showKoordinasiModal = false" class="btn-secondary">Tutup</button>
                    <button @click="tambahKoordinasi" :disabled="koordinasiForm.processing" class="btn-primary">Tambahkan</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
