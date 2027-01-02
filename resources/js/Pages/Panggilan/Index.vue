<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PemilihSiswaKelas from '@/Components/Kesiswaan/PemilihSiswaKelas.vue';

const props = defineProps({
    bisaPanggil: Boolean,
    dariOptions: Array,
    kelasList: Array,
    aktif: Array,
    riwayat: Array,
    pollingDetik: Number,
});

const kelasId = ref(null);

const form = useForm({
    kelas_reguler_id: null,
    siswa_ids: [],
    alasan: '',
    dari: props.dariOptions[0] ?? null,
});

function panggil() {
    form.kelas_reguler_id = kelasId.value;
    form.post(route('panggilan.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('siswa_ids', 'alasan');
            kelasId.value = null;
        },
    });
}

function tutup(p, status) {
    router.patch(route('panggilan.update', p.id), { status }, { preserveScroll: true });
}

// Refresh otomatis daftar panggilan (tanpa mengganggu pilihan siswa).
let timer = null;
onMounted(() => {
    timer = setInterval(() => {
        if (document.hidden) return;
        router.reload({ only: ['aktif', 'riwayat'], preserveScroll: true, preserveState: true });
    }, (props.pollingDetik || 15) * 1000);
});
onBeforeUnmount(() => clearInterval(timer));

const LABEL_DARI = { tatib: 'Tatib', bk: 'BK', kesiswaan: 'Kesiswaan', kurikulum: 'Kurikulum', admin: 'Admin' };
const LABEL_PILIHAN = { tatib: 'Petugas Tatib', bk: 'Guru BK', kesiswaan: 'Admin Kesiswaan', kurikulum: 'Admin Kurikulum', admin: 'Admin Utama' };
</script>

<template>
    <AppLayout title="Panggilan Siswa">
        <div class="p-4 md:p-6">
            <h1 class="text-xl font-semibold text-neutral-800 md:text-2xl">Panggilan Siswa</h1>
            <p class="text-sm text-neutral-500">Daftar diperbarui otomatis setiap {{ pollingDetik }} detik.</p>

            <div class="mt-4 grid gap-4 lg:grid-cols-5">
                <!-- Pemanggilan -->
                <div v-if="bisaPanggil" class="rounded-lg border bg-white p-4 shadow-sm lg:col-span-3">
                    <h2 class="font-semibold text-neutral-800">Panggil Siswa</h2>
                    <div class="mt-3">
                        <PemilihSiswaKelas v-model="form.siswa_ids" v-model:kelas-id="kelasId" :kelas-list="kelasList" />
                    </div>

                    <div v-if="kelasId" class="mt-4 space-y-3">
                        <div v-if="dariOptions.length > 1">
                            <label class="block text-sm font-medium text-neutral-700">Memanggil sebagai</label>
                            <select v-model="form.dari" class="mt-1 w-full rounded-md border-neutral-300 text-sm">
                                <option v-for="d in dariOptions" :key="d" :value="d">{{ LABEL_PILIHAN[d] }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">3. Keperluan (opsional)</label>
                            <input v-model="form.alasan" type="text" placeholder="mis. Konfirmasi ketidakhadiran" class="mt-1 w-full rounded-md border-neutral-300 text-sm" />
                            <p v-if="form.errors.alasan" class="mt-1 text-xs text-red-600">{{ form.errors.alasan }}</p>
                        </div>
                        <p v-if="form.errors.siswa_ids" class="text-xs text-red-600">{{ form.errors.siswa_ids }}</p>
                        <button @click="panggil" :disabled="form.processing || !form.siswa_ids.length" class="w-full rounded-md bg-primary-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50">Panggil {{ form.siswa_ids.length }} siswa</button>
                    </div>
                </div>

                <!-- Daftar aktif -->
                <div class="space-y-4" :class="bisaPanggil ? 'lg:col-span-2' : 'lg:col-span-5'">
                    <div class="rounded-lg border bg-white p-4 shadow-sm">
                        <h2 class="font-semibold text-neutral-800">Sedang dipanggil <span class="ml-1 rounded-full bg-orange-100 px-2 py-0.5 text-xs text-orange-700">{{ aktif.length }}</span></h2>
                        <p v-if="!aktif.length" class="mt-3 text-sm text-neutral-400">Tidak ada panggilan aktif.</p>
                        <ul class="mt-3 divide-y divide-neutral-100">
                            <li v-for="p in aktif" :key="p.id" class="py-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-medium text-neutral-800">{{ p.siswa_nama }}</p>
                                        <p class="text-xs text-neutral-500">{{ p.kelas }} - {{ p.jam }} - dari {{ LABEL_DARI[p.dari] }} ({{ p.pemanggil }})</p>
                                        <p v-if="p.alasan" class="text-xs italic text-neutral-500">{{ p.alasan }}</p>
                                    </div>
                                    <div v-if="bisaPanggil && p.milik_saya" class="flex shrink-0 gap-2 text-xs">
                                        <button @click="tutup(p, 'selesai')" class="rounded-md bg-green-600 px-2.5 py-1 font-medium text-white hover:bg-green-700">Selesai</button>
                                        <button @click="tutup(p, 'batal')" class="rounded-md border border-neutral-300 px-2.5 py-1 text-neutral-600 hover:bg-neutral-50">Batal</button>
                                    </div>
                                    <p v-else-if="bisaPanggil" class="shrink-0 text-xs italic text-neutral-400">Diselesaikan oleh pemanggil</p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-lg border bg-white p-4 shadow-sm">
                        <h2 class="font-semibold text-neutral-800">Riwayat hari ini</h2>
                        <p v-if="!riwayat.length" class="mt-3 text-sm text-neutral-400">Belum ada.</p>
                        <ul class="mt-3 space-y-1.5 text-sm">
                            <li v-for="p in riwayat" :key="p.id" class="flex items-center justify-between">
                                <span class="truncate text-neutral-700">{{ p.siswa_nama }} <span class="text-xs text-neutral-400">{{ p.kelas }}</span></span>
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="p.status === 'selesai' ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ p.status }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
