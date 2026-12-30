<script setup>
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    permintaan: { type: Array, default: () => [] },
    status: String,
    jumlahMenunggu: Number,
});

const TAB = [
    ['menunggu', 'Menunggu'],
    ['disetujui', 'Disetujui'],
    ['ditolak', 'Ditolak'],
    ['semua', 'Semua'],
];

const STATUS = {
    menunggu: ['Menunggu', 'bg-amber-100 text-amber-700'],
    disetujui: ['Disetujui', 'bg-green-100 text-green-700'],
    ditolak: ['Ditolak', 'bg-red-100 text-red-700'],
    dibatalkan: ['Dibatalkan', 'bg-neutral-100 text-neutral-500'],
};

const galat = () => usePage().props.errors?.perubahan;
const tolak = ref(null);
const form = useForm({ catatan_admin: '' });

function pilih(t) {
    router.get(route('admin.perubahan-jadwal.index'), { status: t }, { preserveState: true, replace: true });
}

function setujui(p) {
    if (confirm(`Setujui perubahan jadwal ${p.guru} (${p.mata_pelajaran} ${p.kelas})? Jadwal akan langsung diubah.`)) {
        useForm({ catatan_admin: '' }).post(route('admin.perubahan-jadwal.setujui', p.id), { preserveScroll: true });
    }
}

function bukaTolak(p) {
    tolak.value = p;
    form.reset();
    form.clearErrors();
}

function kirimTolak() {
    form.post(route('admin.perubahan-jadwal.tolak', tolak.value.id), { preserveScroll: true, onSuccess: () => (tolak.value = null) });
}
</script>

<template>
    <AppLayout title="Perubahan Jadwal">
        <div class="space-y-5 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Pengajuan Perubahan Jadwal</h1>
                <p class="mt-1 text-base text-neutral-500">Guru mengajukan perubahan jadwal mengajar. Jadwal baru berubah hanya setelah Anda menyetujuinya.</p>
            </div>

            <p v-if="galat()" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ galat() }}</p>

            <div class="flex gap-2 overflow-x-auto pb-1">
                <button
                    v-for="t in TAB"
                    :key="t[0]"
                    type="button"
                    class="shrink-0 rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors"
                    :class="status === t[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-primary-50'"
                    @click="pilih(t[0])"
                >{{ t[1] }}<span v-if="t[0] === 'menunggu' && jumlahMenunggu" class="ml-1.5 rounded-full bg-red-500 px-1.5 text-xs text-white">{{ jumlahMenunggu }}</span></button>
            </div>

            <p v-if="!permintaan.length" class="card py-10 text-center text-sm text-neutral-500">Tidak ada pengajuan.</p>

            <div class="space-y-3">
                <article v-for="p in permintaan" :key="p.id" class="card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-neutral-900">{{ p.guru }}</p>
                            <p class="text-sm text-neutral-500">{{ p.mata_pelajaran }} &middot; {{ p.kelas }} &middot; diajukan {{ p.diajukan }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="STATUS[p.status][1]">{{ STATUS[p.status][0] }}</span>
                    </div>

                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        <div class="rounded-xl bg-neutral-50 p-3">
                            <p class="text-xs font-semibold uppercase text-neutral-400">Jadwal sekarang</p>
                            <p class="text-sm font-semibold text-neutral-800">{{ p.lama }}</p>
                        </div>
                        <div class="rounded-xl bg-primary-50 p-3">
                            <p class="text-xs font-semibold uppercase text-primary-700">Jadwal diusulkan</p>
                            <p class="text-sm font-semibold text-primary-900">{{ p.baru }}</p>
                        </div>
                    </div>

                    <p class="mt-3 text-sm text-neutral-700"><b>Alasan:</b> {{ p.alasan }}</p>
                    <p v-if="p.catatan_admin" class="text-sm text-neutral-600"><b>Catatan admin:</b> {{ p.catatan_admin }}</p>
                    <p v-if="p.diproses" class="text-xs text-neutral-400">Diproses {{ p.diproses }}<span v-if="p.pemroses"> oleh {{ p.pemroses }}</span></p>

                    <div v-if="p.status === 'menunggu'" class="mt-3 flex flex-wrap justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="bukaTolak(p)"><MaterialIcon name="close" class="text-base" /> Tolak</button>
                        <button type="button" class="btn-primary" @click="setujui(p)"><MaterialIcon name="check" class="text-base" /> Setujui</button>
                    </div>
                </article>
            </div>
        </div>

        <div v-if="tolak" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @click.self="tolak = null">
            <form class="w-full rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-md sm:rounded-2xl" @submit.prevent="kirimTolak">
                <h3 class="text-lg font-bold text-neutral-900">Tolak pengajuan</h3>
                <p class="text-sm text-neutral-500">{{ tolak.guru }} &middot; {{ tolak.mata_pelajaran }} {{ tolak.kelas }}</p>
                <label class="mt-4 block text-sm font-semibold text-neutral-700">Alasan penolakan
                    <textarea v-model="form.catatan_admin" rows="3" maxlength="500" class="input-field mt-1 w-full"></textarea>
                    <span v-if="form.errors.catatan_admin" class="text-xs text-red-600">{{ form.errors.catatan_admin }}</span>
                </label>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="tolak = null">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Tolak</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
