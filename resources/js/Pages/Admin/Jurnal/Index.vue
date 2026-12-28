<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    tanggal: String,
    labelTanggal: String,
    hariLibur: Boolean,
    rows: Array,
    ringkasan: Object,
});

const tgl = ref(props.tanggal);

function ganti() {
    router.get(route('admin.jurnal.index'), { tanggal: tgl.value }, { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Monitoring Jurnal">
        <div class="p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-neutral-800 md:text-2xl">Monitoring Jurnal Mengajar</h1>
                    <p class="text-sm text-neutral-500">{{ labelTanggal }}</p>
                </div>
                <input v-model="tgl" type="date" class="input-field sm:max-w-[11rem]" @change="ganti" />
            </div>

            <div class="mt-4 grid grid-cols-3 gap-3">
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm">
                    <p class="text-2xl font-bold text-neutral-800">{{ ringkasan.total }}</p>
                    <p class="text-xs text-neutral-500">Total sesi</p>
                </div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm">
                    <p class="text-2xl font-bold text-green-600">{{ ringkasan.terisi }}</p>
                    <p class="text-xs text-neutral-500">Jurnal terisi</p>
                </div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm">
                    <p class="text-2xl font-bold text-red-600">{{ ringkasan.belum }}</p>
                    <p class="text-xs text-neutral-500">Belum diisi</p>
                </div>
            </div>

            <p v-if="hariLibur" class="mt-6 text-center text-sm text-neutral-500">Hari Minggu bukan hari sekolah.</p>
            <p v-else-if="!rows.length" class="mt-6 text-center text-sm text-neutral-500">Tidak ada jadwal pada hari ini.</p>

            <div v-else class="mt-4 overflow-x-auto rounded-lg border bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-left text-xs uppercase text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Jam</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Mapel</th>
                            <th class="px-4 py-3">Guru</th>
                            <th class="px-4 py-3">Jurnal</th>
                            <th class="px-4 py-3">Materi</th>
                            <th class="px-4 py-3 text-center">Tidak hadir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="r in rows" :key="r.id">
                            <td class="whitespace-nowrap px-4 py-3">{{ r.jam }}</td>
                            <td class="px-4 py-3">{{ r.kelas }}</td>
                            <td class="px-4 py-3">{{ r.mata_pelajaran }}</td>
                            <td class="px-4 py-3">{{ r.guru }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.terisi ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">{{ r.terisi ? 'Terisi' : 'Belum' }}</span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-neutral-600">{{ r.materi ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ r.terisi ? r.jumlah_tidak_hadir : '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
