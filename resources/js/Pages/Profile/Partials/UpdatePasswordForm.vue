<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updatePassword() {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
}
</script>

<template>
    <section>
        <header>
            <h2 class="text-base font-semibold text-neutral-900">Ubah Kata Sandi</h2>
            <p class="mt-1 text-sm text-neutral-500">Gunakan kata sandi yang panjang dan unik agar akun tetap aman.</p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-neutral-700">Kata Sandi Saat Ini</label>
                <input ref="currentPasswordInput" v-model="form.current_password" type="password" autocomplete="current-password" class="input-field mt-1" />
                <p v-if="form.errors.current_password" class="mt-1 text-xs text-red-600">{{ form.errors.current_password }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700">Kata Sandi Baru</label>
                <input ref="passwordInput" v-model="form.password" type="password" autocomplete="new-password" class="input-field mt-1" />
                <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-neutral-700">Konfirmasi Kata Sandi Baru</label>
                <input v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input-field mt-1" />
                <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-red-600">{{ form.errors.password_confirmation }}</p>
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
