<script setup>
import { onMounted, ref } from 'vue';

// Tombol "Aktifkan notifikasi HP" (Web Push). Tersembunyi bila perangkat/server belum mendukung.
const tampil = ref(false);
const aktif = ref(false);
const sibuk = ref(false);
const pesan = ref('');
const ditolak = ref(false);
const siapServer = ref(true);
let kunci = null;

function csrf() {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

async function api(url, method = 'GET', body = null) {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': csrf() },
        body: body ? JSON.stringify(body) : undefined,
    });
    if (!res.ok) throw new Error('http ' + res.status);
    return res.json();
}

function keBytes(b64) {
    const pad = '='.repeat((4 - (b64.length % 4)) % 4);
    const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

// Ambil registrasi service worker; daftarkan sendiri bila belum ada, dan jangan menunggu selamanya.
async function ambilReg() {
    let reg = await navigator.serviceWorker.getRegistration('/');
    if (!reg) reg = await navigator.serviceWorker.register('/sw.js');
    const batas = new Promise((_, tolak) => setTimeout(() => tolak(new Error('sw timeout')), 8000));
    return Promise.race([navigator.serviceWorker.ready, batas]);
}

async function langgananSaatIni() {
    const reg = await ambilReg();
    return reg.pushManager.getSubscription();
}

onMounted(async () => {
    try {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
        const info = await api('/push/kunci');
        if (!info.siap) {
            siapServer.value = false;
            tampil.value = true;
            return;
        }
        kunci = info.kunci;
        ditolak.value = Notification.permission === 'denied';
        tampil.value = true;
        try {
            const sub = await langgananSaatIni();
            aktif.value = !!sub && Notification.permission === 'granted';
            // Sinkronkan ke server bila perangkat sudah berlangganan tetapi server belum mencatat.
            if (sub && info.jumlah === 0) await api('/push/langganan', 'POST', sub.toJSON());
        } catch (e) {
            pesan.value = 'Service worker belum siap (' + (e && e.message ? e.message : 'tidak diketahui') + '). Muat ulang halaman, lalu coba Aktifkan.';
        }
    } catch (e) {
        tampil.value = false;
    }
});

async function nyalakan() {
    sibuk.value = true;
    pesan.value = '';
    try {
        const izin = await Notification.requestPermission();
        if (izin !== 'granted') {
            ditolak.value = izin === 'denied';
            pesan.value = 'Izin notifikasi tidak diberikan.';
            return;
        }
        const reg = await ambilReg();
        let sub = await reg.pushManager.getSubscription();
        if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keBytes(kunci) });
        await api('/push/langganan', 'POST', sub.toJSON());
        aktif.value = true;
        const h = await api('/push/uji', 'POST');
        pesan.value = h.terkirim > 0 ? 'Aktif. Notifikasi uji sudah dikirim.' : 'Aktif.';
    } catch (e) {
        pesan.value = 'Gagal mengaktifkan notifikasi: ' + (e && e.message ? e.message : 'tidak diketahui');
    } finally {
        sibuk.value = false;
    }
}

async function matikan() {
    sibuk.value = true;
    pesan.value = '';
    try {
        const sub = await langgananSaatIni();
        if (sub) {
            await api('/push/langganan', 'DELETE', { endpoint: sub.endpoint });
            await sub.unsubscribe();
        }
        aktif.value = false;
        pesan.value = 'Notifikasi HP dimatikan di perangkat ini.';
    } catch (e) {
        pesan.value = 'Gagal mematikan notifikasi.';
    } finally {
        sibuk.value = false;
    }
}
</script>

<template>
    <div v-if="tampil" class="border-t border-neutral-100 bg-neutral-50 px-4 py-3">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-neutral-700">Notifikasi di HP</p>
                <p class="text-[11px] leading-snug text-neutral-500">
                    {{ !siapServer ? 'Belum diaktifkan di server. Hubungi admin SANTOSo.' : ditolak ? 'Diblokir di pengaturan browser/HP.' : aktif ? 'Aktif di perangkat ini.' : 'Terima pengingat walau aplikasi tertutup.' }}
                </p>
            </div>
            <button
                v-if="siapServer"
                type="button"
                :disabled="sibuk || ditolak"
                class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold disabled:opacity-50"
                :class="aktif ? 'border border-neutral-300 text-neutral-700 hover:bg-white' : 'bg-primary-700 text-white hover:bg-primary-800'"
                @click="aktif ? matikan() : nyalakan()"
            >
                {{ sibuk ? '...' : aktif ? 'Matikan' : 'Aktifkan' }}
            </button>
        </div>
        <p v-if="pesan" class="mt-2 text-[11px] text-primary-700">{{ pesan }}</p>
    </div>
</template>
