<script setup>
import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    rpp: Array,
    filters: Object,
    guruOptions: Array,
    mapelOptions: Array,
    tahunAjaranAktif: Object,
});

const f = reactive({ ...props.filters });

let timer = null;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const q = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
        router.get(route('admin.rpp.index'), q, { preserveState: true, preserveScroll: true, replace: true });
    }, 300);
});
</script>

<template>
    <AppLayout title="Rencana Pembelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Rencana Pembelajaran</h1>
                <p class="mt-1 text-sm text-neutral-500">Berkas yang diunggah guru, Tahun Ajaran {{ tahunAjaranAktif?.nama ?? '-' }}.</p>
            </div>

            <div class="card grid grid-cols-1 gap-3 p-4 md:grid-cols-4">
                <div class="relative">
                    <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                    <input v-model="f.cari" type="text" placeholder="Cari judul atau nama berkas" class="input-field pl-10" />
                </div>
                <select v-model="f.guru" class="input-field">
                    <option value="">Semua guru</option>
                    <option v-for="g in guruOptions" :key="g.id" :value="g.id">{{ g.nama }}</option>
                </select>
                <select v-model="f.mapel" class="input-field">
                    <option value="">Semua mapel</option>
                    <option v-for="m in mapelOptions" :key="m.id" :value="m.id">{{ m.nama }}</option>
                </select>
                <select v-model="f.semester" class="input-field">
                    <option value="">Semua semester</option>
                    <option value="ganjil">Ganjil</option>
                    <option value="genap">Genap</option>
                </select>
            </div>

            <div class="card overflow-hidden">
                <ul class="divide-y divide-neutral-100">
                    <li v-for="r in rpp" :key="r.id" class="flex items-start gap-3 p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                            <MaterialIcon name="description" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-neutral-900">{{ r.judul }}</p>
                            <p class="text-xs text-neutral-500">
                                {{ r.guru }} &middot; {{ r.mata_pelajaran }}<template v-if="r.tingkat"> &middot; Kelas {{ r.tingkat }}</template> &middot; Smt {{ r.semester }} &middot; {{ r.diunggah }}
                            </p>
                            <p v-if="r.keterangan" class="mt-1 text-sm text-neutral-600">{{ r.keterangan }}</p>
                        </div>
                        <a :href="r.url" target="_blank" rel="noopener" class="btn-secondary flex shrink-0 items-center gap-1.5 text-sm">
                            <MaterialIcon name="download" class="text-base" />
                            <span class="hidden sm:inline">{{ r.ukuran }}</span>
                            <span class="sm:hidden">Unduh</span>
                        </a>
                    </li>
                    <li v-if="rpp.length === 0" class="p-10 text-center text-sm text-neutral-400">Belum ada Rencana Pembelajaran yang cocok.</li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
