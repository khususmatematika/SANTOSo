<script setup>
import { computed } from 'vue';
/**
 * Maskot login: elang SANO berseragam SMA. Setiap keadaan formulir punya pose gambar sendiri (tanpa gerak geser):
 * netral = jempol, lihat (mengisi username) = menunjuk ke formulir, tutup (mengisi kata sandi) = menutup mata,
 * intip (kata sandi ditampilkan) = mengintip, sedih (gagal masuk) = menangis, senang (memproses) = melambai.
 * Parameter arah tidak dipakai lagi (dibiarkan agar pemanggilan lama tetap berjalan).
 */
const props = defineProps({
    mode: { type: String, default: 'netral' },
    arah: { type: Number, default: 0 },
    // Tampilan ponsel: formulir ada di bawah maskot, jadi saat mengisi username maskot menunjuk ke bawah.
    bawah: { type: Boolean, default: false },
    // Teks balon ucapan; balon menempel pada maskot (di sisi kiri kepala) dengan ekor menunjuk ke mulutnya.
    ucapan: { type: String, default: '' },
});

const modeEfektif = computed(() => (props.mode === 'lihat' ? (props.bawah ? 'lihat-bawah' : 'lihat-atas') : props.mode));

const poses = [
    { kunci: 'bawah', modes: ['lihat-bawah'], alt: 'Maskot elang menunjuk ke bawah, ke formulir' },
    { kunci: 'normal', modes: ['netral'], alt: 'Maskot elang SANTOSo berseragam SMA sambil mengacungkan jempol' },
    { kunci: 'tunjuk', modes: ['lihat-atas'], alt: 'Maskot elang menunjuk ke formulir' },
    { kunci: 'tutup', modes: ['tutup'], alt: 'Maskot elang menutup mata' },
    { kunci: 'intip', modes: ['intip'], alt: 'Maskot elang mengintip' },
    { kunci: 'sedih', modes: ['sedih'], alt: 'Maskot elang sedih' },
    { kunci: 'lambai', modes: ['senang'], alt: 'Maskot elang melambaikan tangan' },
];
</script>

<template>
    <div class="flex h-full w-full items-end justify-center">
        <div class="relative h-full shrink-0" style="aspect-ratio: 744 / 956">
            <img
                v-for="p in poses"
                :key="p.kunci"
                :src="`/images/maskot-${p.kunci}.webp`"
                :alt="p.modes.includes(modeEfektif) ? p.alt : ''"
                :aria-hidden="!p.modes.includes(modeEfektif)"
                class="pose absolute inset-0 h-full w-full select-none object-contain"
                :class="{ aktif: p.modes.includes(modeEfektif) }"
                draggable="false"
            />
            <Transition name="balon" mode="out-in">
                <p v-if="ucapan" :key="ucapan" class="balon" role="status">{{ ucapan }}</p>
            </Transition>
        </div>
    </div>
</template>

<style scoped>
.pose { -webkit-user-drag: none; opacity: 0; filter: drop-shadow(0 10px 14px rgba(0, 30, 90, 0.25)); transition: opacity 0.22s ease; }
.pose.aktif { opacity: 1; }

/* balon ucapan menempel pada maskot: di kiri kepala, ekor menghadap mulut */
.balon { position: absolute; right: calc(73% + 12px); top: 2%; z-index: 5; width: max-content; max-width: 64%; margin: 0; padding: 0.5rem 0.75rem; border-radius: 1rem; background: #fff; color: #404040; font-size: 11px; font-weight: 500; line-height: 1.35; box-shadow: 0 6px 18px rgba(0, 30, 90, 0.22); pointer-events: none; }
.balon::after { content: ''; position: absolute; right: -5px; top: 60%; width: 11px; height: 11px; background: #fff; border-radius: 0 3px 0 0; transform: rotate(45deg); }
.balon-enter-active, .balon-leave-active { transition: opacity 0.18s ease; }
.balon-enter-from, .balon-leave-to { opacity: 0; }
@media (min-width: 1024px) {
    /* laptop: balon di atas kepala (tidak menutupi teks di kiri), ekor menunjuk ke bawah */
    .balon { right: auto; left: 50%; top: -3.4rem; transform: translateX(-50%); max-width: 15rem; text-align: center; font-size: 0.875rem; padding: 0.6rem 0.9rem; }
    .balon::after { right: auto; left: 50%; top: auto; bottom: -5px; margin-left: -5px; border-radius: 0 0 3px 0; }
}
@media (prefers-reduced-motion: reduce) { .pose, .balon-enter-active, .balon-leave-active { transition: none; } }
</style>
