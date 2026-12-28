<script setup>
/**
 * Adegan SMA Negeri 1 Turen: dua siswa berjalan ke gerbang, gerbang terbuka.
 * fase: awal | jalan | berhenti | buka | masuk | zoom | statis (gerbang terbuka tanpa siswa)
 */
defineProps({
    fase: { type: String, default: 'statis' },
    // Layar ponsel potret: tampilkan seluruh adegan (meet) dan perpendek jalur jalan siswa.
    potret: { type: Boolean, default: false },
    // 'kanan' = tampilkan bagian kanan adegan (gerbang bergeser ke kiri) agar tidak tertutup maskot di ponsel.
    bagian: { type: String, default: 'penuh' },
    // Laptop: gerbang digeser ke kiri (sekitar sepertiga layar) agar sisi kanan lapang untuk maskot dan formulir.
    geser: { type: Boolean, default: false },
});

// Id unik per instans agar gradien tidak rusak saat ada beberapa adegan (atau yang tersembunyi) di halaman.
const uid = 'sg' + Math.random().toString(36).slice(2, 8);
</script>

<template>
    <div class="adegan" :class="['f-' + fase, { bergerak: fase === 'jalan' || fase === 'masuk', potret }]">
        <svg :viewBox="potret ? '200 20 600 540' : geser ? '275 0 1000 560' : bagian === 'kanan' ? '330 0 670 560' : '0 0 1000 560'" :preserveAspectRatio="potret ? 'xMidYMax meet' : geser ? 'xMinYMax slice' : 'xMidYMax slice'" class="h-full w-full" role="img" aria-label="Dua siswa berjalan menuju gerbang SMA Negeri 1 Turen">
            <defs>
                <linearGradient :id="uid + '-langit'" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#5fb4f5" />
                    <stop offset="1" stop-color="#dff1ff" />
                </linearGradient>
                <radialGradient :id="uid + '-matahari'" cx="0.5" cy="0.5" r="0.5">
                    <stop offset="0" stop-color="#fff6c2" />
                    <stop offset="1" stop-color="#fff6c2" stop-opacity="0" />
                </radialGradient>
                <pattern :id="uid + '-pagar'" width="14" height="70" patternUnits="userSpaceOnUse">
                    <rect x="2" y="0" width="7" height="70" rx="2" fill="#3f5b4a" />
                    <polygon points="2,0 5.5,-8 9,0" fill="#c9a24b" />
                </pattern>
            </defs>

            <!-- langit -->
            <rect width="1400" height="400" :fill="`url(#${uid}-langit)`" />
            <circle cx="860" cy="95" r="90" :fill="`url(#${uid}-matahari)`" />
            <circle cx="860" cy="95" r="34" fill="#ffe27a" />
            <g class="awan awan-1" fill="#fff" opacity="0.95"><ellipse cx="160" cy="90" rx="58" ry="20" /><ellipse cx="195" cy="76" rx="40" ry="20" /><ellipse cx="130" cy="80" rx="30" ry="15" /></g>
            <g class="awan awan-2" fill="#fff" opacity="0.9"><ellipse cx="620" cy="60" rx="52" ry="17" /><ellipse cx="650" cy="48" rx="34" ry="17" /></g>
            <g class="awan awan-3" fill="#fff" opacity="0.85"><ellipse cx="860" cy="170" rx="46" ry="14" /><ellipse cx="885" cy="160" rx="28" ry="14" /></g>

            <!-- perbukitan -->
            <path d="M0 330 Q150 270 300 320 T600 310 T1000 300 V420 H0 Z" fill="#8fd18a" />
            <path d="M0 360 Q200 320 420 355 T1000 345 V430 H0 Z" fill="#79c37a" />
            <!-- perluasan ke kanan (dipakai saat adegan digeser) -->
            <rect x="990" y="300" width="410" height="125" fill="#8fd18a" /><rect x="990" y="345" width="410" height="85" fill="#79c37a" />
            <g><rect x="1135" y="335" width="12" height="75" fill="#7a5230" /><circle cx="1141" cy="322" r="44" fill="#3e9a4d" /><circle cx="1165" cy="342" r="28" fill="#48a85a" /></g>
            <g class="awan awan-2" fill="#fff" opacity="0.9"><ellipse cx="1100" cy="80" rx="52" ry="17" /><ellipse cx="1130" cy="68" rx="34" ry="17" /></g>

            <!-- pohon -->
            <g>
                <rect x="95" y="330" width="12" height="80" fill="#7a5230" /><circle cx="101" cy="318" r="46" fill="#3e9a4d" /><circle cx="80" cy="338" r="30" fill="#48a85a" />
                <rect x="895" y="335" width="12" height="75" fill="#7a5230" /><circle cx="901" cy="322" r="42" fill="#3e9a4d" /><circle cx="925" cy="342" r="28" fill="#48a85a" />
            </g>

            <!-- gedung sekolah -->
            <g>
                <rect x="250" y="260" width="500" height="160" fill="#f5ecd5" />
                <rect x="250" y="260" width="500" height="10" fill="#e5d6b0" />
                <polygon points="236,262 764,262 740,222 260,222" fill="#b83c4a" />
                <rect x="440" y="196" width="120" height="224" fill="#f9f1dc" />
                <polygon points="430,198 570,198 500,150" fill="#b83c4a" />
                <rect x="470" y="340" width="60" height="80" rx="3" fill="#6b4226" />
                <rect x="499" y="340" width="2" height="80" fill="#4b2d17" />
                <g fill="#8fc8ee" stroke="#d7c9a3" stroke-width="3">
                    <rect x="280" y="290" width="40" height="46" /><rect x="340" y="290" width="40" height="46" />
                    <rect x="620" y="290" width="40" height="46" /><rect x="680" y="290" width="40" height="46" />
                    <rect x="458" y="222" width="30" height="36" /><rect x="512" y="222" width="30" height="36" />
                    <rect x="458" y="278" width="30" height="36" /><rect x="512" y="278" width="30" height="36" />
                </g>
                <!-- tiang bendera -->
                <rect x="498" y="104" width="4" height="52" fill="#555" />
                <g class="bendera"><rect x="502" y="106" width="32" height="10" fill="#e11d2e" /><rect x="502" y="116" width="32" height="10" fill="#fff" /></g>
            </g>

            <!-- jalan masuk ke gedung -->
            <polygon points="470,420 530,420 600,470 400,470" fill="#d9d5cc" />

            <!-- trotoar / halaman depan -->
            <rect y="470" width="1400" height="90" fill="#cfd3d8" />
            <rect y="470" width="1400" height="8" fill="#b7bcc3" />
            <g fill="#fff" opacity="0.7"><rect x="40" y="535" width="70" height="6" rx="3" /><rect x="220" y="535" width="70" height="6" rx="3" /><rect x="400" y="535" width="70" height="6" rx="3" /><rect x="580" y="535" width="70" height="6" rx="3" /><rect x="760" y="535" width="70" height="6" rx="3" /></g>

            <!-- pagar -->
            <rect x="0" y="402" width="410" height="68" :fill="`url(#${uid}-pagar)`" />
            <rect x="590" y="402" width="810" height="68" :fill="`url(#${uid}-pagar)`" />
            <rect x="0" y="440" width="410" height="6" fill="#2f4538" />
            <rect x="590" y="440" width="810" height="6" fill="#2f4538" />

            <!-- tiang gerbang dan lengkung bertuliskan nama sekolah -->
            <rect x="404" y="340" width="20" height="132" rx="3" fill="#2d4a8a" />
            <rect x="576" y="340" width="20" height="132" rx="3" fill="#2d4a8a" />
            <rect x="398" y="330" width="32" height="12" rx="3" fill="#c9a24b" />
            <rect x="570" y="330" width="32" height="12" rx="3" fill="#c9a24b" />
            <rect x="404" y="344" width="192" height="26" rx="4" fill="#2d4a8a" />
            <text x="500" y="362" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-weight="700" font-size="15" fill="#fff" textLength="176" lengthAdjust="spacingAndGlyphs">SMA NEGERI 1 TUREN</text>

            <!-- daun gerbang -->
            <g class="pintu pintu-kiri">
                <rect x="424" y="372" width="76" height="98" fill="#35594a" />
                <g stroke="#c9a24b" stroke-width="3"><line x1="438" y1="372" x2="438" y2="470" /><line x1="454" y1="372" x2="454" y2="470" /><line x1="470" y1="372" x2="470" y2="470" /><line x1="486" y1="372" x2="486" y2="470" /></g>
                <rect x="424" y="410" width="76" height="6" fill="#c9a24b" />
            </g>
            <g class="pintu pintu-kanan">
                <rect x="500" y="372" width="76" height="98" fill="#35594a" />
                <g stroke="#c9a24b" stroke-width="3"><line x1="514" y1="372" x2="514" y2="470" /><line x1="530" y1="372" x2="530" y2="470" /><line x1="546" y1="372" x2="546" y2="470" /><line x1="562" y1="372" x2="562" y2="470" /></g>
                <rect x="500" y="410" width="76" height="6" fill="#c9a24b" />
            </g>

            <!-- siswa -->
            <g :transform="`translate(${potret ? 280 : 250} 538)`" class="siswa-posisi">
                <g class="grup">
                    <!-- Siswa putra -->
                    <g class="murid putra" transform="translate(0 0)">
                        <ellipse cx="0" cy="2" rx="26" ry="5" fill="#000" opacity="0.15" />
                        <g class="badan">
                            <g class="kaki kaki-a"><rect x="-7" y="-54" width="13" height="54" rx="5" fill="#5f6672" /><rect x="-8" y="-6" width="18" height="8" rx="4" fill="#1f2937" /></g>
                            <g class="kaki kaki-b"><rect x="-7" y="-54" width="13" height="54" rx="5" fill="#6b7280" /><rect x="-8" y="-6" width="18" height="8" rx="4" fill="#111827" /></g>
                            <rect x="-30" y="-104" width="16" height="42" rx="6" fill="#2563eb" />
                            <g class="lengan lengan-b"><rect x="-5" y="-100" width="10" height="42" rx="5" fill="#f3f4f6" /><circle cx="0" cy="-56" r="5" fill="#f1c9a0" /></g>
                            <rect x="-18" y="-106" width="36" height="56" rx="10" fill="#fff" stroke="#e5e7eb" />
                            <rect x="-18" y="-60" width="36" height="12" fill="#6b7280" />
                            <polygon points="0,-104 -4,-92 0,-86 4,-92" fill="#b91c1c" />
                            <g class="lengan lengan-a"><rect x="-5" y="-100" width="10" height="42" rx="5" fill="#fff" stroke="#e5e7eb" /><circle cx="0" cy="-56" r="5" fill="#f1c9a0" /></g>
                            <circle cx="0" cy="-122" r="15" fill="#f1c9a0" />
                            <path d="M-15 -124 Q-14 -141 2 -139 Q16 -138 15 -124 Q8 -131 -4 -129 Q-11 -128 -15 -124Z" fill="#1f2937" />
                            <circle cx="7" cy="-121" r="1.8" fill="#111827" />
                        </g>
                    </g>
                    <!-- Siswi putri -->
                    <g class="murid putri" transform="translate(78 0)">
                        <ellipse cx="0" cy="2" rx="26" ry="5" fill="#000" opacity="0.15" />
                        <g class="badan">
                            <g class="kaki kaki-a"><rect x="-6" y="-50" width="11" height="50" rx="5" fill="#f1c9a0" /><rect x="-8" y="-6" width="17" height="8" rx="4" fill="#111827" /></g>
                            <g class="kaki kaki-b"><rect x="-6" y="-50" width="11" height="50" rx="5" fill="#f1c9a0" /><rect x="-8" y="-6" width="17" height="8" rx="4" fill="#1f2937" /></g>
                            <rect x="-28" y="-100" width="15" height="40" rx="6" fill="#e11d74" />
                            <g class="lengan lengan-b"><rect x="-5" y="-96" width="9" height="40" rx="4.5" fill="#f3f4f6" /><circle cx="0" cy="-54" r="4.5" fill="#f1c9a0" /></g>
                            <rect x="-16" y="-102" width="32" height="52" rx="10" fill="#fff" stroke="#e5e7eb" />
                            <polygon points="-17,-62 17,-62 24,-28 -24,-28" fill="#6b7280" />
                            <g class="lengan lengan-a"><rect x="-5" y="-96" width="9" height="40" rx="4.5" fill="#fff" stroke="#e5e7eb" /><circle cx="0" cy="-54" r="4.5" fill="#f1c9a0" /></g>
                            <path d="M-17 -118 Q-24 -92 -16 -78 L-8 -82 Q-12 -100 -9 -118Z" fill="#2b1b12" />
                            <circle cx="0" cy="-118" r="14" fill="#f1c9a0" />
                            <path d="M-14 -120 Q-13 -137 2 -135 Q15 -134 14 -120 Q8 -127 -3 -125 Q-10 -124 -14 -120Z" fill="#2b1b12" />
                            <circle cx="6" cy="-117" r="1.7" fill="#111827" />
                        </g>
                    </g>
                </g>
            </g>
        </svg>
    </div>
</template>

<style scoped>
.adegan { width: 100%; height: 100%; transform-origin: 50% 68%; will-change: transform; backface-visibility: hidden; }
/* Potret: adegan menempel di dasar layar dengan kotak sebesar isinya; sisa layar di atasnya berlatar langit. */
.adegan.potret { position: absolute; left: 0; right: 0; bottom: 0; height: auto; aspect-ratio: 600 / 540; transform-origin: 50% 74%; }
.adegan.f-zoom { transform: scale(3.4); transition: transform 1.9s cubic-bezier(0.5, 0, 0.25, 1); }

/* awan dan bendera */
.awan { animation: awan 38s linear infinite alternate; }
.awan-2 { animation-duration: 52s; }
.awan-3 { animation-duration: 45s; animation-direction: alternate-reverse; }
@keyframes awan { from { transform: translateX(-30px); } to { transform: translateX(60px); } }
.bendera { transform-box: fill-box; transform-origin: 0 50%; animation: kibar 1.8s ease-in-out infinite alternate; }
@keyframes kibar { from { transform: skewY(-4deg) scaleX(1); } to { transform: skewY(4deg) scaleX(0.92); } }

/* gerbang: daun membuka berayun pelan (skala + sedikit miring seolah berputar pada engsel) */
.pintu { transform-box: fill-box; will-change: transform; }
.pintu-kiri { transform-origin: 0% 50%; }
.pintu-kanan { transform-origin: 100% 50%; }
.f-buka .pintu-kiri, .f-masuk .pintu-kiri, .f-zoom .pintu-kiri { animation: bukaKiri 2.4s cubic-bezier(0.45, 0, 0.2, 1) forwards; }
.f-buka .pintu-kanan, .f-masuk .pintu-kanan, .f-zoom .pintu-kanan { animation: bukaKanan 2.4s cubic-bezier(0.45, 0, 0.2, 1) forwards; }
.f-statis .pintu-kiri { transform: scaleX(0.1); }
.f-statis .pintu-kanan { transform: scaleX(0.1); }
@keyframes bukaKiri {
    0% { transform: scaleX(1) skewY(0deg); }
    12% { transform: scaleX(0.985) skewY(-0.6deg); }
    45% { transform: scaleX(0.7) skewY(-2.6deg); }
    80% { transform: scaleX(0.2) skewY(-1.2deg); }
    100% { transform: scaleX(0.1) skewY(0deg); }
}
@keyframes bukaKanan {
    0% { transform: scaleX(1) skewY(0deg); }
    12% { transform: scaleX(0.985) skewY(0.6deg); }
    45% { transform: scaleX(0.7) skewY(2.6deg); }
    80% { transform: scaleX(0.2) skewY(1.2deg); }
    100% { transform: scaleX(0.1) skewY(0deg); }
}

/* siswa */
.grup { transform: translate3d(-560px, 0, 0); will-change: transform; }
.potret .grup { transform: translate3d(-260px, 0, 0); }
.f-awal .grup { transform: translate3d(-560px, 0, 0); }
.potret.f-awal .grup { transform: translate3d(-260px, 0, 0); }
.f-jalan .grup { transform: translate3d(0, 0, 0); transition: transform 4s linear; }
.potret.f-jalan .grup { transition-duration: 3s; }
.f-berhenti .grup, .f-buka .grup { transform: translate3d(0, 0, 0); }
.f-masuk .grup, .f-zoom .grup {
    transform: translate3d(165px, -40px, 0) scale(0.55);
    opacity: 0;
    transform-origin: 40px 0;
    transition: transform 2s cubic-bezier(0.4, 0, 0.7, 1), opacity 0.9s ease-in 1.1s;
}
.f-statis .grup { display: none; }

.kaki, .lengan { transform-box: fill-box; transform-origin: 50% 0%; }
.badan { transform-box: fill-box; }
.bergerak .badan { animation: loncat 0.32s ease-in-out infinite alternate; }
@keyframes loncat { from { transform: translateY(0); } to { transform: translateY(-3px); } }

.bergerak .kaki-a, .bergerak .lengan-b { animation: ayun 0.6s ease-in-out infinite alternate; }
.bergerak .kaki-b, .bergerak .lengan-a { animation: ayun 0.6s ease-in-out infinite alternate-reverse; }
@keyframes ayun { from { transform: rotate(-26deg); } to { transform: rotate(26deg); } }

/* berhenti di depan gerbang, tangan terulur membuka gerbang */
.lengan { transition: transform 0.6s cubic-bezier(0.3, 0, 0.2, 1); }
.f-berhenti .lengan-a, .f-buka .lengan-a { transform: rotate(-82deg); }
.f-berhenti .lengan-b, .f-buka .lengan-b { transform: rotate(-70deg); }

@media (prefers-reduced-motion: reduce) {
    .awan, .bendera, .bergerak .kaki-a, .bergerak .kaki-b, .bergerak .lengan-a, .bergerak .lengan-b, .bergerak .badan { animation: none; }
}
</style>
