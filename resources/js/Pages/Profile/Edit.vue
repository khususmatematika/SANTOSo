<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';

defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});
</script>

<template>
    <AppLayout title="Profil">
        <div class="mx-auto max-w-2xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Profil Saya</h1>
                <p class="mt-1 text-sm text-neutral-500">Kelola informasi akun dan keamanan Anda.</p>
            </div>

            <div class="card p-6">
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
            </div>

            <div class="card p-6">
                <UpdatePasswordForm />
            </div>

            <div class="card border-red-200 p-6">
                <DeleteUserForm />
            </div>
        </div>
    </AppLayout>
</template>
