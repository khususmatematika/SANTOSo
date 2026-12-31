<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    kelasList: Array,
    tahunAjaranAktif: Object,
});
</script>

<template>
    <AppLayout title="Cetak Leger">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Cetak Leger</h1>
                <p class="mt-1 text-sm text-neutral-500">Pilih kelas untuk mengunduh leger nilai dalam format PDF atau Excel.</p>
            </div>

            <div class="grid gap-3 lg:grid-cols-2">
                <div v-for="k in kelasList" :key="k.id" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <MaterialIcon name="meeting_room" class="text-xl" />
                        </span>
                        <div>
                            <p class="font-medium text-neutral-800">{{ k.nama_kelas }}</p>
                            <p class="text-xs text-neutral-500">Tingkat {{ k.tingkat }}</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a :href="route('admin.cetak.leger.download', k.id)" target="_blank" class="btn-primary">
                            <MaterialIcon name="picture_as_pdf" class="text-lg" />
                            <span>PDF</span>
                        </a>
                        <a :href="route('admin.cetak.leger.download-excel', k.id)" class="btn-secondary">
                            <MaterialIcon name="table_view" class="text-lg" />
                            <span>Excel</span>
                        </a>
                    </div>
                </div>
            </div>

            <div v-if="kelasList.length === 0" class="card flex flex-col items-center gap-2 py-12 text-center">
                <MaterialIcon name="meeting_room" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada kelas reguler untuk tahun ajaran aktif.</p>
            </div>
        </div>
    </AppLayout>
</template>
