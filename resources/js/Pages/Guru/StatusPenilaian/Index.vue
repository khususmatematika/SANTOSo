<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    pembelajarans: Array,
});

function statusInfo(progress) {
    if (progress >= 100) return { label: 'Lengkap', badge: 'bg-green-50 text-success', bar: 'bg-success' };
    if (progress > 0) return { label: 'Berjalan', badge: 'bg-yellow-50 text-warning', bar: 'bg-warning' };
    return { label: 'Belum Mulai', badge: 'bg-neutral-100 text-neutral-500', bar: 'bg-neutral-300' };
}
</script>

<template>
    <AppLayout title="Status Penilaian">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Status Penilaian</h1>
                <p class="mt-1 text-sm text-neutral-500">Progress pengisian nilai rapor pada semester aktif.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div v-for="(p, i) in pembelajarans" :key="i" class="card flex flex-col gap-4 p-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-base font-semibold leading-none text-neutral-900">{{ p.mata_pelajaran }}</h3>
                            <p class="mt-1 text-xs text-neutral-500">{{ p.kelas_nama }} ({{ p.kelas_type }})</p>
                        </div>
                        <span class="rounded-full px-2 py-1 text-xs font-semibold" :class="statusInfo(p.progress).badge">
                            {{ statusInfo(p.progress).label }}
                        </span>
                    </div>

                    <div class="flex items-center gap-4 text-xs text-neutral-500">
                        <div class="flex items-center gap-1">
                            <MaterialIcon name="group" class="text-base" /> {{ p.total_siswa }} Siswa
                        </div>
                        <div class="flex items-center gap-1">
                            <MaterialIcon name="check_circle" class="text-base" /> {{ p.siswa_lengkap }} Lengkap
                        </div>
                    </div>

                    <div class="mt-auto space-y-2">
                        <div class="flex justify-between text-xs font-medium text-neutral-500">
                            <span>Progress Input</span>
                            <span class="text-neutral-800">{{ p.progress }}%</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-full rounded-full" :class="statusInfo(p.progress).bar" :style="{ width: p.progress + '%' }" />
                        </div>
                    </div>
                </div>

                <div v-if="pembelajarans.length === 0" class="col-span-full">
                    <div class="card flex flex-col items-center justify-center gap-2 p-10 text-center">
                        <MaterialIcon name="assignment_turned_in" class="text-3xl text-neutral-300" />
                        <p class="text-sm text-neutral-400">Belum ada pembelajaran yang diampu pada semester aktif.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
