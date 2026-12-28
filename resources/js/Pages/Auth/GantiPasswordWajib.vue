<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import LogoSantoso from '@/Components/Auth/LogoSantoso.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({ nama: String, username: String });

const form = useForm({ password: '', password_confirmation: '' });
const lihat = ref(false);

function simpan() {
    form.post(route('password.wajib.simpan'), { onFinish: () => form.reset('password', 'password_confirmation') });
}

function keluar() {
    router.post(route('logout'));
}
</script>

<template>
    <Head title="Ganti Kata Sandi" />

    <div class="flex min-h-screen items-center justify-center bg-gradient-to-b from-primary-900 to-primary-800 px-4 py-10">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl sm:p-8">
            <div class="flex justify-center"><LogoSantoso class="text-[2.6rem]" /></div>

            <h1 class="mt-5 text-center text-xl font-bold tracking-tight text-neutral-900">Ganti kata sandi Anda</h1>
            <p class="mt-1 text-center text-sm text-neutral-500">{{ nama }} &middot; {{ username }}</p>

            <div class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 px-3 py-2 text-xs text-yellow-900">
                Ini login pertama Anda. Demi keamanan, buat kata sandi baru sebelum memakai SANTOSo. Kata sandi awal dari sekolah tidak boleh dipakai lagi.
            </div>

            <form class="mt-5 space-y-4" @submit.prevent="simpan">
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Kata sandi baru</label>
                    <div class="relative mt-1">
                        <input v-model="form.password" :type="lihat ? 'text' : 'password'" autocomplete="new-password" placeholder="Minimal 8 karakter" required class="input-field pr-11" />
                        <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-600" :aria-label="lihat ? 'Sembunyikan' : 'Tampilkan'" @click="lihat = !lihat">
                            <MaterialIcon :name="lihat ? 'visibility_off' : 'visibility'" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs text-danger">{{ form.errors.password }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Ulangi kata sandi baru</label>
                    <input v-model="form.password_confirmation" :type="lihat ? 'text' : 'password'" autocomplete="new-password" required class="input-field mt-1" />
                </div>

                <ul class="space-y-0.5 text-xs text-neutral-500">
                    <li>&bull; Minimal 8 karakter, lebih panjang lebih aman.</li>
                    <li>&bull; Jangan sama dengan username atau kata sandi awal.</li>
                    <li>&bull; Jangan dibagikan kepada siapa pun.</li>
                </ul>

                <button type="submit" :disabled="form.processing" class="btn-primary flex w-full items-center justify-center gap-2 py-2.5 text-sm">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan kata sandi' }}
                </button>
            </form>

            <button type="button" class="mt-4 block w-full text-center text-xs text-neutral-500 hover:text-neutral-700 hover:underline" @click="keluar">Keluar</button>
        </div>
    </div>
</template>
