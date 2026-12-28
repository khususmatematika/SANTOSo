<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    menunggu: Array,
    riwayat: Array,
    tahunAjaran: Object,
});

const tolak = ref(null);
const alasan = ref('');
const galat = ref('');

function setuju(p) {
    router.patch(route('guru.prestasi.verifikasi', p.id), { keputusan: 'setuju' }, { preserveScroll: true });
}

function bukaTolak(p) {
    tolak.value = p;
    alasan.value = '';
    galat.value = '';
}

function kirimTolak() {
    if (!alasan.value.trim()) {
        galat.value = 'Alasan penolakan wajib diisi.';
        return;
    }
    router.patch(route('guru.prestasi.verifikasi', tolak.value.id), { keputusan: 'tolak', catatan: alasan.value }, {
        preserveScroll: true,
        onSuccess: () => (tolak.value = null),
    });
}

const WARNA = {
    ditolak_wali: 'bg-red-50 text-danger',
    disetujui_wali: 'bg-green-50 text-success',
    menunggu_tatib: 'bg-blue-50 text-blue-700',
    poin_disetujui: 'bg-green-50 text-success',
    poin_ditolak: 'bg-neutral-100 text-neutral-600',
};
</script>

<template>
    <AppLayout title="Verifikasi Prestasi">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Verifikasi Prestasi</h1>
                <p class="mt-1 text-sm text-neutral-500">Prestasi yang diinput siswa kelas perwalian Anda, tahun ajaran {{ tahunAjaran?.nama ?? '-' }}. Periksa piagamnya sebelum menyetujui.</p>
            </div>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-neutral-900">Menunggu verifikasi ({{ menunggu.length }})</h2>
                <div v-if="menunggu.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="task_alt" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Tidak ada prestasi yang menunggu.</p>
                </div>

                <div v-for="p in menunggu" :key="p.id" class="card border-l-4 border-l-amber-400 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ p.siswa_nama }} &middot; NIS {{ p.siswa_nis }}</p>
                            <p class="font-semibold text-neutral-900">{{ p.nama_prestasi }}</p>
                            <p class="text-sm text-neutral-600">{{ p.peringkat }} &middot; {{ p.tingkat_label }} &middot; {{ p.jenis_label }}<template v-if="p.nama_tim"> ({{ p.nama_tim }})</template></p>
                            <p class="text-xs text-neutral-400">{{ p.bidang }} &middot; {{ p.tanggal }}<template v-if="p.penyelenggara"> &middot; {{ p.penyelenggara }}</template></p>
                        </div>
                        <span v-if="p.gunakan_poin" class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">Mengajukan pengurang poin ({{ p.poin_usulan }})</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <a :href="p.piagam_url" target="_blank" rel="noopener" class="btn-secondary inline-flex items-center gap-1.5 text-sm">
                            <MaterialIcon name="visibility" class="text-base" /> Lihat piagam
                        </a>
                        <button class="btn-primary inline-flex items-center gap-1.5 text-sm" @click="setuju(p)">
                            <MaterialIcon name="check" class="text-base" /> Setujui<template v-if="p.gunakan_poin"> &amp; teruskan ke tatib</template>
                        </button>
                        <button class="btn-danger inline-flex items-center gap-1.5 text-sm" @click="bukaTolak(p)">
                            <MaterialIcon name="close" class="text-base" /> Tolak
                        </button>
                    </div>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-neutral-900">Riwayat ({{ riwayat.length }})</h2>
                <div v-for="p in riwayat" :key="p.id" class="card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ p.siswa_nama }}</p>
                            <p class="font-medium text-neutral-900">{{ p.nama_prestasi }}</p>
                            <p class="text-sm text-neutral-600">{{ p.peringkat }} &middot; {{ p.tingkat_label }} &middot; {{ p.jenis_label }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="WARNA[p.status]">{{ p.status_label }}</span>
                    </div>
                    <p v-if="p.catatan_wali" class="mt-2 text-xs text-neutral-500">Catatan Anda: {{ p.catatan_wali }}</p>
                    <p v-if="p.status === 'poin_disetujui'" class="mt-1 text-xs text-success">Tatib menerapkan {{ p.poin_diterapkan }} poin.</p>
                </div>
            </section>
        </div>

        <div v-if="tolak" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="tolak = null">
            <div class="card w-full max-w-md space-y-3 p-5">
                <h3 class="text-lg font-semibold text-neutral-900">Tolak prestasi</h3>
                <p class="text-sm text-neutral-600">{{ tolak.siswa_nama }} - {{ tolak.nama_prestasi }}</p>
                <textarea v-model="alasan" rows="3" class="input-field" placeholder="Alasan penolakan (mis. piagam tidak jelas)"></textarea>
                <p v-if="galat" class="text-xs text-danger">{{ galat }}</p>
                <div class="flex justify-end gap-2">
                    <button class="btn-secondary" @click="tolak = null">Batal</button>
                    <button class="btn-danger" @click="kirimTolak">Tolak</button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
