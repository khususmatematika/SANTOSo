<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    guru: Object,
    pembelajaran: Object,
    tujuanPembelajarans: Array,
    siswaList: Array,
});

const siswaUrut = computed(() =>
    [...props.siswaList].sort((a, b) => String(a.nama).localeCompare(String(b.nama), 'id', { sensitivity: 'base' })),
);
</script>

<template>
    <AppLayout title="Detail Nilai">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <Link :href="route('admin.dashboard.guru', guru.id)" class="inline-flex items-center gap-1 text-sm font-medium text-primary-700 hover:underline">
                    <MaterialIcon name="arrow_back" class="text-lg" />
                    Kembali ke Daftar Pembelajaran {{ guru.nama }}
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">
                    {{ pembelajaran.mata_pelajaran }} - {{ pembelajaran.kelas_nama }}
                </h1>
                <p class="mt-1 text-sm text-neutral-500">Diampu oleh {{ guru.nama }} (tampilan hanya lihat)</p>
            </div>

            <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white shadow-card">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 text-left">NIS</th>
                            <th class="px-4 py-3 text-left">Nama</th>
                            <th v-for="(tp, index) in tujuanPembelajarans" :key="tp.id" class="px-4 py-3 text-left">TP {{ index + 1 }}</th>
                            <th class="px-4 py-3 text-left">ASAS</th>
                            <th class="px-4 py-3 text-left">Nilai Akhir</th>
                            <th class="px-4 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="s in siswaUrut" :key="s.nis" class="hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-3 text-neutral-600">{{ s.nis }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-neutral-800">{{ s.nama }}</td>
                            <td v-for="tp in tujuanPembelajarans" :key="tp.id" class="px-4 py-3 text-neutral-600">
                                {{ s.nilai_tp?.[tp.id] ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-neutral-600">{{ s.nilai_ujian_akhir ?? '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-neutral-800">{{ s.nilai_akhir ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="s.status === 'lengkap' ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'"
                                >
                                    {{ s.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="siswaList.length === 0">
                            <td :colspan="tujuanPembelajarans.length + 5" class="px-4 py-12 text-center">
                                <MaterialIcon name="groups" class="text-3xl text-neutral-300" />
                                <p class="mt-1 text-sm text-neutral-400">Belum ada siswa di kelas ini.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
