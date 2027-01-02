<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import BukuBlok from '@/Components/Portal/BukuBlok.vue';
import { blokKeTeks, teksKeBlok } from '@/utils/bukuMarkup';

const props = defineProps({ bab: Array, catatan: Object, berlaku: String });

// 'catatan' = catatan tahapan, selain itu id bab
const pilih = ref(props.bab[0]?.id ?? 'catatan');
const item = computed(() => (pilih.value === 'catatan' ? props.catatan : props.bab.find((b) => b.id === pilih.value)));

const form = useForm({ huruf: '', judul: '', ikon: '', blok: [] });
const teks = ref('');

function muat() {
    const it = item.value;
    if (!it) return;
    form.huruf = it.huruf ?? '';
    form.judul = it.judul;
    form.ikon = it.ikon ?? '';
    teks.value = blokKeTeks(it.blok);
    form.clearErrors();
}
watch([pilih, () => props.bab, () => props.catatan], muat, { immediate: true });

const blokPratinjau = computed(() => teksKeBlok(teks.value));
const berubah = computed(() => {
    const it = item.value;
    if (!it) return false;
    return form.judul !== it.judul || (form.huruf || '') !== (it.huruf || '') || (form.ikon || '') !== (it.ikon || '') || teks.value !== blokKeTeks(it.blok);
});

function simpan() {
    const id = item.value.id;
    form.blok = blokPratinjau.value;
    form.put(route('admin.buku-tatib.update', id), { preserveScroll: true, preserveState: true });
}

const tambah = useForm({ huruf: '', judul: '' });
const bukaTambah = ref(false);
function kirimTambah() {
    tambah.post(route('admin.buku-tatib.store'), {
        preserveScroll: true,
        onSuccess: () => { tambah.reset(); bukaTambah.value = false; pilih.value = props.bab[props.bab.length - 1]?.id; },
    });
}
function hapus() {
    if (!confirm(`Hapus bab "${item.value.judul}"? Isinya hilang dan tidak bisa dikembalikan.`)) return;
    const id = item.value.id;
    pilih.value = props.bab.find((b) => b.id !== id)?.id ?? 'catatan';
    router.delete(route('admin.buku-tatib.destroy', id), { preserveScroll: true });
}
function pindah(id, arah) {
    router.post(route('admin.buku-tatib.pindah', id), { arah }, { preserveScroll: true, preserveState: true });
}

const fBerlaku = useForm({ berlaku: props.berlaku });
function simpanBerlaku() { fBerlaku.put(route('admin.buku-tatib.berlaku'), { preserveScroll: true }); }

const panduan = [
    ['## Teks', 'subjudul'],
    ['Teks biasa', 'paragraf'],
    ['!! Teks', 'kotak informasi'],
    ['1. Teks', 'daftar bernomor (nomor otomatis)'],
    ['   - Teks', 'anak butir (diawali spasi, di bawah butir bernomor)'],
    ['- Teks', 'daftar poin'],
    ['[] Teks', 'label kecil'],
    ['| Kolom A | Kolom B |', 'tabel (baris pertama = judul kolom)'],
];
</script>

<template>
    <AppLayout title="Edit Buku Tata Tertib">
        <div class="mx-auto max-w-7xl p-4 md:p-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900">Edit Buku Tata Tertib</h1>
                    <p class="text-sm text-neutral-500">Isi bab A-N yang dibaca siswa dan orang tua. Skor pelanggaran dan tahapan SP diatur di menu Aturan Poin (Tatib).</p>
                </div>
                <form class="flex items-end gap-2" @submit.prevent="simpanBerlaku">
                    <label class="text-xs font-semibold text-neutral-500">Berlaku sejak
                        <input v-model="fBerlaku.berlaku" class="input-field mt-1 w-44" placeholder="1 Juli 2026" />
                    </label>
                    <button class="btn-secondary" :disabled="fBerlaku.processing || fBerlaku.berlaku === berlaku">Simpan</button>
                </form>
            </div>

            <div class="grid gap-4 lg:grid-cols-[280px_1fr]">
                <!-- Daftar bab -->
                <aside class="card h-fit p-2">
                    <ul class="space-y-0.5">
                        <li v-for="(b, i) in bab" :key="b.id" class="flex items-center gap-1 rounded-xl" :class="pilih === b.id ? 'bg-primary-50' : 'hover:bg-neutral-50'">
                            <button type="button" class="flex min-w-0 flex-1 items-center gap-2.5 px-2 py-2 text-left text-sm" :class="pilih === b.id ? 'font-semibold text-primary-900' : 'text-neutral-700'" @click="pilih = b.id">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-neutral-100 text-xs font-bold text-neutral-600">{{ b.huruf || '*' }}</span>
                                <span class="truncate">{{ b.judul }}</span>
                            </button>
                            <button type="button" class="btn-icon" :disabled="i === 0" title="Naik" @click="pindah(b.id, 'naik')"><MaterialIcon name="keyboard_arrow_up" class="text-lg" /></button>
                            <button type="button" class="btn-icon" :disabled="i === bab.length - 1" title="Turun" @click="pindah(b.id, 'turun')"><MaterialIcon name="keyboard_arrow_down" class="text-lg" /></button>
                        </li>
                    </ul>
                    <button v-if="catatan" type="button" class="mt-1 flex w-full items-center gap-2.5 rounded-xl px-2 py-2 text-left text-sm" :class="pilih === 'catatan' ? 'bg-primary-50 font-semibold text-primary-900' : 'text-neutral-700 hover:bg-neutral-50'" @click="pilih = 'catatan'">
                        <MaterialIcon name="sticky_note_2" class="text-lg" /> Catatan penting tahapan
                    </button>
                    <div class="mt-2 border-t border-neutral-100 pt-2">
                        <button v-if="!bukaTambah" type="button" class="btn-ghost w-full" @click="bukaTambah = true"><MaterialIcon name="add" /> Tambah bab</button>
                        <form v-else class="space-y-2 p-1" @submit.prevent="kirimTambah">
                            <input v-model="tambah.huruf" class="input-field" placeholder="Huruf (mis. Q)" maxlength="5" />
                            <input v-model="tambah.judul" class="input-field" placeholder="Judul bab" required />
                            <p v-if="tambah.errors.judul" class="text-xs text-red-600">{{ tambah.errors.judul }}</p>
                            <div class="flex gap-2"><button class="btn-primary flex-1" :disabled="tambah.processing">Tambah</button><button type="button" class="btn-secondary" @click="bukaTambah = false">Batal</button></div>
                        </form>
                    </div>
                </aside>

                <!-- Editor -->
                <section v-if="item" class="min-w-0 space-y-4">
                    <div class="card space-y-4 p-4 md:p-5">
                        <div class="grid gap-3 sm:grid-cols-[90px_1fr_180px]">
                            <label v-if="pilih !== 'catatan'" class="text-xs font-semibold text-neutral-500">Huruf<input v-model="form.huruf" class="input-field mt-1" maxlength="5" /></label>
                            <label class="text-xs font-semibold text-neutral-500" :class="pilih === 'catatan' ? 'sm:col-span-2' : ''">Judul<input v-model="form.judul" class="input-field mt-1" /></label>
                            <label v-if="pilih !== 'catatan'" class="text-xs font-semibold text-neutral-500">Ikon<input v-model="form.ikon" class="input-field mt-1" placeholder="mis. gavel" /></label>
                        </div>
                        <p v-if="form.errors.judul || form.errors.ikon" class="text-xs text-red-600">{{ form.errors.judul || form.errors.ikon }}</p>

                        <div class="grid gap-4 xl:grid-cols-2">
                            <div>
                                <p class="mb-1 text-xs font-semibold text-neutral-500">Isi</p>
                                <textarea v-model="teks" rows="22" class="input-field w-full font-mono text-[13px] leading-relaxed" spellcheck="false"></textarea>
                                <details class="mt-2 rounded-xl bg-neutral-50 p-3 text-xs text-neutral-600">
                                    <summary class="cursor-pointer font-semibold">Cara menulis</summary>
                                    <table class="mt-2 w-full">
                                        <tr v-for="r in panduan" :key="r[0]"><td class="w-1/2 whitespace-pre py-0.5 pr-2 font-mono text-neutral-800">{{ r[0] }}</td><td>{{ r[1] }}</td></tr>
                                    </table>
                                    <p class="mt-2">Satu baris = satu unsur. Baris kosong diabaikan. Untuk Catatan penting, tulis butir bernomor saja.</p>
                                </details>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold text-neutral-500">Pratinjau (seperti tampilan siswa)</p>
                                <div class="max-h-[34rem] overflow-y-auto rounded-xl border border-neutral-200 bg-white p-4 text-[15px] leading-relaxed text-neutral-700">
                                    <BukuBlok :blok="blokPratinjau" />
                                    <p v-if="!blokPratinjau.length" class="text-sm text-neutral-400">Belum ada isi.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-100 pt-3">
                            <button v-if="pilih !== 'catatan'" type="button" class="btn-ghost text-red-600" @click="hapus"><MaterialIcon name="delete" /> Hapus bab</button><span v-else></span>
                            <div class="flex items-center gap-2">
                                <span v-if="berubah" class="text-xs text-amber-600">Belum disimpan</span>
                                <button type="button" class="btn-secondary" :disabled="!berubah" @click="muat">Batalkan</button>
                                <button type="button" class="btn-primary" :disabled="form.processing || !berubah" @click="simpan">Simpan</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
