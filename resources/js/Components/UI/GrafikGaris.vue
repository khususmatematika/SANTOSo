<script setup>
import { computed } from 'vue';

// Grafik garis sederhana (SVG tanpa pustaka): series = [{ nama, warna, values: [angka|null] }]
const props = defineProps({
    labels: { type: Array, required: true },
    series: { type: Array, required: true },
    tinggi: { type: Number, default: 260 },
    tampilNilai: { type: Boolean, default: false },
    lebar: { type: Number, default: 640 },
});

const W = computed(() => props.lebar);
const L = 30;
const R = 14;
const T = 16;
const B = 30;

const semua = computed(() => props.series.flatMap((s) => s.values).filter((v) => v !== null && v !== undefined));
const lo = computed(() => (semua.value.length ? Math.max(0, Math.floor((Math.min(...semua.value) - 3) / 5) * 5) : 0));
const hi = computed(() => (semua.value.length ? Math.min(100, Math.ceil((Math.max(...semua.value) + 2) / 5) * 5) : 100));
const x = (i) => L + (props.labels.length <= 1 ? (W.value - L - R) / 2 : (i * (W.value - L - R)) / (props.labels.length - 1));
const y = (v) => T + ((hi.value - v) / Math.max(1, hi.value - lo.value)) * (props.tinggi - T - B);
const garis = computed(() => {
    const n = 4;
    return Array.from({ length: n + 1 }, (_, i) => lo.value + ((hi.value - lo.value) * i) / n);
});

function jalur(values) {
    let d = '';
    let buka = false;
    values.forEach((v, i) => {
        if (v === null || v === undefined) {
            buka = false;
            return;
        }
        d += (buka ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1) + ' ';
        buka = true;
    });
    return d;
}
</script>

<template>
    <div>
        <svg :viewBox="`0 0 ${lebar} ${tinggi}`" class="w-full" role="img">
            <g>
                <template v-for="g in garis" :key="g">
                    <line :x1="L" :x2="lebar - R" :y1="y(g)" :y2="y(g)" stroke="currentColor" class="text-neutral-200" stroke-width="1" />
                    <text :x="L - 6" :y="y(g) + 4" text-anchor="end" font-size="11" class="fill-neutral-400">{{ Math.round(g) }}</text>
                </template>
                <text v-for="(lb, i) in labels" :key="lb" :x="x(i)" :y="tinggi - 8" text-anchor="middle" font-size="11" class="fill-neutral-500">{{ lb }}</text>
            </g>
            <g v-for="s in series" :key="s.nama">
                <path :d="jalur(s.values)" fill="none" :stroke="s.warna" :stroke-width="s.putus ? 1.8 : 2.5" :stroke-dasharray="s.putus ? '5 4' : null" stroke-linecap="round" stroke-linejoin="round" />
                <template v-for="(v, i) in s.values" :key="i">
                    <circle v-if="v !== null && v !== undefined" :cx="x(i)" :cy="y(v)" v-bind:r="s.putus ? 2.5 : 4" :fill="s.warna" stroke="#fff" stroke-width="1.5"><title>{{ s.nama }}: {{ v }}</title></circle>
                    <text v-if="tampilNilai && !s.putus && v !== null && v !== undefined" :x="x(i)" :y="y(v) - 9" text-anchor="middle" font-size="11" font-weight="600" :fill="s.warna">{{ v }}</text>
                </template>
            </g>
        </svg>
        <div v-if="series.length > 1" class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-neutral-600">
            <span v-for="s in series" :key="s.nama" class="inline-flex items-center gap-1.5"><i class="inline-block h-2.5 w-2.5 rounded-full" :style="{ background: s.warna }"></i>{{ s.nama }}</span>
        </div>
    </div>
</template>
