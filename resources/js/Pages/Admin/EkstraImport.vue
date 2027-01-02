<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);
const showImport = ref(false);
</script>

<template>
    <AppLayout title="Impor Ekstra & BI">
        <div class="mx-auto max-w-3xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Impor Ekstra &amp; BI</h1>
                <p class="mt-1 text-sm text-neutral-500">Impor kegiatan (Pramuka, ekstrakurikuler, latihan Bakat Istimewa), pembina, dan anggota dari satu berkas Excel.</p>
            </div>

            <div class="card space-y-3 p-5 text-sm text-neutral-700">
                <p class="font-semibold text-neutral-900">Isi berkas (2 sheet)</p>
                <ul class="list-disc space-y-1 pl-5">
                    <li><b>Kegiatan</b>: nama, jenis (ekstrakurikuler / pramuka / bakat istimewa), hari (boleh kosong), pembina (username akun guru, pisahkan koma jika lebih dari satu).</li>
                    <li><b>Anggota</b>: nama kegiatan (persis sama dengan sheet Kegiatan) dan NIS siswa.</li>
                </ul>
                <p class="text-xs text-neutral-500">Akun pembina harus sudah ada di Data Pengguna; peran "Ekstra dan BI" diberikan otomatis. Kegiatan bernama sama di tahun ajaran aktif diperbarui, anggota hanya ditambahkan.</p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a :href="route('admin.ekstra.template')" class="btn-secondary inline-flex items-center gap-1.5"><MaterialIcon name="download" class="text-lg" /> Unduh Template</a>
                    <button type="button" class="btn-primary inline-flex items-center gap-1.5" @click="showImport = true"><MaterialIcon name="upload" class="text-lg" /> Impor Excel</button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} baris berhasil diproses.</p>
                <ul v-if="importResult.info?.length" class="mt-1 list-disc pl-5 text-xs text-neutral-600"><li v-for="(m, i) in importResult.info" :key="i">{{ m }}</li></ul>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} baris gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger"><li v-for="(m, i) in importResult.gagal" :key="i">{{ m }}</li></ul>
                </div>
            </div>
        </div>
        <ImportFileModal :show="showImport" title="Impor Ekstra & BI" import-route="admin.ekstra.import" @close="showImport = false" />
    </AppLayout>
</template>
