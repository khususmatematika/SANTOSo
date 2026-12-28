<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    rows: Array,
    gurus: { type: Array, default: () => [] },
    adalahAdmin: Boolean,
    stats: Object,
    kelasList: Array,
    kelasFilter: String,
    tahunAjaranAktif: Object,
});

// Bawaan: per guru dahulu, baru per mapel dan kelas.
const tab = ref(new URLSearchParams(window.location.search).get('tab') === 'mapel' ? 'mapel' : 'guru');

function onFilterChange(event) {
    router.get(
        route('bersama.status-penilaian'),
        { kelas: event.target.value || undefined, tab: tab.value === 'mapel' ? 'mapel' : undefined },
        { preserveState: true }
    );
}

function bukaDetail(row) {
    router.visit(route('bersama.status-penilaian.detail', row.id));
}

function initials(nama) {
    return nama
        .split(' ')
        .slice(0, 2)
        .map((s) => s.charAt(0).toUpperCase())
        .join('');
}

function progressColor(progress) {
    if (progress >= 100) return 'bg-success';
    if (progress >= 50) return 'bg-warning';
    return 'bg-danger';
}

function progressTextColor(progress) {
    if (progress >= 100) return 'text-success';
    if (progress >= 50) return 'text-warning';
    return 'text-danger';
}
</script>

<template>
    <AppLayout title="Status Penilaian">
        <div class="p-4 md:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Status Penilaian</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        Pantau progress input nilai oleh guru mata pelajaran. Tahun ajaran aktif: {{ tahunAjaranAktif?.nama ?? '-' }} (Semester {{ tahunAjaranAktif?.semester_aktif ?? '-' }})
                    </p>
                </div>
                <select :value="kelasFilter ?? ''" @change="onFilterChange" class="input-field w-full sm:w-56">
                    <option value="">Semua Kelas</option>
                    <option v-for="k in kelasList" :key="`${k.type}-${k.id}`" :value="`${k.type}:${k.id}`">{{ k.label }}</option>
                </select>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
                <div class="card flex flex-col gap-2 p-4">
                    <MaterialIcon name="monitoring" class="text-primary-700" />
                    <p class="text-sm text-neutral-500">Rata-rata per Guru</p>
                    <p class="text-2xl font-bold text-primary-900">{{ stats.rata_rata }}%</p>
                </div>
                <div class="card flex flex-col gap-2 p-4">
                    <div class="flex items-center justify-between">
                        <MaterialIcon name="school" class="text-primary-700" />
                    </div>
                    <p class="text-sm text-neutral-500">Total Mata Pelajaran</p>
                    <p class="text-2xl font-bold text-neutral-900">{{ stats.total_mapel }}</p>
                </div>
                <div class="card flex flex-col gap-2 p-4">
                    <div class="flex items-center justify-between">
                        <MaterialIcon name="check_circle" class="text-success" />
                        <span class="rounded bg-green-100 px-2 py-0.5 text-xs font-bold text-success">Lengkap</span>
                    </div>
                    <p class="text-sm text-neutral-500">Selesai Dinilai</p>
                    <p class="text-2xl font-bold text-neutral-900">{{ stats.selesai }}</p>
                </div>
                <div class="card flex flex-col gap-2 p-4">
                    <div class="flex items-center justify-between">
                        <MaterialIcon name="pending" class="text-warning" />
                        <span class="rounded bg-yellow-100 px-2 py-0.5 text-xs font-bold text-warning">Proses</span>
                    </div>
                    <p class="text-sm text-neutral-500">Sedang Berjalan</p>
                    <p class="text-2xl font-bold text-neutral-900">{{ stats.proses }}</p>
                </div>
                <div class="card flex flex-col gap-2 p-4">
                    <div class="flex items-center justify-between">
                        <MaterialIcon name="error" class="text-danger" />
                        <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-bold text-danger">Perhatian</span>
                    </div>
                    <p class="text-sm text-neutral-500">Belum Dimulai</p>
                    <p class="text-2xl font-bold text-neutral-900">{{ stats.belum_mulai }}</p>
                </div>
            </div>

            <div class="mt-6 inline-flex rounded-lg border border-neutral-200 bg-neutral-50 p-1">
                <button
                    v-for="t in [{ v: 'guru', l: 'Per Guru' }, { v: 'mapel', l: 'Per Mapel & Kelas' }]"
                    :key="t.v"
                    type="button"
                    class="rounded-md px-4 py-1.5 text-sm font-medium transition"
                    :class="tab === t.v ? 'bg-white text-primary-900 shadow-sm' : 'text-neutral-500 hover:text-neutral-800'"
                    @click="tab = t.v"
                >{{ t.l }}</button>
            </div>

            <div v-if="tab === 'guru'" class="mt-4 space-y-3">
                <div class="flex justify-end">
                    <a v-if="adalahAdmin" :href="route('admin.dashboard.export-progress')" class="btn-secondary inline-flex items-center gap-1.5 text-sm">
                        <MaterialIcon name="download" class="text-base" /> Unduh Excel
                    </a>
                </div>
                <div class="grid gap-3 lg:grid-cols-2">
                    <component
                        :is="adalahAdmin ? Link : 'div'"
                        v-for="g in gurus"
                        :key="g.id"
                        :href="adalahAdmin ? route('admin.dashboard.guru', g.id) : undefined"
                        class="group block rounded-xl border border-neutral-200 bg-white p-4 transition-all"
                        :class="adalahAdmin ? 'hover:border-primary-200 hover:bg-primary-50/40' : ''"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">{{ initials(g.nama) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-neutral-800">{{ g.nama }}</p>
                                    <p class="text-xs text-neutral-500">{{ g.jumlah_pembelajaran }} pembelajaran diampu</p>
                                </div>
                            </div>
                            <span class="text-sm font-semibold" :class="progressTextColor(g.progress)">{{ g.progress }}%</span>
                        </div>
                        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-full rounded-full" :class="progressColor(g.progress)" :style="{ width: g.progress + '%' }" />
                        </div>
                    </component>
                    <p v-if="gurus.length === 0" class="text-sm text-neutral-400">Tidak ada data.</p>
                </div>
            </div>

            <div v-show="tab === 'mapel'" class="mt-4 hidden overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card md:block">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-neutral-200 bg-neutral-50">
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Mata Pelajaran</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Guru Pengampu</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kelas</th>
                            <th class="w-1/3 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Progress Penilaian</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="row in rows" :key="row.id" class="group transition-colors hover:bg-neutral-50">
                            <td class="px-4 py-3 text-neutral-800">{{ row.mata_pelajaran }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">
                                        {{ initials(row.guru_nama) }}
                                    </div>
                                    <span class="text-neutral-700">{{ row.guru_nama }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-neutral-600">
                                {{ row.kelas_nama }}
                                <span class="ml-1 rounded-full bg-neutral-100 px-2 py-0.5 text-xs text-neutral-500">{{ row.kelas_type }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-neutral-100">
                                        <div class="h-full rounded-full" :class="progressColor(row.progress)" :style="{ width: row.progress + '%' }" />
                                    </div>
                                    <span class="w-10 text-xs font-semibold" :class="progressTextColor(row.progress)">{{ row.progress }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button @click="bukaDetail(row)" class="btn-action">
                                    Detail
                                </button>
                            </td>
                        </tr>
                        <tr v-if="rows.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-neutral-400">Tidak ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-show="tab === 'mapel'" class="mt-6 flex flex-col gap-4 md:hidden">
                <div v-for="row in rows" :key="row.id" class="card flex flex-col gap-3 p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-neutral-900">{{ row.mata_pelajaran }}</h3>
                            <p class="text-xs text-neutral-500">{{ row.kelas_nama }} ({{ row.kelas_type }})</p>
                        </div>
                        <span class="rounded px-2 py-1 text-xs font-bold" :class="[progressColor(row.progress).replace('bg-', 'bg-').concat(' bg-opacity-10'), progressTextColor(row.progress)]">
                            {{ row.progress }}%
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-50 text-[10px] font-bold text-primary-700">
                            {{ initials(row.guru_nama) }}
                        </div>
                        <span class="text-sm text-neutral-600">{{ row.guru_nama }}</span>
                    </div>

                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                        <div class="h-full rounded-full" :class="progressColor(row.progress)" :style="{ width: row.progress + '%' }" />
                    </div>

                    <button @click="bukaDetail(row)" class="mt-1 w-full rounded border border-primary-700 py-2 text-sm font-medium text-primary-700">
                        Detail
                    </button>
                </div>

                <p v-if="rows.length === 0" class="text-center text-sm text-neutral-400">Tidak ada data.</p>
            </div>
        </div>
    </AppLayout>
</template>
