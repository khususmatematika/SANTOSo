<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({ tamu: Array });

const catatan = reactive({});
function jawab(t, keputusan) {
    router.patch(route('tamu-saya.tanggapi', t.id), { keputusan, catatan: catatan[t.id] || null }, { preserveScroll: true });
}
const BADGE = { menunggu: 'bg-amber-100 text-amber-800', ditemui: 'bg-green-100 text-green-800', ditolak: 'bg-red-100 text-red-800' };
</script>

<template>
    <AppLayout title="Tamu Saya">
        <div class="mx-auto max-w-3xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Tamu Saya</h1>
                <p class="mt-1 text-sm text-neutral-500">Tamu yang dicatat piket KBM dan ingin bertemu Anda. Pilih Temui atau Tolak; piket KBM akan diberi tahu.</p>
            </div>

            <div v-if="!tamu.length" class="card flex flex-col items-center gap-2 p-10 text-center">
                <MaterialIcon name="badge" class="text-3xl text-neutral-300" />
                <p class="text-sm text-neutral-400">Belum ada tamu.</p>
            </div>

            <div v-for="t in tamu" :key="t.id" class="card space-y-3 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-neutral-900">{{ t.nama }} <span class="text-xs font-normal text-neutral-500">{{ t.instansi }} - {{ t.jumlah }} orang</span></p>
                        <p class="text-xs text-neutral-500">{{ t.tanggal }} datang {{ t.datang }}<span v-if="t.no_hp && t.no_hp !== '-'"> - HP {{ t.no_hp }}</span></p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="BADGE[t.status_temu]">{{ t.status_temu_label }}</span>
                </div>
                <p class="rounded-lg bg-neutral-50 p-3 text-sm text-neutral-700">{{ t.keperluan }}</p>
                <template v-if="t.status_temu === 'menunggu'">
                    <input v-model="catatan[t.id]" type="text" maxlength="250" placeholder="Pesan untuk piket (opsional, mis. mohon tunggu 10 menit)" class="input-field w-full text-sm" />
                    <div class="flex gap-2">
                        <button type="button" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white" @click="jawab(t, 'temui')">Temui</button>
                        <button type="button" class="rounded-lg bg-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700" @click="jawab(t, 'tolak')">Tolak</button>
                    </div>
                </template>
                <p v-else class="text-xs text-neutral-500">Dijawab {{ t.dijawab ?? '-' }}<span v-if="t.catatan_tanggapan"> - {{ t.catatan_tanggapan }}</span></p>
            </div>
        </div>
    </AppLayout>
</template>
