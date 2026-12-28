<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    pembelajarans: Array,
});

function statusInfo(p) {
    if (!p.ada_pembobotan) return { label: 'Pembobotan Belum Diatur', badge: 'bg-yellow-50 text-warning', bar: 'bg-neutral-200' };
    if (p.progress >= 100) return { label: 'Lengkap', badge: 'bg-green-50 text-success', bar: 'bg-success' };
    if (p.progress > 0) return { label: 'Berjalan', badge: 'bg-blue-50 text-primary-700', bar: 'bg-primary-600' };
    return { label: 'Belum Mulai', badge: 'bg-neutral-100 text-neutral-500', bar: 'bg-neutral-300' };
}
</script>

<template>
    <AppLayout title="Input Nilai">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Input Nilai</h1>
                <p class="mt-1 text-sm text-neutral-500">Pilih kelas dan mata pelajaran untuk mulai menginput nilai.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="p in pembelajarans"
                    :key="p.id"
                    :href="route('guru.input-nilai.show', p.id)"
                    class="card group flex flex-col gap-4 p-5 transition-all hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-card-hover"
                >
                    <div class="flex items-start justify-between">
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-semibold text-neutral-900">{{ p.mata_pelajaran }}</h3>
                            <p class="mt-1 text-xs text-neutral-500">{{ p.kelas_nama }} ({{ p.kelas_type }})</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-xs font-semibold" :class="statusInfo(p).badge">
                            {{ statusInfo(p).label }}
                        </span>
                    </div>

                    <div v-if="p.ada_pembobotan" class="space-y-2">
                        <div class="flex justify-between text-xs font-medium text-neutral-500">
                            <span>Progress Input</span>
                            <span class="text-neutral-800">{{ p.progress }}%</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-full rounded-full transition-all" :class="statusInfo(p).bar" :style="{ width: p.progress + '%' }" />
                        </div>
                    </div>
                    <div v-else class="flex items-center gap-2 rounded-md bg-yellow-50 px-3 py-2 text-xs text-warning">
                        <MaterialIcon name="warning" class="text-base" />
                        Atur pembobotan terlebih dahulu untuk mulai input nilai.
                    </div>

                    <div class="mt-auto flex items-center justify-end gap-1 text-sm font-medium text-primary-700">
                        {{ p.ada_pembobotan ? 'Buka Input Nilai' : 'Atur Pembobotan' }}
                        <MaterialIcon name="arrow_forward" class="text-base transition-transform group-hover:translate-x-0.5" />
                    </div>
                </Link>

                <div v-if="pembelajarans.length === 0" class="col-span-full">
                    <div class="card flex flex-col items-center justify-center gap-2 p-10 text-center">
                        <MaterialIcon name="edit_note" class="text-3xl text-neutral-300" />
                        <p class="text-sm text-neutral-400">Anda belum ditugaskan mengajar mata pelajaran apapun pada semester ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
