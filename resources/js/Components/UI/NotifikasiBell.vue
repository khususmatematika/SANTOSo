<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import PushToggle from '@/Components/UI/PushToggle.vue';

// Lonceng notifikasi tunggal SANTOSO: notifikasi aplikasi (termasuk Bank Soal) + pengingat piket KBM untuk guru.
const page = usePage();
const buka = ref(false);
const memuat = ref(false);
const daftar = ref([]);
const belumDibaca = ref(Number(page.props.notifications_unread ?? 0));
const akar = ref(null);
let pewaktu;

const pengingat = computed(() => page.props.pengingat ?? []);
const total = computed(() => belumDibaca.value + pengingat.value.length);

function csrf() {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

async function panggil(url, method = 'GET') {
    try {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': csrf() },
        });
        return res.ok ? await res.json() : null;
    } catch (e) {
        return null;
    }
}

async function muat(denganDaftar) {
    if (denganDaftar) memuat.value = true;
    const data = await panggil('/notifikasi');
    memuat.value = false;
    if (data) {
        belumDibaca.value = data.unread;
        if (denganDaftar) daftar.value = data.items ?? [];
    }
}

async function toggle() {
    buka.value = !buka.value;
    if (buka.value) await muat(true);
}

async function kunjungi(n) {
    buka.value = false;
    if (!n.read) {
        const data = await panggil(`/notifikasi/${n.id}/baca`, 'POST');
        if (data) belumDibaca.value = data.unread;
    }
    router.visit(n.url);
}

async function bacaSemua() {
    const data = await panggil('/notifikasi/baca-semua', 'POST');
    if (data) {
        belumDibaca.value = 0;
        daftar.value = daftar.value.map((n) => ({ ...n, read: true }));
    }
    if (pengingat.value.length) router.post(route('guru.pengingat.baca'), {}, { preserveScroll: true });
}

function waktu(iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}

function klikLuar(e) {
    if (akar.value && !akar.value.contains(e.target)) buka.value = false;
}

watch(() => page.props.notifications_unread, (v) => (belumDibaca.value = Number(v ?? 0)));

onMounted(() => {
    document.addEventListener('click', klikLuar);
    pewaktu = setInterval(() => { if (!document.hidden) muat(buka.value); }, 90000);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', klikLuar);
    if (pewaktu) clearInterval(pewaktu);
});
</script>

<template>
    <div ref="akar" class="relative">
        <button type="button" class="relative rounded-full p-2 text-neutral-500 hover:bg-neutral-100 hover:text-primary-700" :aria-label="total ? `Notifikasi, ${total} belum dibaca` : 'Notifikasi'" @click.stop="toggle">
            <MaterialIcon :name="total ? 'notifications_active' : 'notifications'" />
            <span v-if="total" class="absolute right-0.5 top-0.5 flex min-w-[1rem] items-center justify-center rounded-full bg-danger px-1 text-[10px] font-bold leading-4 text-white">{{ total > 99 ? '99+' : total }}</span>
        </button>

        <div v-if="buka" class="fixed inset-x-3 top-16 z-40 overflow-hidden rounded-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-[22rem] border border-neutral-200 bg-white shadow-card-hover" role="dialog" aria-label="Notifikasi">
            <div class="flex items-center justify-between gap-2 border-b border-neutral-100 px-4 py-3">
                <p class="text-sm font-bold text-neutral-800">Notifikasi</p>
                <button v-if="total" type="button" class="text-xs font-semibold text-primary-700 hover:underline" @click="bacaSemua">Tandai semua dibaca</button>
            </div>

            <div class="max-h-[60vh] overflow-y-auto sm:max-h-96">
                <p v-if="memuat" class="px-4 py-6 text-center text-sm text-neutral-500">Memuat...</p>
                <template v-else>
                    <div v-for="p in pengingat" :key="'p' + p.id" class="border-b border-neutral-100 bg-yellow-50 px-4 py-3 text-sm">
                        <p class="font-semibold text-yellow-900">Pengingat Piket KBM</p>
                        <p class="text-yellow-800">{{ p.pesan }} <span class="text-xs">({{ p.waktu }})</span></p>
                    </div>
                    <button
                        v-for="n in daftar"
                        :key="n.id"
                        type="button"
                        class="block w-full border-b border-neutral-100 px-4 py-3 text-left text-sm hover:bg-neutral-50"
                        :class="n.read ? '' : 'bg-primary-50/60'"
                        @click="kunjungi(n)"
                    >
                        <span class="flex items-start gap-2">
                            <span v-if="!n.read" class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary-600" />
                            <span class="min-w-0 flex-1">
                                <span class="block break-words font-semibold text-neutral-800">{{ n.title }}</span>
                                <span class="block break-words text-neutral-600">{{ n.body }}</span>
                                <span class="mt-0.5 block text-xs text-neutral-400">{{ waktu(n.created_at) }}</span>
                            </span>
                        </span>
                    </button>
                    <p v-if="!daftar.length && !pengingat.length" class="px-4 py-8 text-center text-sm text-neutral-500">Belum ada notifikasi.</p>
                </template>
            </div>

            <PushToggle />
        </div>
    </div>
</template>
