<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

function confirmUserDeletion() {
    confirmingUserDeletion.value = true;
}

function deleteUser() {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
}

function closeModal() {
    confirmingUserDeletion.value = false;
    form.reset();
}
</script>

<template>
    <section>
        <header>
            <h2 class="text-base font-semibold text-red-700">Hapus Akun</h2>
            <p class="mt-1 text-sm text-neutral-500">
                Setelah akun dihapus, seluruh data terkait akan hilang secara permanen. Pastikan Anda yakin sebelum melanjutkan.
            </p>
        </header>

        <button @click="confirmUserDeletion" class="btn-danger mt-4">Hapus Akun</button>

        <div v-if="confirmingUserDeletion" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-lg">
                <h3 class="text-base font-semibold text-neutral-900">Yakin ingin menghapus akun?</h3>
                <p class="mt-1 text-sm text-neutral-500">
                    Masukkan kata sandi untuk mengonfirmasi bahwa Anda ingin menghapus akun secara permanen.
                </p>

                <input
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    placeholder="Kata sandi"
                    class="input-field mt-4"
                    @keyup.enter="deleteUser"
                />
                <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>

                <div class="mt-5 flex justify-end gap-2">
                    <button @click="closeModal" class="btn-secondary">Batal</button>
                    <button @click="deleteUser" :disabled="form.processing" class="btn-danger">Hapus Akun</button>
                </div>
            </div>
        </div>
    </section>
</template>
