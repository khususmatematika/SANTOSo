<script setup>
import { Link } from '@inertiajs/vue3';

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
    <div class="flex min-h-screen flex-col items-center justify-center bg-neutral-50 px-4 text-center">
        <p class="text-6xl font-bold text-primary-700">{{ status }}</p>
        <h1 class="mt-4 text-xl font-semibold text-neutral-800">{{ info.judul }}</h1>
        <p class="mt-2 max-w-sm text-sm text-neutral-500">{{ info.deskripsi }}</p>
        <Link href="/" class="mt-6 rounded-md bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800">
            Kembali ke Beranda
        </Link>
    </div>
</template>
