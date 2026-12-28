<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    pengaturan: Object,
});

const form = useForm({
    template_desain: props.pengaturan.template_desain ?? 'default',
    nama_penandatangan: props.pengaturan.nama_penandatangan ?? '',
    jabatan_penandatangan: props.pengaturan.jabatan_penandatangan ?? '',
    nip_kepala_sekolah: props.pengaturan.nip_kepala_sekolah ?? '',
    kota_penerbitan: props.pengaturan.kota_penerbitan ?? '',
    tanggal_rapor: props.pengaturan.tanggal_rapor ?? '',
});

function submit() {
    form.post(route('admin.pengaturan-cetak.update'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout title="Pengaturan Cetak">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Pengaturan Cetak</h1>
                    <p class="mt-1 text-sm text-neutral-500">Atur tanda tangan, tanggal, dan template untuk leger dan rapor.</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button @click="submit" :disabled="form.processing" class="btn-primary">
                        <MaterialIcon name="save" class="text-lg" />
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="space-y-6">
                    <div class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="newspaper" /></span>
                            <h2 class="text-base font-semibold text-neutral-900">Kop Surat dan Logo</h2>
                        </div>
                        <p class="mt-3 text-sm text-neutral-600">Logo, nama sekolah, alamat, dan kontak kini diatur di menu Kop Surat dan dipakai di semua cetakan.</p>
                        <Link :href="route('admin.kop-surat.edit')" class="btn-secondary mt-4 inline-flex items-center gap-2">
                            <MaterialIcon name="edit" class="text-lg" /> Buka Kop Surat
                        </Link>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="palette" /></span>
                            <h2 class="text-base font-semibold text-neutral-900">Template Desain</h2>
                        </div>
                        <select v-model="form.template_desain" class="input-field mt-4">
                            <option value="default">Default</option>
                            <option value="elegan">Elegan</option>
                        </select>
                    </div>

                    <div class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="draw" /></span>
                            <h2 class="text-base font-semibold text-neutral-900">Tanda Tangan Kepala Sekolah</h2>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-neutral-700">Nama</label>
                                <input v-model="form.nama_penandatangan" type="text" class="input-field mt-1" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-neutral-700">Jabatan</label>
                                <input v-model="form.jabatan_penandatangan" type="text" placeholder="Kepala Sekolah" class="input-field mt-1" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-neutral-700">NIP</label>
                                <input v-model="form.nip_kepala_sekolah" type="text" class="input-field mt-1" />
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-neutral-400">
                            NIP Wali Kelas diambil otomatis dari Data Pengguna, tidak perlu diisi di sini.
                        </p>
                    </div>

                    <div class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-700"><MaterialIcon name="event" /></span>
                            <h2 class="text-base font-semibold text-neutral-900">Tanggal Rapor</h2>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-neutral-700">Kota Penerbitan</label>
                                <input v-model="form.kota_penerbitan" type="text" placeholder="Turen" class="input-field mt-1" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-neutral-700">Tanggal</label>
                                <input v-model="form.tanggal_rapor" type="date" class="input-field mt-1" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button @click="submit" :disabled="form.processing" class="btn-primary">
                    <MaterialIcon name="save" class="text-lg" />
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
