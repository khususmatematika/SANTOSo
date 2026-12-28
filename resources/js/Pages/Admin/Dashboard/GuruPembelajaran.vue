<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    guru: Object,
    pembelajarans: Array,
});
</script>

<template>
    <AppLayout title="Detail Nilai Guru">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <Link :href="route('admin.progres-nilai.index')" class="inline-flex items-center gap-1 text-sm font-medium text-primary-700 hover:underline">
                    <MaterialIcon name="arrow_back" class="text-lg" />
                    Kembali ke Progress Nilai
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">{{ guru.nama }}</h1>
                <p class="mt-1 text-sm text-neutral-500">Daftar pembelajaran yang diampu pada semester aktif.</p>
            </div>

            <div class="grid gap-3 lg:grid-cols-2">
                <Link
                    v-for="p in pembelajarans"
                    :key="p.id"
                    :href="route('admin.dashboard.guru.pembelajaran', [guru.id, p.id])"
                    class="card group block p-4 transition-all hover:border-primary-200 hover:bg-primary-50/40"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                                <MaterialIcon name="menu_book" class="text-xl" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-neutral-800">{{ p.mata_pelajaran }}</p>
                                <p class="text-xs text-neutral-500">{{ p.kelas_nama }} ({{ p.kelas_type }})</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="text-sm font-semibold text-neutral-700">{{ p.progress }}%</span>
                            <MaterialIcon name="chevron_right" class="text-neutral-300 group-hover:text-primary-700" />
                        </div>
                    </div>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                        <div class="h-1.5 rounded-full bg-primary-600 transition-all" :style="{ width: p.progress + '%' }" />
                    </div>
                </Link>
            </div>

            <div v-if="pembelajarans.length === 0" class="card flex flex-col items-center gap-2 py-12 text-center">
                <MaterialIcon name="menu_book" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Guru ini belum mengampu pembelajaran apapun pada semester aktif.</p>
            </div>
        </div>
    </AppLayout>
</template>
