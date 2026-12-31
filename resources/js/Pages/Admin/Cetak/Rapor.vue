<script setup>
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    kelasList: Array,
    tahunAjaranAktif: Object,
});

const expanded = ref({});

function toggleExpand(k) {
    expanded.value[k.id] = !expanded.value[k.id];
}

function urutSiswa(list) {
    return [...list].sort((a, b) => String(a.nama).localeCompare(String(b.nama), 'id', { sensitivity: 'base' }));
}
</script>

<template>
    <AppLayout title="Cetak Rapor">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Cetak Rapor</h1>
                <p class="mt-1 text-sm text-neutral-500">Pilih kelas, lalu pilih siswa untuk mengunduh rapor dalam format PDF.</p>
            </div>

            <div class="space-y-3">
                <div v-for="k in kelasList" :key="k.id" class="card overflow-hidden">
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <button @click="toggleExpand(k)" class="flex flex-1 items-center gap-3 text-left">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                                <MaterialIcon name="meeting_room" class="text-xl" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-neutral-800">{{ k.nama_kelas }} (Tingkat {{ k.tingkat }})</span>
                                <span class="block text-xs text-neutral-500">{{ k.siswa.length }} siswa</span>
                            </span>
                            <MaterialIcon :name="expanded[k.id] ? 'expand_less' : 'expand_more'" class="text-neutral-400" />
                        </button>
                        <a v-if="k.siswa.length > 0" :href="route('admin.cetak.rapor.download-sekelas', k.id)" target="_blank" class="btn-primary shrink-0">
                            <MaterialIcon name="download" class="text-lg" />
                            <span>Download Rapor 1 Kelas</span>
                        </a>
                    </div>

                    <div v-if="expanded[k.id]" class="border-t border-neutral-100 bg-neutral-50/50 p-4">
                        <div v-if="k.siswa.length === 0" class="flex flex-col items-center gap-2 py-6 text-center">
                            <MaterialIcon name="groups" class="text-3xl text-neutral-300" />
                            <p class="text-sm text-neutral-400">Belum ada anggota di kelas ini.</p>
                        </div>
                        <div v-else class="space-y-1">
                            <div v-for="s in urutSiswa(k.siswa)" :key="s.id" class="flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 text-sm hover:bg-primary-50/40">
                                <span class="min-w-0 truncate font-medium text-neutral-800">{{ s.nama }} <span class="font-normal text-neutral-400">({{ s.nis }})</span></span>
                                <a :href="route('admin.cetak.rapor.download', [k.id, s.id])" target="_blank" class="btn-secondary shrink-0 !px-3 !py-1 text-xs">
                                    <MaterialIcon name="picture_as_pdf" class="text-base" />
                                    <span>Download PDF</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="kelasList.length === 0" class="card flex flex-col items-center gap-2 py-12 text-center">
                    <MaterialIcon name="meeting_room" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada kelas reguler untuk tahun ajaran aktif.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
