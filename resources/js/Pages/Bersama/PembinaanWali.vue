<script setup>
import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    jurnal: Array,
    kelasList: Array,
    opsi: Object,
    filters: Object,
    tahunAjaran: Object,
});

const f = reactive({ ...props.filters });

let timer = null;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const q = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
        router.get(route('bersama.pembinaan-wali'), q, { preserveState: true, preserveScroll: true, replace: true });
    }, 300);
});

const WARNA = {
    selesai: 'bg-green-50 text-success',
    dipantau: 'bg-amber-50 text-amber-700',
    rujuk_bk: 'bg-blue-50 text-blue-700',
};
</script>

<template>
    <AppLayout title="Pembinaan Wali Kelas">
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Pembinaan Wali Kelas</h1>
                <p class="mt-1 text-sm text-neutral-500">Jurnal pembinaan yang ditulis wali kelas, tahun ajaran {{ tahunAjaran?.nama ?? '-' }} (hanya baca).</p>
            </div>

            <div class="card grid grid-cols-1 gap-3 p-4 md:grid-cols-4">
                <div class="relative">
                    <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                    <input v-model="f.cari" type="text" placeholder="Cari siswa atau topik" class="input-field pl-10" />
                </div>
                <select v-model="f.kelas" class="input-field">
                    <option value="">Semua kelas</option>
                    <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                </select>
                <select v-model="f.bidang" class="input-field">
                    <option value="">Semua bidang</option>
                    <option v-for="(t, k) in opsi.bidang" :key="k" :value="k">{{ t }}</option>
                </select>
                <select v-model="f.status" class="input-field">
                    <option value="">Semua status</option>
                    <option v-for="(t, k) in opsi.status" :key="k" :value="k">{{ t }}</option>
                </select>
            </div>

            <div v-if="jurnal.length === 0" class="card p-10 text-center text-sm text-neutral-400">Belum ada jurnal pembinaan.</div>

            <div v-for="j in jurnal" :key="j.id" class="card p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-neutral-500">
                            {{ j.label_tanggal }} &middot; Kelas {{ j.kelas }} &middot; Wali: {{ j.wali }} &middot; {{ j.sasaran === 'klasikal' ? 'Seluruh kelas' : j.siswa_nama }} &middot; {{ j.bidang_label }}
                        </p>
                        <p class="font-semibold text-neutral-900">{{ j.topik }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span v-if="j.bk" class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">BK: {{ j.bk }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="WARNA[j.status]">{{ j.status_label }}</span>
                    </div>
                </div>
                <dl class="mt-3 grid gap-3 text-sm md:grid-cols-3">
                    <div><dt class="text-xs font-medium text-neutral-400">Kondisi / masalah</dt><dd class="mt-0.5 text-neutral-700">{{ j.uraian }}</dd></div>
                    <div><dt class="text-xs font-medium text-neutral-400">Pembinaan dilakukan</dt><dd class="mt-0.5 text-neutral-700">{{ j.tindakan }}</dd></div>
                    <div><dt class="text-xs font-medium text-neutral-400">Tindak lanjut</dt><dd class="mt-0.5 text-neutral-700">{{ j.tindak_lanjut || '-' }}</dd></div>
                </dl>
            </div>
        </div>
    </AppLayout>
</template>
