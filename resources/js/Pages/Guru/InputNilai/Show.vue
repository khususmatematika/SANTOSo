<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import PembobotanForm from '@/Components/InputNilai/PembobotanForm.vue';
import NilaiMatrix from '@/Components/InputNilai/NilaiMatrix.vue';

defineProps({
    pembelajaran: Object,
    tujuanPembelajarans: Array,
    pembobotan: Object,
    siswaList: Array,
});

const editingPembobotan = ref(false);
</script>

<template>
    <AppLayout title="Input Nilai">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <Link :href="route('guru.input-nilai.index')" class="flex items-center gap-1 text-sm text-primary-700 hover:underline">
                    <MaterialIcon name="arrow_back" class="text-base" />
                    Kembali ke Daftar Kelas
                </Link>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">Input Nilai Siswa</h1>
                <p class="mt-1 text-sm text-neutral-500">Isi nilai sumatif dan formatif untuk perhitungan rapor otomatis.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card p-4 xl:col-span-1">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-neutral-800">
                        <MaterialIcon name="filter_alt" class="text-base" /> Parameter Kelas
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div>
                            <p class="text-xs text-neutral-500">Kelas</p>
                            <p class="font-medium text-neutral-800">{{ pembelajaran.kelas_nama }} ({{ pembelajaran.kelas_type }})</p>
                        </div>
                        <div>
                            <p class="text-xs text-neutral-500">Mata Pelajaran</p>
                            <p class="font-medium text-neutral-800">{{ pembelajaran.mata_pelajaran }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-neutral-500">Semester</p>
                            <p class="font-medium capitalize text-neutral-800">{{ pembelajaran.semester }}</p>
                        </div>
                    </div>
                </div>

                <PembobotanForm
                    v-if="!pembobotan || editingPembobotan"
                    :pembelajaran="pembelajaran"
                    :tujuan-pembelajarans="tujuanPembelajarans"
                    :existing-pembobotan="editingPembobotan ? pembobotan : null"
                    class="xl:col-span-2"
                    @saved="editingPembobotan = false"
                    @cancel="editingPembobotan = false"
                />
                <div v-else class="card p-4 xl:col-span-2">
                    <div class="flex items-center justify-between">
                        <h3 class="flex items-center gap-2 text-sm font-semibold text-neutral-800">
                            <MaterialIcon name="balance" class="text-base" /> Pembobotan Nilai (%)
                        </h3>
                        <div class="flex items-center gap-2">
                            <span class="rounded-md bg-neutral-100 px-2 py-1 text-xs font-medium text-primary-700">Total: 100%</span>
                            <button @click="editingPembobotan = true" class="flex items-center gap-1 rounded-md border border-neutral-200 px-2 py-1 text-xs font-medium text-neutral-600 hover:bg-neutral-50">
                                <MaterialIcon name="edit" class="text-sm" /> Edit
                            </button>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <div v-for="(bt, i) in pembobotan.pembobotan_tp" :key="bt.id" class="rounded-md border border-neutral-200 px-3 py-1.5 text-xs">
                            <span class="text-neutral-500">TP {{ i + 1 }}:</span> <span class="font-semibold text-neutral-800">{{ bt.bobot }}%</span>
                        </div>
                        <div class="rounded-md border border-primary-200 bg-primary-50 px-3 py-1.5 text-xs">
                            <span class="text-primary-600">ASAS:</span> <span class="font-semibold text-primary-800">{{ pembobotan.bobot_ujian_akhir }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <NilaiMatrix
                v-if="pembobotan && !editingPembobotan"
                :pembelajaran="pembelajaran"
                :tujuan-pembelajarans="tujuanPembelajarans"
                :pembobotan="pembobotan"
                :siswa-list="siswaList"
            />
        </div>
    </AppLayout>
</template>
