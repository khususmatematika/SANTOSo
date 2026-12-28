<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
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
            <PageHeader title="Profil Saya" subtitle="Kelola informasi akun dan keamanan Anda." />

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
