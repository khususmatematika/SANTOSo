<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    anak: Array,
    siswa: Object,
    daftar: Array,
    fase: { type: Array, default: () => [] },
});
</script>

<template>
    <AppLayout title="LKPD">
        <div class="mx-auto max-w-4xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.modul-ajar" />

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">LKPD</h1>
                <p class="mt-1 text-sm text-neutral-500">Modul dari para guru untuk jenjang dan fase Anda, siap dibaca atau diunduh &middot; {{ siswa?.nama ?? '-' }}<span v-for="f in fase" :key="f" class="ml-1.5 rounded-full bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-700">{{ f }}</span></p>
            </div>

            <div v-if="!daftar.length" class="card flex flex-col items-center gap-2 p-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="auto_stories" class="text-3xl" /></span>
                <p class="font-semibold text-neutral-800">Belum ada LKPD</p>
                <p class="text-sm text-neutral-500">Modul akan muncul di sini setelah guru mengunggahnya.</p>
            </div>

            <section v-for="g in daftar" :key="g.mapel" class="card overflow-hidden">
                <h2 class="flex items-center gap-2 border-b border-neutral-200 bg-neutral-50/60 px-4 py-3 text-base font-bold text-neutral-900">
                    <MaterialIcon name="menu_book" class="text-primary-700" /> {{ g.mapel }}
                    <span class="text-xs font-normal text-neutral-400">{{ g.modul.length }} modul</span>
                </h2>
                <ul class="divide-y divide-neutral-100">
                    <li v-for="m in g.modul" :key="m.id" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-neutral-900"><span class="text-neutral-400">{{ m.urutan }}.</span> {{ m.materi }}</p>
                            <p class="text-xs text-neutral-500"><span class="mr-1 rounded bg-neutral-100 px-1.5 py-0.5 font-medium capitalize" :class="m.aktif ? 'bg-green-50 text-green-700' : ''">Smt {{ m.semester }}</span>{{ m.guru }} &middot; {{ m.diunggah }}</p>
                            <p v-if="m.catatan" class="mt-1 text-sm text-neutral-600">{{ m.catatan }}</p>
                        </div>
                        <a :href="m.url" target="_blank" rel="noopener" class="btn-secondary inline-flex shrink-0 items-center justify-center gap-1.5 self-start sm:self-center">
                            <MaterialIcon name="download" class="text-lg" /> Unduh <span class="text-xs text-neutral-400">{{ m.ukuran }}</span>
                        </a>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
