<script setup>
import { Link } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    status: Number,
});

const pesan = {
    403: {
        judul: 'Akses Ditolak',
        deskripsi: 'Anda tidak memiliki izin untuk mengakses halaman ini.',
    },
    404: {
        judul: 'Halaman Tidak Ditemukan',
        deskripsi: 'Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.',
    },
    419: {
        judul: 'Sesi Berakhir',
        deskripsi: 'Sesi Anda sudah kedaluwarsa, silakan muat ulang halaman dan coba lagi.',
    },
    429: {
        judul: 'Terlalu Banyak Permintaan',
        deskripsi: 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Coba lagi sesaat lagi.',
    },
    500: {
        judul: 'Kesalahan Server',
        deskripsi: 'Terjadi kesalahan di server. Tim teknis sudah diberi tahu.',
    },
    503: {
        judul: 'Sistem Sedang Pemeliharaan',
        deskripsi: 'Sistem sedang dalam pemeliharaan, silakan coba beberapa saat lagi.',
    },
};

const info = pesan[props.status] ?? {
    judul: 'Terjadi Kesalahan',
    deskripsi: 'Terjadi kesalahan yang tidak terduga.',
};
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-neutral-50 px-4 py-10">
        <div class="card w-full max-w-md p-8 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                <MaterialIcon name="error_outline" class="text-4xl" />
            </span>
            <p class="mt-4 text-5xl font-bold tracking-tight text-primary-700">{{ status }}</p>
            <h1 class="mt-3 text-xl font-bold tracking-tight text-neutral-900">{{ info.judul }}</h1>
            <p class="mx-auto mt-2 max-w-sm text-sm text-neutral-500">{{ info.deskripsi }}</p>
            <Link href="/" class="btn-primary mt-6">
                <MaterialIcon name="home" class="text-lg" />
                <span>Kembali ke Beranda</span>
            </Link>
        </div>
    </div>
</template>
