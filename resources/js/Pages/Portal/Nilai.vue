<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    anak: Array,
    siswa: Object,
    rows: Array,
    rata: Number,
    filters: Object,
    tahunAjaranList: Array,
});

const f = reactive({ tahun_ajaran_id: props.filters.tahun_ajaran_id, semester: props.filters.semester });

function terapkan() {
    router.get(route('portal.nilai'), { ...f, siswa_id: props.siswa?.id }, { preserveScroll: true, preserveState: true });
}

function warna(n) {
    if (n === null || n === undefined) return 'text-neutral-400';
    if (n >= 85) return 'text-success';
    if (n >= 70) return 'text-primary-700';
    return 'text-warning';
}
</script>

<template>
    <AppLayout title="Nilai">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.nilai" :extra="{ ...f }" />

            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Nilai</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ siswa?.nama ?? '-' }}. Hanya nilai yang sudah dinyatakan lengkap oleh guru yang ditampilkan.</p>
                </div>
                <div class="flex gap-2">
                    <select v-model="f.tahun_ajaran_id" class="input-field sm:max-w-[12rem]" @change="terapkan">
                        <option v-for="t in tahunAjaranList" :key="t.id" :value="t.id">{{ t.nama }}</option>
                    </select>
                    <select v-model="f.semester" class="input-field sm:max-w-[10rem]" @change="terapkan">
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                </div>
            </div>

            <div v-if="rata !== null" class="card flex items-center gap-4 p-5">
                <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon name="grade" class="text-2xl" /></span>
                <div>
                    <p class="text-xs font-medium text-neutral-500">Rata-rata nilai akhir</p>
                    <p class="text-3xl font-bold tracking-tight text-neutral-900">{{ rata }}</p>
                </div>
            </div>

            <div v-if="!rows.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="grade" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada nilai yang dipublikasikan untuk periode ini.</p>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <div v-for="r in rows" :key="r.id" class="card p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-semibold text-neutral-900">{{ r.mata_pelajaran }}</p>
                        <p class="text-2xl font-bold" :class="warna(r.nilai_akhir)">{{ r.nilai_akhir ?? '-' }}</p>
                    </div>
                    <p v-if="r.nilai_ujian_akhir !== null" class="mt-1 text-xs text-neutral-500">ASAS: {{ r.nilai_ujian_akhir }}</p>
                    <p v-if="r.deskripsi" class="mt-2 border-t border-neutral-100 pt-2 text-sm text-neutral-600">{{ r.deskripsi }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
