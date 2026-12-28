<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    siswa: Object,
    wajibGantiPassword: Boolean,
});

const agamaList = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

const form = useForm({
    password: '',
    password_confirmation: '',
    no_whatsapp: props.siswa?.no_whatsapp ?? '',
    jenis_kelamin: props.siswa?.jenis_kelamin ?? '',
    agama: props.siswa?.agama ?? '',
    konfirmasi: false,
});

function simpan() {
    form.post(route('portal.lengkapi-data.simpan'));
}
</script>

<template>
    <AppLayout title="Lengkapi Data">
        <div class="mx-auto max-w-xl p-4 md:p-6">
            <div class="card p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-900">
                        <MaterialIcon name="person" />
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-neutral-900">Selamat datang, lengkapi data Anda</h1>
                        <p class="text-sm text-neutral-500">{{ siswa.nama }} &middot; NIS {{ siswa.nis }}</p>
                    </div>
                </div>

                <p class="mt-4 text-sm text-neutral-600">
                    Ini login pertama Anda. Selesaikan 3 langkah berikut satu kali saja sebelum memakai aplikasi.
                </p>

                <form class="mt-5 space-y-6" @submit.prevent="simpan">
                    <section class="space-y-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-900 text-xs text-white">1</span>
                            Ganti password
                        </h2>
                        <p v-if="!wajibGantiPassword" class="text-xs text-neutral-500">Password sudah pernah diganti. Kosongkan jika tidak ingin mengubah.</p>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Password baru</label>
                            <input v-model="form.password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" class="input-field mt-1" />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-danger">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Ulangi password baru</label>
                            <input v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input-field mt-1" />
                        </div>
                    </section>

                    <section class="space-y-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-900 text-xs text-white">2</span>
                            Data diri
                        </h2>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Nomor WhatsApp aktif</label>
                            <input v-model="form.no_whatsapp" type="tel" inputmode="numeric" placeholder="081234567890" class="input-field mt-1" />
                            <p v-if="form.errors.no_whatsapp" class="mt-1 text-xs text-danger">{{ form.errors.no_whatsapp }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-neutral-700">Jenis kelamin</label>
                            <div class="mt-1 grid grid-cols-2 gap-3">
                                <label
                                    v-for="o in [{ v: 'L', t: 'Laki-laki' }, { v: 'P', t: 'Perempuan' }]"
                                    :key="o.v"
                                    class="flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2.5 text-sm font-medium transition"
                                    :class="form.jenis_kelamin === o.v ? 'border-primary-900 bg-primary-50 text-primary-900' : 'border-neutral-300 text-neutral-700 hover:bg-neutral-50'"
                                >
                                    <input v-model="form.jenis_kelamin" type="radio" :value="o.v" class="sr-only" />
                                    {{ o.t }}
                                </label>
                            </div>
                            <p v-if="form.errors.jenis_kelamin" class="mt-1 text-xs text-danger">{{ form.errors.jenis_kelamin }}</p>
                        </div>
                    </section>

                    <section class="space-y-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-900 text-xs text-white">3</span>
                            Konfirmasi agama
                        </h2>
                        <div>
                            <select v-model="form.agama" class="input-field">
                                <option value="" disabled>Pilih agama</option>
                                <option v-for="a in agamaList" :key="a" :value="a">{{ a }}</option>
                                <option v-if="form.agama && !agamaList.includes(form.agama)" :value="form.agama">{{ form.agama }}</option>
                            </select>
                            <p class="mt-1 text-xs text-neutral-500">Terisi dari data sekolah. Ubah jika tidak sesuai.</p>
                            <p v-if="form.errors.agama" class="mt-1 text-xs text-danger">{{ form.errors.agama }}</p>
                        </div>
                        <label class="flex items-start gap-2 text-sm text-neutral-700">
                            <input v-model="form.konfirmasi" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-neutral-300" />
                            <span>Saya menyatakan data di atas sudah benar.</span>
                        </label>
                        <p v-if="form.errors.konfirmasi" class="text-xs text-danger">{{ form.errors.konfirmasi }}</p>
                    </section>

                    <button type="submit" :disabled="form.processing" class="btn-primary flex w-full items-center justify-center gap-2">
                        <MaterialIcon name="check" class="text-lg" />
                        Simpan dan lanjutkan
                    </button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
