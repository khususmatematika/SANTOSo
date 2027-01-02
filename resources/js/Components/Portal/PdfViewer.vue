<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({ url: { type: String, required: true } });

// pdf.js (Apache-2.0) disajikan dari server sendiri: public/vendor/pdfjs
const PDFJS = '/vendor/pdfjs/pdf.min.js';
const WORKER = '/vendor/pdfjs/pdf.worker.min.js';

const status = ref('memuat'); // memuat | siap | gagal
const jumlah = ref(0);
const halaman = ref(1);
const wadah = ref(null);
let pdf = null;
let observer = null;
const sudah = new Set();

function muatSkrip() {
    if (window.pdfjsLib) return Promise.resolve();
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = PDFJS;
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
}

async function siapkanWorker() {
    try {
        const teks = await (await fetch(WORKER)).text();
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = URL.createObjectURL(new Blob([teks], { type: 'text/javascript' }));
    } catch (e) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = WORKER;
    }
}

async function gambar(no, kanvas) {
    if (sudah.has(no)) return;
    sudah.add(no);
    const page = await pdf.getPage(no);
    const lebar = kanvas.parentElement.clientWidth;
    const dasar = page.getViewport({ scale: 1 });
    const skala = lebar / dasar.width;
    const rasio = Math.min(window.devicePixelRatio || 1, 2);
    const vp = page.getViewport({ scale: skala * rasio });
    kanvas.width = vp.width;
    kanvas.height = vp.height;
    kanvas.style.width = '100%';
    kanvas.style.height = 'auto';
    await page.render({ canvasContext: kanvas.getContext('2d'), viewport: vp }).promise;
    kanvas.parentElement.classList.remove('animate-pulse');
}

onMounted(async () => {
    try {
        await muatSkrip();
        await siapkanWorker();
        pdf = await window.pdfjsLib.getDocument({ url: props.url }).promise;
        jumlah.value = pdf.numPages;
        status.value = 'siap';
        await nextTick();

        observer = new IntersectionObserver((entries) => {
            entries.forEach((e) => {
                if (e.isIntersecting) {
                    const no = Number(e.target.dataset.no);
                    gambar(no, e.target.querySelector('canvas'));
                    halaman.value = no;
                }
            });
        }, { rootMargin: '600px 0px' });
        wadah.value.querySelectorAll('[data-no]').forEach((el) => observer.observe(el));
    } catch (e) {
        status.value = 'gagal';
    }
});
onBeforeUnmount(() => { observer?.disconnect(); pdf?.destroy?.(); });
</script>

<template>
    <div>
        <div v-if="status === 'memuat'" class="card flex items-center justify-center gap-2 p-10 text-sm text-neutral-500">
            <MaterialIcon name="hourglass_top" class="animate-spin text-xl" /> Memuat buku...
        </div>
        <div v-else-if="status === 'gagal'" class="card space-y-3 p-8 text-center">
            <MaterialIcon name="picture_as_pdf" class="text-4xl text-neutral-300" />
            <p class="text-sm text-neutral-600">Buku tidak dapat ditampilkan di sini. Anda tetap bisa membukanya langsung.</p>
            <a :href="url" target="_blank" class="btn-primary inline-flex items-center gap-1.5"><MaterialIcon name="open_in_new" class="text-lg" /> Buka PDF</a>
        </div>
        <div v-show="status === 'siap'" ref="wadah" class="space-y-3">
            <div class="sticky top-0 z-20 -mx-1 flex items-center justify-between rounded-xl bg-white/95 px-3 py-2 text-xs font-semibold text-neutral-600 shadow-sm ring-1 ring-neutral-200 backdrop-blur">
                <span>Halaman {{ halaman }} dari {{ jumlah }}</span>
                <a :href="url" target="_blank" class="inline-flex items-center gap-1 text-primary-800"><MaterialIcon name="open_in_new" class="text-base" /> Buka layar penuh</a>
            </div>
            <div v-for="n in jumlah" :key="n" :data-no="n" class="animate-pulse overflow-hidden rounded-xl bg-white shadow ring-1 ring-neutral-200" style="aspect-ratio: 1 / 1.414">
                <canvas class="block w-full"></canvas>
            </div>
        </div>
    </div>
</template>
