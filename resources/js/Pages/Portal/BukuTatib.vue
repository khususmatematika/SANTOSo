<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import BukuBlok from '@/Components/Portal/BukuBlok.vue';

const props = defineProps({ bab: Array, catatan: Array, berlaku: String, pelanggaran: Array, tingkatSp: Array, unduhUrl: String });

const q = ref('');
const kelompok = ref('A');
const aktif = ref('a');

const KELOMPOK = {
    A: { nama: 'Kelompok A', arti: 'Kelakuan', ikon: 'psychology_alt' },
    B: { nama: 'Kelompok B', arti: 'Kerajinan', ikon: 'event_available' },
    C: { nama: 'Kelompok C', arti: 'Kerapian', ikon: 'checkroom' },
};

const kunci = computed(() => q.value.trim().toLowerCase());

function teksBlok(b) {
    const out = [];
    const isi = (x) => (typeof x === 'string' ? out.push(x) : (out.push(x.t), x.sub?.forEach((y) => out.push(y))));
    if (b.p) out.push(b.p);
    if (b.sub) out.push(b.sub);
    if (b.info) out.push(b.info);
    b.ol?.forEach(isi);
    b.ul?.forEach(isi);
    b.chips?.forEach((c) => out.push(c));
    b.tabel?.baris.forEach((r) => r.forEach((c) => out.push(c)));
    return out.join(' ').toLowerCase();
}

const babTampil = computed(() => {
    if (!kunci.value) return props.bab;
    return props.bab.filter((b) => b.judul.toLowerCase().includes(kunci.value) || b.blok.some((x) => teksBlok(x).includes(kunci.value)));
});

const pelanggaranKelompok = computed(() => {
    const per = { A: [], B: [], C: [] };
    props.pelanggaran.forEach((p) => {
        if (!kunci.value || p.nama.toLowerCase().includes(kunci.value)) per[p.kelompok]?.push(p);
    });
    return per;
});
const jumlahCocok = computed(() => Object.values(pelanggaranKelompok.value).reduce((n, l) => n + l.length, 0));

const tampilSkor = computed(() => !kunci.value || jumlahCocok.value > 0 || 'skor pelanggaran poin'.includes(kunci.value));
const tampilTahapan = computed(() => !kunci.value || 'tahapan pembinaan sanksi sp surat peringatan skors'.includes(kunci.value) || props.catatan.some((c) => c.toLowerCase().includes(kunci.value)));

const DAFTAR = computed(() => {
    const d = [];
    babTampil.value.forEach((b) => d.push({ id: b.id, label: b.judul, huruf: b.huruf }));
    if (tampilSkor.value) d.push({ id: 'skor', label: 'Pedoman Skoring Pelanggaran', huruf: 'O' });
    if (tampilTahapan.value) d.push({ id: 'tahapan', label: 'Tahapan Pembinaan & Sanksi', huruf: 'P' });
    return d;
});

function warnaSkor(p) {
    if (p >= 100) return 'bg-red-600 text-white';
    if (p >= 50) return 'bg-red-100 text-red-800';
    if (p >= 15) return 'bg-amber-100 text-amber-800';
    return 'bg-emerald-100 text-emerald-800';
}
const WARNA_SP = ['border-amber-400', 'border-orange-400', 'border-orange-500', 'border-red-500', 'border-red-600', 'border-red-800'];

function rentang(t) {
    return t.batas_atas ? `${t.ambang_poin} - ${t.batas_atas}` : `> ${t.ambang_poin - 1}`;
}
function barisTindakan(t) {
    return (t.tindakan ?? '').split('\n').filter(Boolean);
}
function daftarPembina(t) {
    return (t.pembina ?? '').split(',').map((x) => x.trim()).filter(Boolean);
}

function loncat(id) {
    const el = document.getElementById('bt-' + id);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    aktif.value = id;
}

let obs = null;
function pasangObserver() {
    obs?.disconnect();
    obs = new IntersectionObserver((entries) => {
        const tampak = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
        if (tampak) aktif.value = tampak.target.id.replace('bt-', '');
    }, { rootMargin: '-90px 0px -65% 0px' });
    document.querySelectorAll('[data-bt]').forEach((el) => obs.observe(el));
}
onMounted(pasangObserver);
onBeforeUnmount(() => obs?.disconnect());

const sheet = ref(false);
function ke(x) { if (x === 'atas') window.scrollTo({ top: 0, behavior: 'smooth' }); document.querySelector('main')?.scrollTo?.({ top: 0, behavior: 'smooth' }); }

watch(q, async () => { await nextTick(); pasangObserver(); });
</script>

<template>
    <AppLayout title="Buku Tata Tertib">
        <div class="mx-auto max-w-7xl p-4 md:p-6">
            <!-- Hero -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary-900 via-primary-800 to-primary-600 p-6 text-white shadow-lg md:p-10">
                <div class="pointer-events-none absolute -right-10 -top-10 h-56 w-56 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-16 right-24 h-44 w-44 rounded-full bg-white/5"></div>
                <div class="relative max-w-3xl">
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide"><MaterialIcon name="menu_book" class="text-base" /> SMA Negeri 1 Turen &middot; Berlaku {{ berlaku }}</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight md:text-5xl">Buku Tata Tertib Siswa</h1>
                    <p class="mt-2 text-sm text-white/80 md:text-base">Pedoman sikap, kedisiplinan, skor pelanggaran, dan tahapan pembinaan. Cari aturan yang Anda butuhkan, atau buka per bab.</p>
                    <div class="relative mt-5 max-w-xl">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="q" type="search" placeholder="Cari aturan, mis. rambut, terlambat, gawai, skorsing" class="w-full rounded-2xl border-0 bg-white py-3 pl-11 pr-4 text-sm text-neutral-900 shadow-md placeholder:text-neutral-400 focus:ring-2 focus:ring-white/60" />
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-white/15 px-3 py-1.5">{{ pelanggaran.length }} jenis pelanggaran</span>
                        <span class="rounded-full bg-white/15 px-3 py-1.5">{{ tingkatSp.length }} tahap pembinaan</span>
                        <a :href="unduhUrl" download class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1.5 text-primary-900 hover:bg-primary-50"><MaterialIcon name="picture_as_pdf" class="text-base" /> Unduh buku (PDF)</a>
                    </div>
                </div>
            </section>

            <!-- Daftar isi mobile: kartu dua kolom -->
            <section class="mt-5 lg:hidden">
                <h2 class="mb-2.5 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-neutral-500"><MaterialIcon name="list" class="text-lg" /> Daftar isi</h2>
                <div class="grid grid-cols-2 gap-2.5">
                    <button v-for="d in DAFTAR" :key="d.id" type="button" class="flex items-center gap-2.5 rounded-2xl border border-neutral-200 bg-white p-3 text-left shadow-sm active:scale-[0.98]" @click="loncat(d.id)">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-900 text-base font-extrabold text-white">{{ d.huruf }}</span>
                        <span class="text-[13px] font-semibold leading-tight text-neutral-800">{{ d.label }}</span>
                    </button>
                </div>
                <p v-if="!DAFTAR.length" class="text-sm text-neutral-400">Tidak ada bagian yang cocok.</p>
            </section>

            <!-- Tombol melayang: daftar isi + ke atas (mobile) -->
            <div class="fixed bottom-24 right-4 z-40 flex flex-col items-end gap-2 lg:hidden">
                <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-primary-900 shadow-lg ring-1 ring-neutral-200" aria-label="Ke atas" @click="ke('atas')"><MaterialIcon name="keyboard_arrow_up" /></button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full bg-primary-900 px-4 py-3 text-sm font-semibold text-white shadow-lg" @click="sheet = true"><MaterialIcon name="format_list_bulleted" class="text-lg" /> Daftar isi</button>
            </div>
            <div v-if="sheet" class="fixed inset-0 z-50 flex items-end bg-black/40 lg:hidden" @click.self="sheet = false">
                <div class="max-h-[80vh] w-full overflow-y-auto rounded-t-3xl bg-white p-4 pb-8 shadow-2xl">
                    <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-neutral-200"></div>
                    <p class="mb-2 px-1 text-sm font-bold text-neutral-900">Daftar isi</p>
                    <button v-for="d in DAFTAR" :key="d.id" type="button" class="flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-left text-sm" :class="aktif === d.id ? 'bg-primary-50 font-semibold text-primary-900' : 'text-neutral-700'" @click="sheet = false; loncat(d.id)">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold" :class="aktif === d.id ? 'bg-primary-900 text-white' : 'bg-neutral-100 text-neutral-500'">{{ d.huruf }}</span>{{ d.label }}
                    </button>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
                <!-- Daftar isi desktop -->
                <aside class="hidden lg:block">
                    <div class="sticky top-4 max-h-[calc(100vh-2rem)] overflow-y-auto rounded-2xl border border-neutral-200 bg-white p-3 shadow-sm">
                        <p class="px-2 pb-2 text-xs font-bold uppercase tracking-wider text-neutral-400">Daftar isi</p>
                        <button v-for="d in DAFTAR" :key="d.id" type="button" class="flex w-full items-center gap-2.5 rounded-xl px-2 py-2 text-left text-sm transition" :class="aktif === d.id ? 'bg-primary-50 font-semibold text-primary-900' : 'text-neutral-600 hover:bg-neutral-50'" @click="loncat(d.id)">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-bold" :class="aktif === d.id ? 'bg-primary-900 text-white' : 'bg-neutral-100 text-neutral-500'">{{ d.huruf || '*' }}</span>
                            <span class="leading-snug">{{ d.label }}</span>
                        </button>
                    </div>
                </aside>

                <main class="min-w-0 space-y-6">
                    <div v-if="kunci && !DAFTAR.length" class="card p-10 text-center">
                        <MaterialIcon name="search_off" class="text-4xl text-neutral-300" />
                        <p class="mt-2 font-semibold text-neutral-700">Tidak ada aturan yang cocok dengan "{{ q }}"</p>
                        <p class="text-sm text-neutral-500">Coba kata kunci lain, misalnya "seragam" atau "parkir".</p>
                    </div>

                    <!-- Bab teks -->
                    <section v-for="b in babTampil" :id="'bt-' + b.id" :key="b.id" data-bt class="card scroll-mt-20 overflow-hidden">
                        <header class="flex items-center gap-3 border-b border-neutral-100 bg-neutral-50/70 px-5 py-4 md:px-7">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-900 text-lg font-extrabold text-white">{{ b.huruf }}</span>
                            <h2 class="text-lg font-bold leading-snug text-neutral-900 md:text-xl">{{ b.judul }}</h2>
                            <MaterialIcon :name="b.ikon" class="ml-auto hidden text-2xl text-primary-200 sm:block" />
                        </header>
                        <div class="space-y-4 px-5 py-5 text-[15px] leading-relaxed text-neutral-700 md:px-7">
                            <BukuBlok :blok="b.blok" />
                        </div>
                    </section>

                    <!-- O. Skoring -->
                    <section v-if="tampilSkor" id="bt-skor" data-bt class="card scroll-mt-20 overflow-hidden">
                        <header class="flex items-center gap-3 border-b border-neutral-100 bg-neutral-50/70 px-5 py-4 md:px-7">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-600 text-lg font-extrabold text-white">O</span>
                            <div><h2 class="text-lg font-bold text-neutral-900 md:text-xl">Pedoman Skoring Pelanggaran</h2><p class="text-xs text-neutral-500">Skor ditambahkan setiap kali melanggar. Total skor menentukan tahapan pembinaan.</p></div>
                        </header>
                        <div class="space-y-4 px-5 py-5 md:px-7">
                            <div class="flex gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
                                <MaterialIcon name="lightbulb" class="mt-0.5 shrink-0 text-lg" />
                                <p>Kelompok A langsung dikenai skor. Untuk Kelompok B dan C, pelanggaran yang sama dibina dulu sampai 3 kali sebelum skornya dihitung. Skor A no. 1-8 berarti langsung dikembalikan ke orang tua/wali.</p>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button v-for="(k, kk) in KELOMPOK" :key="kk" type="button" class="rounded-xl border px-2 py-3 text-center transition" :class="kelompok === kk ? 'border-primary-900 bg-primary-900 text-white shadow' : 'border-neutral-200 bg-white text-neutral-700 hover:border-primary-300'" @click="kelompok = kk">
                                    <MaterialIcon :name="k.ikon" class="text-2xl" />
                                    <p class="text-xs font-bold md:text-sm">{{ k.nama }}</p>
                                    <p class="text-[11px] opacity-80 md:text-xs">{{ k.arti }} &middot; {{ pelanggaranKelompok[kk].length }}</p>
                                </button>
                            </div>
                            <ul class="divide-y divide-neutral-100 overflow-hidden rounded-xl border border-neutral-200">
                                <li v-for="p in pelanggaranKelompok[kelompok]" :key="p.kode" class="flex items-start gap-3 px-3 py-3 md:px-4">
                                    <span class="w-7 shrink-0 pt-0.5 text-right text-xs font-bold text-neutral-400">{{ p.no_urut }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm leading-snug text-neutral-800">{{ p.nama }}</p>
                                        <p v-if="p.langsung_dikembalikan" class="mt-1 inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-bold text-red-700"><MaterialIcon name="report" class="text-sm" /> Langsung dikembalikan ke orang tua</p>
                                    </div>
                                    <span class="shrink-0 rounded-lg px-2.5 py-1 text-sm font-extrabold tabular-nums" :class="warnaSkor(p.poin)">{{ p.poin }}</span>
                                </li>
                                <li v-if="!pelanggaranKelompok[kelompok].length" class="px-4 py-8 text-center text-sm text-neutral-400">Tidak ada pelanggaran yang cocok di kelompok ini.</li>
                            </ul>
                            <p v-if="kunci && jumlahCocok" class="text-xs text-neutral-500">{{ jumlahCocok }} pelanggaran cocok dengan pencarian (A {{ pelanggaranKelompok.A.length }}, B {{ pelanggaranKelompok.B.length }}, C {{ pelanggaranKelompok.C.length }}).</p>
                        </div>
                    </section>

                    <!-- P. Tahapan -->
                    <section v-if="tampilTahapan" id="bt-tahapan" data-bt class="card scroll-mt-20 overflow-hidden">
                        <header class="flex items-center gap-3 border-b border-neutral-100 bg-neutral-50/70 px-5 py-4 md:px-7">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-900 text-lg font-extrabold text-white">P</span>
                            <div><h2 class="text-lg font-bold text-neutral-900 md:text-xl">Tahapan Pembinaan dan Sanksi</h2><p class="text-xs text-neutral-500">Berdasarkan total skor pelanggaran dalam satu semester.</p></div>
                        </header>
                        <div class="space-y-3 px-5 py-5 md:px-7">
                            <div class="rounded-xl border-l-4 border-emerald-400 bg-emerald-50/60 p-4">
                                <div class="flex flex-wrap items-center gap-2"><span class="text-lg font-extrabold text-neutral-900">Peringatan</span><span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">Skor 0 - 20</span></div>
                                <p class="mt-1 text-xs text-neutral-500">Pembina: Petugas Tatib</p>
                                <p class="mt-1 text-sm text-neutral-700">Peringatan lisan dan tertulis.</p>
                            </div>
                            <div v-for="(t, i) in tingkatSp" :key="t.nama" class="rounded-xl border-l-4 bg-neutral-50 p-4" :class="WARNA_SP[Math.min(i, WARNA_SP.length - 1)]">
                                <div class="flex flex-wrap items-center gap-2"><span class="text-lg font-extrabold text-neutral-900">{{ t.nama }}</span><span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-neutral-700 shadow-sm">Skor {{ rentang(t) }}</span></div>
                                <div v-if="daftarPembina(t).length" class="mt-2 flex flex-wrap gap-1.5"><span v-for="n in daftarPembina(t)" :key="n" class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-neutral-600 ring-1 ring-neutral-200">{{ n }}</span></div>
                                <ul class="mt-2 space-y-1 text-sm text-neutral-800">
                                    <li v-for="(l, k) in barisTindakan(t)" :key="k" class="flex gap-2"><MaterialIcon name="check_circle" class="mt-0.5 shrink-0 text-base text-primary-600" /><span>{{ l }}</span></li>
                                </ul>
                            </div>
                            <div class="rounded-xl bg-red-50 p-4 text-sm text-red-900">
                                <p class="font-bold">Pelanggaran Kelompok A no. 1 s.d. 8</p>
                                <p class="mt-0.5">Pembina: Orang Tua, Kepala Sekolah. Sanksi: dikembalikan ke orang tua/wali.</p>
                            </div>
                            <div class="pt-2">
                                <h3 class="text-sm font-bold uppercase tracking-wide text-primary-800">Catatan penting</h3>
                                <ol class="mt-2 space-y-2 text-sm leading-relaxed text-neutral-700">
                                    <li v-for="(c, n) in catatan" :key="n" class="flex gap-3"><span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-[11px] font-bold text-neutral-500">{{ n + 1 }}</span><span>{{ c }}</span></li>
                                </ol>
                            </div>
                        </div>
                    </section>

                </main>
            </div>
        </div>
    </AppLayout>
</template>
