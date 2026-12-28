<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import LogoSantoso from '@/Components/Auth/LogoSantoso.vue';
import SceneGerbang from '@/Components/Auth/SceneGerbang.vue';
import MaskotElang from '@/Components/Auth/MaskotElang.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showCard = ref(false);
onMounted(() => requestAnimationFrame(() => (showCard.value = true)));

const lihatSandi = ref(false);

// Maskot siswa: bereaksi pada isian form (ponsel dan desktop).
const fokus = ref(null);
const arah = ref(0);

const modeMaskot = computed(() => {
    if (form.processing) return 'senang';
    if (fokus.value === 'sandi') return lihatSandi.value ? 'intip' : 'tutup';
    if (fokus.value === 'email') return 'lihat';
    if (form.errors.email || form.errors.password) return 'sedih';
    return 'netral';
});

const ucapan = computed(
    () =>
        ({
            netral: 'Halo! Yuk masuk ke SANTOSo.',
            lihat: 'Ketik username atau emailmu ya.',
            tutup: 'Aku tutup mata, sandimu aman!',
            intip: 'Eh, aku intip dikit ya...',
            sedih: 'Ups, username atau sandi belum cocok.',
            senang: 'Mantap, sebentar ya...',
        })[modeMaskot.value]
);

function lacakKetikan(e) {
    const el = e.target;
    const posisi = el.selectionStart ?? el.value.length;
    arah.value = Math.max(-1, Math.min(1, -0.9 + (posisi / 26) * 1.8));
}

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />

    <div class="relative flex min-h-screen flex-col lg:flex-row">
        <!-- Latar adegan satu bidang penuh (laptop): sisi kiri dan kanan menyatu -->
        <div class="absolute inset-0 hidden overflow-hidden bg-sky-300 lg:block">
            <SceneGerbang fase="statis" geser class="absolute inset-0" />
            <div class="absolute inset-0 bg-gradient-to-r from-[#0e2859]/85 via-[#0e2859]/45 via-35% to-transparent to-65%"></div>
        </div>

        <!-- Sisi kiri (laptop): teks di langit, maskot di sisi kiri agar tulisan di gerbang tetap terlihat -->
        <div class="relative hidden w-1/2 lg:block">
            <div class="absolute left-12 top-16 max-w-md [text-shadow:0_2px_12px_rgba(0,30,110,0.55)]">
                <h1 class="text-3xl font-bold leading-snug text-white xl:text-4xl">
                    Sistem Administrasi, Nilai, dan Tata Tertib Online untuk Sekolah
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-white/90">
                    Jurnal mengajar, kehadiran, tata tertib, bimbingan konseling, dan nilai rapor dalam satu platform untuk guru, siswa, dan orang tua SMA Negeri 1 Turen.
                </p>
                <p class="mt-5 text-xs text-white/70">&copy; 2027 SANTOSo &middot; SMA Negeri 1 Turen</p>
            </div>
        </div>

        <!-- Sisi kanan: hero (ponsel) + form masuk -->
        <div class="relative flex w-full flex-1 flex-col bg-primary-900 lg:w-1/2 lg:flex-none lg:bg-transparent">
            <!-- Hero khusus ponsel / tablet: bagian kanan adegan, maskot di kanan, gerbang tetap terbaca di kiri -->
            <div class="relative h-80 shrink-0 overflow-hidden bg-sky-300 sm:h-96 lg:hidden">
                <SceneGerbang fase="statis" bagian="kanan" class="absolute inset-0" />
                <div class="absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-primary-900/35 to-transparent"></div>
                <div class="absolute inset-x-0 top-5 flex items-center gap-3 px-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white shadow-card-hover"><LogoSantoso class="text-[2.1rem]" /></span>
                    <div class="text-white [text-shadow:0_1px_6px_rgba(0,40,142,0.6)]">
                        <p class="logo-kata text-[1.7rem]">SANTOS<span class="logo-o">o</span></p>
                        <p class="mt-1 text-xs font-medium">SMA Negeri 1 Turen</p>
                    </div>
                </div>

                <div class="absolute -right-4 bottom-0 h-[15rem] w-[15rem] sm:right-4 sm:h-[19rem] sm:w-[19rem]">
                    <MaskotElang :mode="modeMaskot" :ucapan="ucapan" bawah />
                </div>
            </div>

            <!-- Maskot laptop: berdiri di samping kiri kartu agar reaksinya terlihat saat mengisi formulir -->
            <div class="pointer-events-none absolute bottom-0 right-[calc(50%+12.5rem)] z-10 hidden h-[26rem] w-[22rem] lg:block xl:h-[32rem] xl:w-[26rem] 2xl:right-[calc(50%+13rem)] 2xl:h-[36rem] 2xl:w-[30rem]">
                <MaskotElang :mode="modeMaskot" :ucapan="ucapan" />
            </div>

            <div class="relative flex flex-1 items-start justify-center overflow-hidden sheet-ponsel px-5 pb-10 pt-7 lg:mt-0 lg:items-start lg:pt-[15vh] lg:overflow-visible lg:rounded-none lg:bg-transparent lg:px-4 lg:pb-12">
                <Transition
                    enter-active-class="transition duration-700 ease-out"
                    enter-from-class="opacity-0 translate-y-6"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="showCard" class="relative z-20 w-full max-w-sm">
                        <div class="relative overflow-hidden rounded-2xl border border-primary-100 bg-white p-6 shadow-xl shadow-primary-900/10 ring-1 ring-primary-900/5 lg:border-white/60 lg:bg-white/90 lg:p-8 lg:shadow-2xl lg:ring-0 lg:backdrop-blur-md"><div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-primary-900 via-sky-400 to-primary-900 lg:hidden"></div>
                            <div class="mb-5 hidden text-center lg:block">
                                <LogoSantoso teks subjudul="SMA NEGERI 1 TUREN" class="justify-center text-[3.4rem]" />
                            </div>

                            <h2 class="text-2xl font-bold tracking-tight text-neutral-900 lg:text-xl">Selamat datang</h2>
                            <p class="mt-1 text-sm text-neutral-500">Masuk dengan username atau email dan kata sandi Anda.</p>

                            <div v-if="status" class="mt-4 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700">
                                {{ status }}
                            </div>

                            <form class="mt-6 space-y-4" @submit.prevent="submit">
                                <div>
                                    <label class="block text-sm font-medium text-neutral-700">Username atau Email</label>
                                    <div class="relative mt-1">
                                        <MaterialIcon name="person" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                                        <input v-model="form.email" type="text" required autocomplete="username" @focus="fokus = 'email'; lacakKetikan($event)" @blur="fokus = null" @input="lacakKetikan" @keyup="lacakKetikan" @click="lacakKetikan" class="input-field h-12 bg-white pl-10 text-base lg:h-auto lg:text-sm" />
                                    </div>
                                    <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-neutral-700">Kata Sandi</label>
                                    <div class="relative mt-1">
                                        <MaterialIcon name="lock" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                                        <input v-model="form.password" :type="lihatSandi ? 'text' : 'password'" required autocomplete="current-password" @focus="fokus = 'sandi'" @blur="fokus = null" class="input-field h-12 bg-white pl-10 pr-12 text-base lg:h-auto lg:text-sm" />
                                        <button type="button" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-md p-2 text-neutral-400 hover:text-neutral-700" @mousedown.prevent :aria-label="lihatSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" @click="lihatSandi = !lihatSandi">
                                            <MaterialIcon :name="lihatSandi ? 'visibility_off' : 'visibility'" class="text-xl" />
                                        </button>
                                    </div>
                                    <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                                </div>

                                <div class="flex items-center justify-between">
                                    <label class="flex items-center gap-2 text-sm text-neutral-600">
                                        <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-neutral-300 text-primary-600 focus:ring-primary-500" />
                                        Ingat saya
                                    </label>
                                    <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm font-medium text-primary-600 hover:text-primary-700">
                                        Lupa kata sandi?
                                    </Link>
                                </div>

                                <button type="submit" :disabled="form.processing" class="btn-primary flex h-12 w-full items-center justify-center gap-2 text-base lg:h-auto lg:py-2.5 lg:text-sm">
                                    <MaterialIcon name="login" class="text-lg" />
                                    {{ form.processing ? 'Memproses...' : 'Masuk' }}
                                </button>
                            </form>
                        </div>

                        <ul class="mt-8 grid grid-cols-3 gap-2 text-center text-[11px] font-medium text-neutral-500 lg:hidden">
                            <li class="rounded-xl border border-primary-100 bg-white/70 px-2 py-3 shadow-card"><MaterialIcon name="edit_calendar" class="text-2xl text-primary-900" /><span class="mt-1 block">Jurnal &amp; Kehadiran</span></li>
                            <li class="rounded-xl border border-primary-100 bg-white/70 px-2 py-3 shadow-card"><MaterialIcon name="workspace_premium" class="text-2xl text-primary-900" /><span class="mt-1 block">Nilai &amp; Prestasi</span></li>
                            <li class="rounded-xl border border-primary-100 bg-white/70 px-2 py-3 shadow-card"><MaterialIcon name="gavel" class="text-2xl text-primary-900" /><span class="mt-1 block">Tata Tertib &amp; BK</span></li>
                        </ul>

                        <p class="mt-6 text-center text-xs text-neutral-500 lg:hidden">&copy; 2027 SANTOSo &middot; SMA Negeri 1 Turen</p>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Latar form di ponsel: menyatu dengan adegan di atasnya (tanpa tepi/sambungan yang terlihat) */
.sheet-ponsel {
    /* menyambung dari jalan di bagian bawah adegan (abu-abu #cfd3d8) lalu memudar ke biru muda lembut */
    background:
        radial-gradient(ellipse at 50% 60%, rgba(255, 255, 255, 0.45), transparent 55%),
        linear-gradient(180deg, #cfd3d8 0%, #d9e2ef 22%, #e3ecf9 55%, #dbe7f7 100%);
}
@media (min-width: 1024px) {
    .sheet-ponsel { background: none; }
}
</style>
