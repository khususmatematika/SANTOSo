<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({ kop: Object });

const JUDUL = [
    'Baris 1 (mis. Pemerintah Provinsi)',
    'Baris 2 (mis. Nama Dinas)',
    'Baris 3 (Nama Sekolah)',
    'Baris 4 (Alamat)',
    'Baris 5 (Laman & Pos-el)',
];
const KUNCI = ['baris_pemerintah', 'baris_dinas', 'nama_sekolah', 'alamat_sekolah', 'kontak_sekolah'];

const form = useForm({
    baris_pemerintah: props.kop.baris_pemerintah ?? '',
    baris_dinas: props.kop.baris_dinas ?? '',
    nama_sekolah: props.kop.nama_sekolah ?? '',
    alamat_sekolah: props.kop.alamat_sekolah ?? '',
    kontak_sekolah: props.kop.kontak_sekolah ?? '',
    gaya: props.kop.gaya.map((g) => ({ ukuran: g.ukuran, tebal: !!g.tebal })),
    kop_tinggi_logo: props.kop.kop_tinggi_logo ?? 62,
    nama_penandatangan: props.kop.nama_penandatangan ?? '',
    nip_kepala_sekolah: props.kop.nip_kepala_sekolah ?? '',
    logo: null,
    hapus_logo: false,
});

const pratinjauLogo = ref(null);

const logoSrc = computed(() => {
    if (form.hapus_logo) return null;
    return pratinjauLogo.value ?? (props.kop.logo_kop_path ? `${route('admin.kop-surat.logo')}?v=${encodeURIComponent(props.kop.logo_kop_path)}` : null);
});

const barisPratinjau = computed(() =>
    KUNCI.map((k, i) => ({ teks: k === 'nama_sekolah' ? form[k] || 'NAMA SEKOLAH' : form[k], gaya: form.gaya[i] })).filter((b) => b.teks),
);

function pilihLogo(e) {
    const f = e.target.files[0] ?? null;
    form.logo = f;
    form.hapus_logo = false;
    pratinjauLogo.value = f ? URL.createObjectURL(f) : null;
}

function hapusLogo() {
    form.logo = null;
    pratinjauLogo.value = null;
    form.hapus_logo = true;
}

function simpan() {
    form.post(route('admin.kop-surat.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.logo = null;
            pratinjauLogo.value = null;
        },
    });
}
</script>

<template>
    <AppLayout title="Kop Surat">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Kop Surat</h1>
                <p class="mt-1 text-sm text-neutral-500">Kop ini dipakai di semua cetakan: leger, rapor, dan jurnal mengajar.</p>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
                <form class="card space-y-4 p-5 xl:col-span-6" @submit.prevent="simpan">
                    <div class="flex items-center gap-4">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-50">
                            <img v-if="logoSrc" :src="logoSrc" class="max-h-14 max-w-14 object-contain" />
                            <MaterialIcon v-else name="image" class="text-2xl text-neutral-300" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm text-neutral-700">Logo Sekolah</p>
                            <input type="file" accept="image/*" class="mt-1 w-full text-sm text-neutral-600" @change="pilihLogo" />
                            <button v-if="logoSrc" type="button" class="mt-1 text-xs text-danger hover:underline" @click="hapusLogo">Hapus logo</button>
                            <p v-if="form.errors.logo" class="text-xs text-danger">{{ form.errors.logo }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-neutral-600">Tinggi logo pada cetakan: {{ form.kop_tinggi_logo }} px</label>
                        <input v-model.number="form.kop_tinggi_logo" type="range" min="30" max="120" class="w-full" />
                    </div>

                    <div v-for="(judul, i) in JUDUL" :key="i" class="rounded-lg border border-neutral-200 p-4">
                        <p class="text-xs font-bold text-neutral-800">{{ judul }}</p>
                        <div class="mt-2 flex items-end gap-3">
                            <input v-model="form[KUNCI[i]]" type="text" class="input-field min-w-0 flex-1" />
                            <div class="w-20 shrink-0">
                                <label class="block text-[11px] text-neutral-500">Ukuran (pt)</label>
                                <input v-model.number="form.gaya[i].ukuran" type="number" min="6" max="40" class="input-field" />
                            </div>
                            <label class="flex shrink-0 items-center gap-1.5 pb-2 text-sm text-neutral-700">
                                <input v-model="form.gaya[i].tebal" type="checkbox" class="h-4 w-4 rounded border-neutral-300" />
                                Tebal (Bold)
                            </label>
                        </div>
                        <p v-if="form.errors[KUNCI[i]]" class="mt-1 text-xs text-danger">{{ form.errors[KUNCI[i]] }}</p>
                    </div>

                    <hr class="border-neutral-200" />

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nama Kepala Sekolah</label>
                        <input v-model="form.nama_penandatangan" type="text" class="input-field mt-1" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">NIP Kepala Sekolah</label>
                        <input v-model="form.nip_kepala_sekolah" type="text" class="input-field mt-1" />
                    </div>

                    <button type="submit" :disabled="form.processing" class="btn-primary flex items-center gap-2">
                        <MaterialIcon name="save" class="text-lg" /> Simpan Konfigurasi
                    </button>
                </form>

                <div class="xl:col-span-6">
                    <div class="card p-5">
                        <h2 class="mb-3 flex items-center gap-2 text-base font-semibold text-neutral-900">
                            <MaterialIcon name="visibility" class="text-primary-700" /> Pratinjau
                        </h2>
                        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white p-6 shadow-inner">
                            <div class="mx-auto flex min-w-[480px] max-w-[640px] items-center border-b-[3px] border-double border-neutral-900 pb-2">
                                <div class="flex w-20 shrink-0 items-center justify-start">
                                    <img v-if="logoSrc" :src="logoSrc" :style="{ height: form.kop_tinggi_logo + 'px' }" />
                                </div>
                                <div class="flex-1 text-center text-neutral-900" :class="logoSrc ? 'pr-20' : ''">
                                    <p
                                        v-for="(b, i) in barisPratinjau"
                                        :key="i"
                                        class="leading-tight"
                                        :style="{ fontSize: b.gaya.ukuran + 'px', fontWeight: b.gaya.tebal ? 700 : 400 }"
                                    >{{ b.teks }}</p>
                                </div>
                            </div>
                            <p class="mt-4 text-center text-sm font-bold underline">JUDUL DOKUMEN</p>
                            <div class="mt-3 space-y-2">
                                <div class="h-2 rounded bg-neutral-100"></div>
                                <div class="h-2 w-5/6 rounded bg-neutral-100"></div>
                                <div class="h-2 w-2/3 rounded bg-neutral-100"></div>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-neutral-400">Pratinjau mendekati hasil cetak PDF (A4).</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
