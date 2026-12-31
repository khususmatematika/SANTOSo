<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    stats: Object,
    siswaSp: Array,
});
</script>

<template>
    <AppLayout title="Dashboard Kesiswaan">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Dashboard Kesiswaan</h1>
                <p class="mt-1 text-sm text-neutral-500">Ringkasan tata tertib tahun ajaran aktif.</p>
            </div>

            <Link v-if="stats.poin_menunggu" :href="route('tatib.pelanggaran.index', { status: 'menunggu' })" class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 hover:bg-amber-100">
                <span class="flex items-center gap-2"><MaterialIcon name="rule" /> <span><b>{{ stats.poin_menunggu }}</b> pelanggaran berulang menunggu konfirmasi poin dari tatib.</span></span>
                <span class="shrink-0 font-semibold">Tinjau</span>
            </Link>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link :href="route('tatib.kehadiran.index')" class="card group p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-50 text-orange-600"><MaterialIcon name="how_to_reg" /></div>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-neutral-900">{{ stats.belum_diverifikasi }}</p>
                    <p class="text-xs font-medium text-neutral-500">Kehadiran menunggu verifikasi</p>
                </Link>
                <Link :href="route('tatib.pelanggaran.index')" class="card group p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600"><MaterialIcon name="gavel" /></div>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-neutral-900">{{ stats.pelanggaran_hari_ini }}</p>
                    <p class="text-xs font-medium text-neutral-500">Pelanggaran dicatat hari ini</p>
                </Link>
                <Link :href="route('panggilan.index')" class="card group p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="campaign" /></div>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-neutral-900">{{ stats.panggilan_aktif }}</p>
                    <p class="text-xs font-medium text-neutral-500">Panggilan aktif</p>
                </Link>
                <Link :href="route('tatib.pelanggaran.index', { tab: 'rekap' })" class="card group p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-50 text-danger"><MaterialIcon name="warning" /></div>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-neutral-900">{{ stats.siswa_sp }}</p>
                    <p class="text-xs font-medium text-neutral-500">Siswa mencapai ambang SP</p>
                </Link>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-neutral-100 px-5 py-4">
                    <h2 class="font-semibold text-neutral-900">Siswa dengan poin tertinggi (sudah SP)</h2>
                </div>
                <div v-if="!siswaSp.length" class="flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="verified" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada siswa yang mencapai ambang SP.</p>
                </div>
                <ul v-else class="divide-y divide-neutral-100">
                    <li v-for="s in siswaSp" :key="s.id" class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-neutral-900">{{ s.nama }}</p>
                            <p class="text-xs text-neutral-400">{{ s.kelas }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="font-semibold text-neutral-700">{{ s.total }} poin</span>
                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-danger">{{ s.sp }}</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
