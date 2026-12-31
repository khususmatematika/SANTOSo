<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    tanggal: String,
    labelTanggal: String,
    hariLibur: Boolean,
    rows: Array,
    ringkasan: Object,
});

const tgl = ref(props.tanggal);

function ganti() {
    router.get(route('admin.jurnal.index'), { tanggal: tgl.value }, { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Monitoring Jurnal">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Monitoring Jurnal Mengajar</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ labelTanggal }}</p>
                </div>
                <input v-model="tgl" type="date" class="input-field sm:max-w-[11rem]" @change="ganti" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="event_note" class="text-2xl" /></span>
                    <div>
                        <p class="text-2xl font-bold text-neutral-900">{{ ringkasan.total }}</p>
                        <p class="text-xs font-medium text-neutral-500">Total sesi</p>
                    </div>
                </div>
                <div class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-green-50 text-success"><MaterialIcon name="task_alt" class="text-2xl" /></span>
                    <div>
                        <p class="text-2xl font-bold text-success">{{ ringkasan.terisi }}</p>
                        <p class="text-xs font-medium text-neutral-500">Jurnal terisi</p>
                    </div>
                </div>
                <div class="card flex items-center gap-4 p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-50 text-danger"><MaterialIcon name="pending_actions" class="text-2xl" /></span>
                    <div>
                        <p class="text-2xl font-bold text-danger">{{ ringkasan.belum }}</p>
                        <p class="text-xs font-medium text-neutral-500">Belum diisi</p>
                    </div>
                </div>
            </div>

            <div v-if="hariLibur" class="card flex flex-col items-center gap-2 py-12 text-center">
                <MaterialIcon name="weekend" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-500">Hari Minggu bukan hari sekolah.</p>
            </div>
            <div v-else-if="!rows.length" class="card flex flex-col items-center gap-2 py-12 text-center">
                <MaterialIcon name="event_busy" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-500">Tidak ada jadwal pada hari ini.</p>
            </div>

            <template v-else>
                <div class="space-y-3 md:hidden">
                    <div v-for="r in rows" :key="r.id" class="card p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-neutral-800">{{ r.mata_pelajaran }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.terisi ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">{{ r.terisi ? 'Terisi' : 'Belum' }}</span>
                        </div>
                        <p class="mt-1 text-xs text-neutral-500">{{ r.jam }} &middot; {{ r.kelas }} &middot; {{ r.guru }}</p>
                        <p v-if="r.terisi" class="mt-2 text-sm text-neutral-600">{{ r.materi ?? '-' }}</p>
                        <p v-if="r.terisi" class="mt-1 text-xs text-neutral-500">Tidak hadir: {{ r.jumlah_tidak_hadir }}</p>
                    </div>
                </div>

                <div class="hidden overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card md:block">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50 text-left text-xs font-semibold uppercase tracking-wide text-neutral-500">
                            <tr>
                                <th class="px-4 py-3">Jam</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3">Mapel</th>
                                <th class="px-4 py-3">Guru</th>
                                <th class="px-4 py-3">Jurnal</th>
                                <th class="px-4 py-3">Materi</th>
                                <th class="px-4 py-3 text-center">Tidak hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="r in rows" :key="r.id" class="hover:bg-neutral-50">
                                <td class="whitespace-nowrap px-4 py-3 text-neutral-600">{{ r.jam }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ r.kelas }}</td>
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ r.mata_pelajaran }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ r.guru }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.terisi ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">{{ r.terisi ? 'Terisi' : 'Belum' }}</span>
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-neutral-600">{{ r.materi ?? '-' }}</td>
                                <td class="px-4 py-3 text-center text-neutral-600">{{ r.terisi ? r.jumlah_tidak_hadir : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
