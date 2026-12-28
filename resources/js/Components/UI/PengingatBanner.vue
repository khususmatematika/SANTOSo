<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const page = usePage();
const daftar = computed(() => page.props.pengingat ?? []);

function tandaiDibaca() {
    router.post(route('guru.pengingat.baca'), {}, { preserveScroll: true });
}
</script>

<template>
    <div v-if="daftar.length" class="px-4 pt-4 md:px-6">
        <div class="flex gap-3 rounded-xl border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900 shadow-sm">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-yellow-100 text-warning">
                <MaterialIcon name="notifications_active" filled />
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Pengingat dari Piket KBM</p>
                <ul class="mt-1 space-y-1">
                    <li v-for="p in daftar" :key="p.id">
                        {{ p.pesan }} <span class="text-xs text-yellow-700">({{ p.waktu }})</span>
                    </li>
                </ul>
                <div class="mt-3 flex flex-wrap items-center gap-4">
                    <Link :href="route('guru.jurnal.index')" class="inline-flex items-center gap-1 font-semibold text-primary-700 hover:underline">
                        <MaterialIcon name="edit_note" class="text-lg" />
                        Isi jurnal sekarang
                    </Link>
                    <button type="button" class="text-yellow-800 hover:underline" @click="tandaiDibaca">Tandai sudah dibaca</button>
                </div>
            </div>
        </div>
    </div>
</template>
