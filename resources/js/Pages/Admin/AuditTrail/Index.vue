<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    logs: Object,
});

function formatAksi(aksi) {
    return { created: 'Tambah', updated: 'Ubah', deleted: 'Hapus' }[aksi] ?? aksi;
}
</script>

<template>
    <AppLayout title="Audit Trail">
        <div class="p-4 md:p-6">
            <h1 class="text-xl md:text-2xl font-semibold text-neutral-800">Audit Trail</h1>
            <p class="mt-1 text-sm text-neutral-500">Riwayat perubahan data penting di sistem, tidak dapat diedit atau dihapus.</p>

            <div class="mt-4 overflow-x-auto rounded-lg border bg-white shadow-sm">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Waktu</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Pelaku</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Aksi</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Data</th>
                            <th class="px-4 py-3 text-left font-medium text-neutral-600">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="px-4 py-3 text-neutral-600">{{ log.waktu }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ log.pelaku }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600">{{ formatAksi(log.aksi) }}</span>
                            </td>
                            <td class="px-4 py-3 text-neutral-600">{{ log.model }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ log.deskripsi }}</td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-neutral-400">Belum ada aktivitas tercatat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap gap-1">
                <Link
                    v-for="(link, i) in logs.links"
                    :key="i"
                    :href="link.url || ''"
                    class="rounded-md px-3 py-1 text-sm"
                    :class="[link.active ? 'bg-primary-700 text-white' : 'border bg-white text-neutral-600', !link.url ? 'pointer-events-none opacity-40' : 'hover:bg-neutral-50']"
                    v-html="link.label"
                />
            </div>
        </div>
    </AppLayout>
</template>
