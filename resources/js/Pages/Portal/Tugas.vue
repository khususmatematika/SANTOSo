<script setup>
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    anak: Array,
    siswa: Object,
    tugas: Array,
});

const perTanggal = computed(() => {
    const peta = new Map();
    props.tugas.forEach((t) => {
        if (!peta.has(t.tanggal)) peta.set(t.tanggal, { tanggal: t.tanggal, label: t.label_tanggal, penanda: t.penanda, items: [] });
        peta.get(t.tanggal).items.push(t);
    });
    return [...peta.values()];
});

const PENANDA = {
    hari_ini: ['Hari ini', 'bg-red-50 text-danger'],
    mendatang: ['Akan datang', 'bg-blue-50 text-blue-700'],
    lalu: ['Sebelumnya', 'bg-neutral-100 text-neutral-500'],
};
</script>

<template>
    <AppLayout title="Tugas">
        <div class="mx-auto max-w-4xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.tugas" />

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Tugas dari Guru</h1>
                <p class="mt-1 text-sm text-neutral-500">Tugas pengganti saat guru berhalangan hadir &middot; {{ siswa?.nama ?? '-' }}</p>
            </div>

            <div v-if="!tugas.length" class="card flex flex-col items-center gap-2 p-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-green-50 text-success"><MaterialIcon name="task_alt" class="text-3xl" /></span>
                <p class="font-semibold text-neutral-800">Tidak ada tugas</p>
                <p class="text-sm text-neutral-400">Tugas akan muncul di sini ketika guru berhalangan hadir.</p>
            </div>

            <section v-for="g in perTanggal" :key="g.tanggal" class="space-y-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-neutral-600">{{ g.label }}</h2>
                    <span class="badge" :class="PENANDA[g.penanda][1]">{{ PENANDA[g.penanda][0] }}</span>
                </div>

                <article v-for="t in g.items" :key="t.id" class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b border-neutral-100 bg-neutral-50 px-4 py-2.5 text-xs text-neutral-500">
                        <span class="font-semibold text-primary-900">{{ t.mata_pelajaran }} &middot; {{ t.kelas }}</span>
                        <span>{{ t.jam }} &middot; {{ t.guru }}</span>
                    </div>
                    <div class="space-y-3 p-4">
                        <h3 class="text-lg font-bold leading-snug text-neutral-900">{{ t.judul }}</h3>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-neutral-700">{{ t.instruksi }}</p>
                        <div v-if="t.tautan || t.lampiran_url" class="flex flex-wrap gap-2">
                            <a v-if="t.lampiran_url" :href="t.lampiran_url" target="_blank" class="btn-action"><MaterialIcon name="attach_file" class="text-base" /> {{ t.lampiran_nama }}</a>
                            <a v-if="t.tautan" :href="t.tautan" target="_blank" rel="noopener" class="btn-action"><MaterialIcon name="link" class="text-base" /> Buka tautan</a>
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
