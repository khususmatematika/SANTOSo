<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { labelStatus, kelasStatus } from '@/utils/kehadiran';

const props = defineProps({
    anak: Array,
    siswa: Object,
    bulan: String,
    labelBulan: String,
    rows: Array,
    ringkasan: Object,
    semesterRekap: Object,
});

const bulan = ref(props.bulan);

function ganti() {
    router.get(route('portal.kehadiran'), { bulan: bulan.value, siswa_id: props.siswa?.id }, { preserveScroll: true, preserveState: true });
}

const KARTU = [
    ['hadir', 'Hadir', 'text-success', 'bg-green-50'],
    ['dispen', 'Dispen', 'text-blue-600', 'bg-blue-50'],
    ['sakit', 'Sakit', 'text-yellow-600', 'bg-yellow-50'],
    ['izin', 'Izin', 'text-purple-600', 'bg-purple-50'],
    ['alpa', 'Alpa', 'text-danger', 'bg-red-50'],
];
</script>

<template>
    <AppLayout title="Kehadiran">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.kehadiran" :extra="{ bulan }" />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Kehadiran</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ siswa?.nama ?? '-' }} &middot; {{ labelBulan }}</p>
                </div>
                <input v-model="bulan" type="month" class="input-field sm:max-w-[11rem]" @change="ganti" />
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div v-for="k in KARTU" :key="k[0]" class="card p-4 text-center">
                    <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full text-lg font-bold" :class="[k[2], k[3]]">{{ ringkasan[k[0]] }}</div>
                    <p class="mt-2 text-xs font-medium text-neutral-500">{{ k[1] }}</p>
                </div>
            </div>

            <div v-if="ringkasan.tidak_masuk" class="flex items-center gap-2 rounded-lg bg-orange-50 px-4 py-3 text-sm text-orange-700">
                <MaterialIcon name="hourglass_top" class="text-base" />
                {{ ringkasan.tidak_masuk }} data "tidak masuk" masih menunggu verifikasi petugas tata tertib.
            </div>

            <div v-if="semesterRekap && semesterRekap.persen !== null" class="card p-4">
                <div class="flex justify-between text-sm font-medium text-neutral-600">
                    <span>Persentase kehadiran semester ini</span>
                    <span class="text-neutral-900">{{ semesterRekap.persen }}%</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-success" :style="{ width: semesterRekap.persen + '%' }" /></div>
            </div>

            <div v-if="!rows.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="event_busy" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada data kehadiran pada bulan ini.</p>
            </div>

            <div class="space-y-2">
                <div v-for="r in rows" :key="r.id" class="card flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-xs text-neutral-500">{{ r.tanggal }} &middot; {{ r.jam }}</p>
                        <p class="font-semibold text-neutral-900">{{ r.mata_pelajaran }}</p>
                        <p class="text-xs text-neutral-400">{{ r.guru }}</p>
                        <p v-if="r.keterangan" class="mt-1 text-xs italic text-neutral-500">{{ r.keterangan }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="kelasStatus(r.status)">{{ labelStatus(r.status) }}</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
