<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AnakSwitcher from '@/Components/Portal/AnakSwitcher.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    anak: Array,
    siswa: Object,
    bolehInput: Boolean,
    prestasi: Array,
    matriksPoin: Object,
    opsi: Object,
    tahunAjaran: Object,
});

const form = useForm({
    nama_prestasi: '',
    bidang: 'akademik',
    tingkat: 'sekolah',
    jenis: 'perorangan',
    nama_tim: '',
    peringkat: '',
    penyelenggara: '',
    tanggal: '',
    gunakan_poin: false,
    piagam: null,
});

const berkas = ref(null);
const poinUsulan = computed(() => props.matriksPoin?.[form.tingkat]?.[form.jenis] ?? 0);
const hariIni = new Date().toISOString().slice(0, 10);

function pilih(e) {
    form.piagam = e.target.files[0] ?? null;
}

function kirim() {
    form.post(route('portal.prestasi.simpan'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            if (berkas.value) berkas.value.value = '';
        },
    });
}

function hapus(p) {
    if (!confirm(`Hapus prestasi "${p.nama_prestasi}"?`)) return;
    router.delete(route('portal.prestasi.hapus', p.id), { preserveScroll: true });
}

const WARNA = {
    menunggu_wali: 'bg-amber-50 text-amber-700',
    ditolak_wali: 'bg-red-50 text-danger',
    disetujui_wali: 'bg-green-50 text-success',
    menunggu_tatib: 'bg-blue-50 text-blue-700',
    poin_disetujui: 'bg-green-50 text-success',
    poin_ditolak: 'bg-neutral-100 text-neutral-600',
};
</script>

<template>
    <AppLayout title="Prestasi">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <AnakSwitcher :anak="anak" :siswa-id="siswa?.id ?? null" route-name="portal.prestasi" />

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Prestasi</h1>
                <p class="mt-1 text-sm text-neutral-500">{{ siswa?.nama ?? '-' }} &middot; Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}</p>
            </div>

            <form v-if="bolehInput" class="card space-y-4 p-5" @submit.prevent="kirim">
                <h2 class="flex items-center gap-2 text-base font-semibold text-neutral-900">
                    <MaterialIcon name="emoji_events" class="text-primary-700" /> Tambah Prestasi
                </h2>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Nama prestasi / lomba</label>
                        <input v-model="form.nama_prestasi" type="text" class="input-field mt-1" placeholder="Mis. Olimpiade Sains Nasional Matematika" />
                        <p v-if="form.errors.nama_prestasi" class="mt-1 text-xs text-danger">{{ form.errors.nama_prestasi }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Bidang</label>
                        <select v-model="form.bidang" class="input-field mt-1">
                            <option v-for="(t, k) in opsi.bidang" :key="k" :value="k">{{ t }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Tingkat</label>
                        <select v-model="form.tingkat" class="input-field mt-1">
                            <option v-for="(t, k) in opsi.tingkat" :key="k" :value="k">{{ t }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Jenis</label>
                        <div class="mt-1 grid grid-cols-2 gap-3">
                            <label
                                v-for="(t, k) in opsi.jenis"
                                :key="k"
                                class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                :class="form.jenis === k ? 'border-primary-900 bg-primary-50 text-primary-900' : 'border-neutral-300 text-neutral-700 hover:bg-neutral-50'"
                            >
                                <input v-model="form.jenis" type="radio" :value="k" class="sr-only" />
                                {{ t }}
                            </label>
                        </div>
                    </div>
                    <div v-if="form.jenis === 'beregu'">
                        <label class="block text-sm font-medium text-neutral-700">Nama tim</label>
                        <input v-model="form.nama_tim" type="text" class="input-field mt-1" />
                        <p v-if="form.errors.nama_tim" class="mt-1 text-xs text-danger">{{ form.errors.nama_tim }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Peringkat / hasil</label>
                        <input v-model="form.peringkat" type="text" class="input-field mt-1" placeholder="Mis. Juara 1, Harapan 2, Medali Perak" />
                        <p v-if="form.errors.peringkat" class="mt-1 text-xs text-danger">{{ form.errors.peringkat }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Tanggal</label>
                        <input v-model="form.tanggal" type="date" :max="hariIni" class="input-field mt-1" />
                        <p v-if="form.errors.tanggal" class="mt-1 text-xs text-danger">{{ form.errors.tanggal }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Penyelenggara (opsional)</label>
                        <input v-model="form.penyelenggara" type="text" class="input-field mt-1" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-neutral-700">Piagam / sertifikat (JPG, PNG, atau PDF, maks. 5 MB)</label>
                        <input ref="berkas" type="file" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 w-full text-sm text-neutral-600" @change="pilih" />
                        <p v-if="form.errors.piagam" class="mt-1 text-xs text-danger">{{ form.errors.piagam }}</p>
                    </div>
                </div>

                <label class="flex items-start gap-3 rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-sm text-neutral-700">
                    <input v-model="form.gunakan_poin" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-neutral-300" />
                    <span>
                        <span class="font-medium">Gunakan untuk mengurangi poin pelanggaran</span><br />
                        <span class="text-xs text-neutral-500">Usulan poin untuk prestasi {{ opsi.tingkat[form.tingkat] }} ({{ opsi.jenis[form.jenis] }}): <strong>{{ poinUsulan }} poin</strong>. Keputusan akhir ada di tatib setelah diverifikasi wali kelas.</span>
                    </span>
                </label>

                <button type="submit" :disabled="form.processing" class="btn-primary flex items-center gap-2">
                    <MaterialIcon name="send" class="text-lg" /> {{ form.processing ? 'Mengirim...' : 'Kirim untuk diverifikasi' }}
                </button>
            </form>

            <section class="space-y-3">
                <h2 class="text-base font-semibold text-neutral-900">Riwayat prestasi ({{ prestasi.length }})</h2>

                <div v-if="prestasi.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="emoji_events" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Belum ada prestasi.</p>
                </div>

                <div v-for="p in prestasi" :key="p.id" class="card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-neutral-900">{{ p.nama_prestasi }}</p>
                            <p class="text-sm text-neutral-600">{{ p.peringkat }} &middot; {{ p.tingkat_label }} &middot; {{ p.jenis_label }}<template v-if="p.nama_tim"> ({{ p.nama_tim }})</template></p>
                            <p class="text-xs text-neutral-400">{{ p.bidang }} &middot; {{ p.tanggal }}<template v-if="p.penyelenggara"> &middot; {{ p.penyelenggara }}</template></p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="WARNA[p.status]">{{ p.status_label }}</span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <a :href="p.piagam_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-primary-700 hover:underline">
                            <MaterialIcon name="attach_file" class="text-base" /> {{ p.piagam_nama }}
                        </a>
                        <span v-if="p.gunakan_poin" class="text-xs text-neutral-500">
                            Poin: <template v-if="p.status === 'poin_disetujui'"><strong class="text-success">-{{ p.poin_diterapkan }} dari pelanggaran</strong></template><template v-else>usulan {{ p.poin_usulan }}</template>
                        </span>
                        <button v-if="bolehInput && ['menunggu_wali', 'ditolak_wali'].includes(p.status)" type="button" class="ml-auto text-xs text-danger hover:underline" @click="hapus(p)">Hapus</button>
                    </div>

                    <p v-if="p.catatan_wali" class="mt-2 rounded-lg bg-neutral-50 px-3 py-2 text-xs text-neutral-600">Catatan wali kelas: {{ p.catatan_wali }}</p>
                    <p v-if="p.catatan_tatib" class="mt-2 rounded-lg bg-neutral-50 px-3 py-2 text-xs text-neutral-600">Catatan tatib: {{ p.catatan_tatib }}</p>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
