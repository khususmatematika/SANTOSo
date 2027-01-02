<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import ImportNisModal from '@/Components/Shared/ImportNisModal.vue';

const props = defineProps({ kegiatan: Object, siswa: Array });

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);
const showNis = ref(false);
const cari = ref('');
const hasil = ref([]);
let timer = null;

function onCari() {
    clearTimeout(timer);
    if (cari.value.trim().length < 2) return (hasil.value = []);
    timer = setTimeout(async () => {
        try {
            hasil.value = (await window.axios.get(route('ekstra.cari-siswa', props.kegiatan.id), { params: { q: cari.value.trim() } })).data;
        } catch (e) {
            hasil.value = [];
        }
    }, 250);
}
function tambah(s) {
    router.post(route('ekstra.anggota.tambah', props.kegiatan.id), { siswa_id: s.id }, { preserveScroll: true, onSuccess: () => { cari.value = ''; hasil.value = []; } });
}
function keluarkan(s) {
    if (confirm(`Keluarkan ${s.nama} dari kegiatan ini?`)) router.delete(route('ekstra.anggota.hapus', [props.kegiatan.id, s.siswa_id]), { preserveScroll: true });
}
</script>

<template>
    <AppLayout :title="'Anggota ' + kegiatan.nama">
        <div class="space-y-4 p-4 md:p-6">
            <div>
                <Link :href="route('ekstra.kelola')" class="inline-flex items-center gap-1 text-sm text-primary-700"><MaterialIcon name="arrow_back" class="text-base" /> Kembali</Link>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-neutral-900">Anggota {{ kegiatan.nama }}</h1>
                <p class="mt-1 text-sm text-neutral-500">{{ kegiatan.jenis_label }} - Pembina: {{ kegiatan.pembina.length ? kegiatan.pembina.join(', ') : '-' }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-neutral-500">{{ siswa.length }} anggota.</p>
                <button type="button" class="btn-primary inline-flex items-center gap-1.5" @click="showNis = true"><MaterialIcon name="person_add" class="text-lg" /> Tambah Anggota (tempel NIS)</button>
            </div>
            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} anggota ditambahkan.</p>
                <ul v-if="importResult.info?.length" class="mt-1 list-disc pl-5 text-xs text-neutral-600"><li v-for="(m, i) in importResult.info" :key="i">{{ m }}</li></ul>
                <ul v-if="importResult.gagal?.length" class="mt-1 list-disc pl-5 text-xs text-danger"><li v-for="(m, i) in importResult.gagal" :key="i">{{ m }}</li></ul>
            </div>
            <div class="card relative p-3">
                <MaterialIcon name="search" class="pointer-events-none absolute left-6 top-1/2 -translate-y-1/2 text-neutral-400" />
                <input v-model="cari" type="text" class="input-field w-full pl-10" placeholder="Cari siswa (nama atau NIS) untuk ditambahkan" @input="onCari" />
                <div v-if="hasil.length" class="absolute left-3 right-3 z-20 mt-1 max-h-64 overflow-y-auto rounded-xl border border-neutral-200 bg-white shadow-card-hover">
                    <button v-for="s in hasil" :key="s.id" type="button" class="flex w-full items-center justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-neutral-50" @click="tambah(s)">
                        <span class="font-medium">{{ s.nama }}</span><span class="shrink-0 text-xs text-neutral-400">{{ s.nis }} - {{ s.kelas }}</span>
                    </button>
                </div>
            </div>
            <div v-for="s in siswa" :key="s.siswa_id" class="card flex items-center justify-between gap-2 p-3 text-sm">
                <span>{{ s.nama }} <span class="text-xs text-neutral-500">{{ s.nis }} - {{ s.kelas }}</span></span>
                <button class="text-xs text-danger" @click="keluarkan(s)">Keluarkan</button>
            </div>
            <p v-if="!siswa.length" class="text-sm text-neutral-400">Belum ada anggota.</p>
        </div>
        <ImportNisModal :show="showNis" title="Tambah Anggota Kegiatan" import-route="ekstra.anggota.import" :import-route-params="kegiatan.id" @close="showNis = false" />
    </AppLayout>
</template>
