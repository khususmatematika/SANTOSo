<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({ pelanggaran: Array, tingkatSp: Array, ambang: { type: Number, default: 3 } });

const KATEGORI = { ringan: ['Ringan', 'bg-green-100 text-green-800'], sedang: ['Sedang', 'bg-amber-100 text-amber-800'], berat: ['Berat', 'bg-red-100 text-red-800'] };
</script>

<template>
    <AppLayout title="Aturan Poin & SP">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Aturan Poin &amp; SP</h1>
                <p class="mt-1 text-sm text-neutral-500">Daftar pelanggaran beserta poinnya, dan tingkat Surat Peringatan (SP) yang berlaku di sekolah.</p>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                <MaterialIcon name="info" class="mr-1 align-middle text-base" />
                Pelanggaran yang sama baru dikenai poin pada kejadian ke-{{ ambang }} dan seterusnya. Sebelum itu masuk pembinaan (tetap tercatat). Poin diterapkan setelah dikonfirmasi tatib.
            </div>

            <div>
                <h2 class="mb-2 font-semibold text-neutral-900">Tingkat SP</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div v-for="t in tingkatSp" :key="t.nama" class="card p-4">
                        <p class="text-lg font-bold text-danger">{{ t.nama }}</p>
                        <p class="text-xs text-neutral-500">Mulai {{ t.ambang_poin }} poin</p>
                        <p v-if="t.tindakan" class="mt-1 text-sm text-neutral-700">{{ t.tindakan }}</p>
                    </div>
                    <p v-if="!tingkatSp.length" class="text-sm text-neutral-400">Belum ada tingkat SP.</p>
                </div>
            </div>

            <div>
                <h2 class="mb-2 font-semibold text-neutral-900">Daftar pelanggaran &amp; poin</h2>
                <div class="card overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-neutral-50 text-left text-xs uppercase text-neutral-500"><tr><th class="px-3 py-2">Kode</th><th class="px-3 py-2">Pelanggaran</th><th class="px-3 py-2">Kategori</th><th class="px-3 py-2 text-right">Poin</th></tr></thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="p in pelanggaran" :key="p.kode">
                                <td class="px-3 py-2 text-neutral-500">{{ p.kode }}</td>
                                <td class="px-3 py-2">{{ p.nama }}</td>
                                <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="KATEGORI[p.kategori]?.[1]">{{ KATEGORI[p.kategori]?.[0] ?? p.kategori }}</span></td>
                                <td class="px-3 py-2 text-right font-semibold">{{ p.poin }}</td>
                            </tr>
                            <tr v-if="!pelanggaran.length"><td colspan="4" class="px-3 py-6 text-center text-neutral-400">Belum ada aturan.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
