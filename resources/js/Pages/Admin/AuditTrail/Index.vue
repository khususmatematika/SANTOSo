<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    logs: Object,
});

function formatAksi(aksi) {
    return { created: 'Tambah', updated: 'Ubah', deleted: 'Hapus' }[aksi] ?? aksi;
}

function aksiClass(aksi) {
    return (
        { created: 'bg-green-100 text-green-700', updated: 'bg-primary-50 text-primary-700', deleted: 'bg-red-100 text-red-700' }[aksi] ??
        'bg-neutral-100 text-neutral-600'
    );
}
</script>

<template>
    <AppLayout title="Audit Trail">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Audit Trail</h1>
                <p class="mt-1 text-sm text-neutral-500">Riwayat perubahan data penting di sistem, tidak dapat diedit atau dihapus.</p>
            </div>

            <div class="space-y-3 md:hidden">
                <div v-for="log in logs.data" :key="log.id" class="card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="aksiClass(log.aksi)">{{ formatAksi(log.aksi) }}</span>
                        <span class="text-xs text-neutral-500">{{ log.waktu }}</span>
                    </div>
                    <p class="mt-2 text-sm font-medium text-neutral-800">{{ log.model }}</p>
                    <p class="mt-1 text-sm text-neutral-600">{{ log.deskripsi }}</p>
                    <p class="mt-2 text-xs text-neutral-500">Oleh {{ log.pelaku }}</p>
                </div>
                <div v-if="logs.data.length === 0" class="card flex flex-col items-center gap-2 py-10 text-center">
                    <MaterialIcon name="history" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada aktivitas tercatat.</p>
                </div>
            </div>

            <div class="hidden overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card md:block">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Waktu</th>
                            <th class="px-4 py-3 text-left">Pelaku</th>
                            <th class="px-4 py-3 text-left">Aksi</th>
                            <th class="px-4 py-3 text-left">Data</th>
                            <th class="px-4 py-3 text-left">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-neutral-50">
                            <td class="whitespace-nowrap px-4 py-3 text-neutral-600">{{ log.waktu }}</td>
                            <td class="px-4 py-3 font-medium text-neutral-800">{{ log.pelaku }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="aksiClass(log.aksi)">{{ formatAksi(log.aksi) }}</span>
                            </td>
                            <td class="px-4 py-3 text-neutral-600">{{ log.model }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ log.deskripsi }}</td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="5" class="px-4 py-12 text-center">
                                <MaterialIcon name="history" class="text-3xl text-neutral-300" />
                                <p class="mt-1 text-sm text-neutral-400">Belum ada aktivitas tercatat.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap gap-1">
                <Link
                    v-for="(link, i) in logs.links"
                    :key="i"
                    :href="link.url || ''"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="[link.active ? 'bg-primary-900 text-white' : 'border border-neutral-200 bg-white text-neutral-600', !link.url ? 'pointer-events-none opacity-40' : 'hover:bg-primary-50']"
                    v-html="link.label"
                />
            </div>
        </div>
    </AppLayout>
</template>
