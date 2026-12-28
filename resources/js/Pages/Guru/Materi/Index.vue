<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    mataPelajarans: Array,
});
</script>

<template>
    <AppLayout title="Materi & Tujuan Pembelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Materi & Tujuan Pembelajaran</h1>
                <p class="mt-1 text-sm text-neutral-500">Pilih mata pelajaran untuk melihat atau menulis materi beserta tujuan pembelajarannya. Materi dipilih guru saat mengisi jurnal; tujuan pembelajaran dipakai untuk nilai. Satu materi dapat memiliki satu atau lebih tujuan.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="mp in mataPelajarans"
                    :key="mp.id"
                    :href="route('guru.materi.show', mp.id)"
                    class="card group flex items-center gap-4 p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover"
                >
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg"
                        :class="mp.is_koordinator ? 'bg-primary-50 text-primary-700' : 'bg-neutral-100 text-neutral-400'"
                    >
                        <MaterialIcon name="menu_book" class="text-2xl" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3 class="truncate text-base font-semibold text-neutral-900">{{ mp.nama }}</h3>
                        <p class="text-xs text-neutral-400">{{ mp.jumlah }} materi &middot; {{ mp.jumlah_tp }} tujuan</p>
                        <span
                            class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="mp.is_koordinator ? 'bg-primary-50 text-primary-700' : 'bg-neutral-100 text-neutral-500'"
                        >
                            <MaterialIcon :name="mp.is_koordinator ? 'shield_person' : 'visibility'" class="text-sm" />
                            {{ mp.is_koordinator ? 'Koordinator' : 'Lihat saja' }}
                        </span>
                    </div>

                    <MaterialIcon name="chevron_right" class="shrink-0 text-neutral-300 transition-colors group-hover:text-primary-700" />
                </Link>

                <div v-if="mataPelajarans.length === 0" class="col-span-full">
                    <div class="card flex flex-col items-center justify-center gap-2 p-10 text-center">
                        <MaterialIcon name="menu_book" class="text-3xl text-neutral-300" />
                        <p class="text-sm text-neutral-400">Anda belum mengampu mata pelajaran apapun pada tahun ajaran aktif.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
