<script setup>
import { useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});

const user = usePage().props.auth.user;

const form = useForm({
    nama: user.nama,
    email: user.email,
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-base font-semibold text-neutral-900">Informasi Profil</h2>
            <p class="mt-1 text-sm text-neutral-500">Perbarui nama dan alamat email akun Anda.</p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-neutral-700">Nama</label>
                <input v-model="form.nama" type="text" required autofocus autocomplete="name" class="input-field mt-1" />
                <p v-if="form.errors.nama" class="mt-1 text-xs text-red-600">{{ form.errors.nama }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700">Email</label>
                <input v-model="form.email" type="email" required autocomplete="username" class="input-field mt-1" />
                <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
            </div>

            <div class="flex items-center gap-4">
                <button type="submit" :disabled="form.processing" class="btn-primary">Simpan</button>
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm text-green-600">Tersimpan.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
