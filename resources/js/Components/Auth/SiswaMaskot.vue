<script setup>
/**
 * Maskot login: siswa SMA berseragam putih (setengah badan) muda yang bereaksi terhadap isian form.
 * mode: netral | lihat (mengisi username) | tutup (mengisi kata sandi) | intip (kata sandi ditampilkan) | sedih (gagal masuk) | senang (memproses)
 * arah: -1..1 arah pandang mata (mengikuti panjang teks username).
 */
const props = defineProps({
    mode: { type: String, default: 'netral' },
    arah: { type: Number, default: 0 },
});
</script>

<template>
    <svg viewBox="0 0 200 206" class="maskot h-full w-full" :class="'m-' + mode" role="img" aria-label="Maskot siswa SMA Negeri 1 Turen berseragam putih (setengah badan)">
        <g class="badan">
            <!-- baju putih -->
            <path d="M66 146 Q66 140 80 138 L120 138 Q134 140 134 146 L137 206 L63 206 Z" fill="#fff" stroke="#cfd5dd" stroke-width="1.2" stroke-linejoin="round" />
            <path d="M100 160 V204" stroke="#e5e7eb" stroke-width="1" />
            <!-- kerah dan dasi -->
            <polygon points="82,138 100,162 92,137" fill="#fff" stroke="#cfd5dd" stroke-width="1" />
            <polygon points="118,138 100,162 108,137" fill="#fff" stroke="#cfd5dd" stroke-width="1" />
            <polygon points="96,155 104,155 106,192 100,199 94,192" fill="#6b7280" />
            <polygon points="96,155 104,155 100,163" fill="#4b5563" />
            <!-- badge sekolah di saku dada -->
            <rect x="108" y="168" width="24" height="14" rx="2" fill="#fff" stroke="#c9a24b" stroke-width="1" />
            <text x="120" y="177.5" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-weight="700" font-size="5.2" fill="#00288e">SMAN 1</text>
        </g>

        <g class="kepala">
            <rect x="86" y="116" width="28" height="26" rx="9" fill="#e0b88a" />
            <ellipse cx="54" cy="90" rx="7" ry="10" fill="#ecbf92" />
            <ellipse cx="146" cy="90" rx="7" ry="10" fill="#ecbf92" />
            <ellipse cx="100" cy="85" rx="46" ry="52" fill="#f3cca2" />

            <!-- rambut -->
            <path d="M52 82 C46 30 88 20 104 22 C142 22 154 52 148 82 C144 64 130 56 106 55 C80 54 60 62 52 82 Z" fill="#1f2937" />
            <path d="M72 40 C86 28 112 28 130 42 C112 36 92 36 72 40 Z" fill="#374151" opacity="0.6" />

            <!-- alis -->
            <g v-if="mode === 'sedih'" fill="none" stroke="#1f2937" stroke-width="3" stroke-linecap="round">
                <path d="M66 72 Q80 70 92 62" /><path d="M108 62 Q120 70 134 72" />
            </g>
            <g v-else fill="none" stroke="#1f2937" stroke-width="3" stroke-linecap="round" :class="{ 'alis-naik': mode === 'intip' }">
                <path d="M66 69 Q80 62 92 68" /><path d="M108 68 Q120 62 134 69" />
            </g>

            <!-- mata -->
            <g class="mata">
                <ellipse cx="79" cy="87" rx="10" ry="11" fill="#fff" stroke="#d1d5db" stroke-width="0.8" />
                <ellipse cx="121" cy="87" rx="10" ry="11" fill="#fff" stroke="#d1d5db" stroke-width="0.8" />
                <g class="pupil" :style="{ transform: `translate(${arah * 4.5}px, ${mode === 'lihat' ? 3 : 0}px)` }">
                    <circle cx="79" cy="88" r="5.2" fill="#111827" /><circle cx="77.4" cy="86" r="1.5" fill="#fff" />
                    <circle cx="121" cy="88" r="5.2" fill="#111827" /><circle cx="119.4" cy="86" r="1.5" fill="#fff" />
                </g>
            </g>

            <circle cx="68" cy="106" r="7" fill="#f4a3a3" opacity="0.45" />
            <circle cx="132" cy="106" r="7" fill="#f4a3a3" opacity="0.45" />
            <path d="M99 94 Q96 103 101 104" fill="none" stroke="#d9a478" stroke-width="1.8" stroke-linecap="round" />

            <!-- mulut -->
            <path v-if="mode === 'senang'" d="M84 110 Q100 134 116 110 Z" fill="#7f1d1d" stroke="#7f1d1d" stroke-width="2" stroke-linejoin="round" />
            <path v-else-if="mode === 'sedih'" d="M88 120 Q100 108 112 120" fill="none" stroke="#7f1d1d" stroke-width="3" stroke-linecap="round" />
            <path v-else-if="mode === 'intip'" d="M90 114 Q100 120 110 114" fill="none" stroke="#7f1d1d" stroke-width="3" stroke-linecap="round" />
            <path v-else d="M86 112 Q100 124 114 112" fill="none" stroke="#7f1d1d" stroke-width="3" stroke-linecap="round" />
            <path v-if="mode === 'sedih'" class="air-mata" d="M62 98 Q58 108 62 112 Q67 108 62 98 Z" fill="#7dd3fc" />
        </g>

        <!-- lengan: bahu -> siku -> telapak; naik menutup mata saat kata sandi diisi -->
        <g transform="translate(68 152)">
            <g class="atas atas-kiri">
                <rect x="-6.5" y="14" width="13" height="30" rx="6" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                <rect x="-10" y="-5" width="20" height="30" rx="9" fill="#fff" stroke="#cfd5dd" stroke-width="1.2" />
                <g transform="translate(0 42)">
                    <g class="bawah bawah-kiri">
                        <rect x="-6" y="-4" width="12" height="46" rx="6" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="0" cy="48" rx="9" ry="9.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="-5.2" cy="60" rx="3.3" ry="7.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="0" cy="62" rx="3.3" ry="8.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="5.2" cy="60" rx="3.3" ry="7.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                    </g>
                </g>
            </g>
        </g>
        <g transform="translate(132 152)">
            <g class="atas atas-kanan">
                <rect x="-6.5" y="14" width="13" height="30" rx="6" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                <rect x="-10" y="-5" width="20" height="30" rx="9" fill="#fff" stroke="#cfd5dd" stroke-width="1.2" />
                <g transform="translate(0 42)">
                    <g class="bawah bawah-kanan">
                        <rect x="-6" y="-4" width="12" height="46" rx="6" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="0" cy="48" rx="9" ry="9.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="-5.2" cy="60" rx="3.3" ry="7.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="0" cy="62" rx="3.3" ry="8.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                        <ellipse cx="5.2" cy="60" rx="3.3" ry="7.5" fill="#f3cca2" stroke="#d9a478" stroke-width="1" />
                    </g>
                </g>
            </g>
        </g>
        </svg>
</template>

<style scoped>
.maskot { overflow: hidden; }
.badan { animation: napas 3.2s ease-in-out infinite alternate; transform-box: fill-box; }
@keyframes napas { from { transform: translateY(0); } to { transform: translateY(2px); } }

.kepala { transform-box: view-box; transform-origin: 100px 140px; transition: transform 0.35s ease; }
.pupil { transition: transform 0.18s ease-out; }

/* kepala mengikuti arah pandang saat mengisi username */
.m-lihat .kepala { transform: rotate(var(--miring, 0deg)); }

.mata { transform-box: fill-box; transform-origin: center; animation: kedip 4.2s infinite; }
@keyframes kedip { 0%, 93%, 100% { transform: scaleY(1); } 96% { transform: scaleY(0.08); } }

.alis-naik { transform: translateY(-5px); }

/* lengan: menggantung di sisi badan, naik menutup mata saat mengisi kata sandi */
.atas, .bawah { transition: transform 0.5s cubic-bezier(0.34, 1.3, 0.64, 1); }
.atas-kiri { transform: rotate(8deg); }
.bawah-kiri { transform: rotate(4deg); }
.atas-kanan { transform: rotate(-8deg); }
.bawah-kanan { transform: rotate(-4deg); }
.m-tutup .atas-kiri, .m-intip .atas-kiri { transform: rotate(138deg); }
.m-tutup .bawah-kiri, .m-intip .bawah-kiri { transform: rotate(91deg); }
.m-tutup .atas-kanan { transform: rotate(-138deg); }
.m-tutup .bawah-kanan { transform: rotate(-91deg); }
.m-intip .atas-kanan { transform: rotate(-84deg); }
.m-intip .bawah-kanan { transform: rotate(-128deg); }

.m-sedih .kepala { animation: geleng 0.5s ease-in-out 1; }
@keyframes geleng { 0%, 100% { transform: translateX(0); } 20% { transform: translateX(-5px) rotate(-3deg); } 40% { transform: translateX(5px) rotate(3deg); } 60% { transform: translateX(-4px); } 80% { transform: translateX(3px); } }
.air-mata { animation: tetes 1.6s ease-in infinite; transform-box: fill-box; }
@keyframes tetes { 0% { transform: translateY(0); opacity: 0.9; } 100% { transform: translateY(18px); opacity: 0; } }

.m-senang .badan { animation: lompat 0.5s ease-in-out infinite alternate; }
@keyframes lompat { from { transform: translateY(0); } to { transform: translateY(-4px); } }

@media (prefers-reduced-motion: reduce) {
    .badan, .mata, .air-mata, .m-senang .badan, .m-sedih .kepala { animation: none; }
    .atas, .bawah, .kepala, .pupil { transition: none; }
}
</style>
