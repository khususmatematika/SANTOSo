<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    mataPelajaran: Object,
    materi: Array,
    tujuanLepas: { type: Array, default: () => [] },
    isKoordinator: Boolean,
    tahunAjaranAktif: Object,
});

const editing = ref(null);

const form = useForm({ tingkat: '10', kelas_type: 'reguler', semester: 'ganjil', judul: '' });

function resetForm() {
    editing.value = null;
    form.reset();
    form.clearErrors();
}

function mulaiEdit(m) {
    editing.value = m;
    form.clearErrors();
    form.tingkat = m.tingkat;
    form.kelas_type = m.kelas_type;
    form.semester = m.semester;
    form.judul = m.judul;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submit() {
    const opsi = { onSuccess: () => resetForm(), preserveScroll: true };
    if (editing.value) form.put(route('guru.materi.update', [props.mataPelajaran.id, editing.value.id]), opsi);
    else form.post(route('guru.materi.store', props.mataPelajaran.id), opsi);
}

function hapus(m) {
    const n = m.tujuan.length;
    if (!confirm(n ? `Hapus materi ini? ${n} tujuan pembelajaran di dalamnya tidak ikut terhapus, tetapi menjadi "belum dikaitkan".` : 'Hapus materi ini?')) return;
    router.delete(route('guru.materi.destroy', [props.mataPelajaran.id, m.id]), {
        preserveScroll: true,
        onSuccess: () => {
            if (editing.value?.id === m.id) resetForm();
        },
    });
}

// Tujuan pembelajaran: tambah (per materi), ubah, hapus
const baru = reactive({});
const galat = ref('');
const tpEdit = reactive({ id: null, teks: '' });

function tambahTp(m) {
    const teks = (baru[m.id] ?? '').trim();
    if (!teks) return;
    router.post(route('guru.materi.tujuan.store', [props.mataPelajaran.id, m.id]), { deskripsi: teks }, {
        preserveScroll: true,
        onSuccess: () => (baru[m.id] = ''),
    });
}

function mulaiEditTp(t) {
    tpEdit.id = t.id;
    tpEdit.teks = t.deskripsi;
}

function simpanTp() {
    if (!tpEdit.teks.trim()) return;
    router.put(route('guru.materi.tujuan.update', [props.mataPelajaran.id, tpEdit.id]), { deskripsi: tpEdit.teks }, {
        preserveScroll: true,
        onSuccess: () => (tpEdit.id = null),
    });
}

function hapusTp(t) {
    if (!confirm('Hapus tujuan pembelajaran ini?')) return;
    router.delete(route('guru.materi.tujuan.destroy', [props.mataPelajaran.id, t.id]), { preserveScroll: true });
}

const pilihan = reactive({});

function kaitkan(t) {
    galat.value = '';
    if (!pilihan[t.id]) return;
    router.patch(route('guru.materi.tujuan.kaitkan', [props.mataPelajaran.id, t.id]), { materi_pembelajaran_id: pilihan[t.id] }, {
        preserveScroll: true,
        onError: (e) => (galat.value = e.kaitkan ?? Object.values(e)[0] ?? ''),
    });
}

function materiSejenis(t) {
    return props.materi.filter((m) => m.tingkat === t.tingkat && m.kelas_type === t.kelas_type && m.semester === t.semester);
}

const pencarian = ref('');

const kelompok = computed(() => {
    const kata = pencarian.value.trim().toLowerCase();
    const peta = new Map();
    props.materi
        .filter((m) => !kata || m.judul.toLowerCase().includes(kata) || m.tujuan.some((t) => t.deskripsi.toLowerCase().includes(kata)))
        .forEach((m) => {
            const k = `Kelas ${m.tingkat} ${m.kelas_type === 'pilihan' ? 'Pilihan' : 'Reguler'} - Semester ${m.semester}`;
            if (!peta.has(k)) peta.set(k, []);
            peta.get(k).push(m);
        });
    return [...peta.entries()];
});
</script>

<template>
    <AppLayout title="Materi & Tujuan Pembelajaran">
        <div class="p-4 md:p-6">
            <nav class="mb-2 flex items-center gap-2 text-sm text-neutral-500">
                <Link :href="route('guru.materi.index')" class="flex items-center gap-1 hover:text-primary-700">
                    <MaterialIcon name="home" class="text-base" />
                    Materi & Tujuan
                </Link>
                <MaterialIcon name="chevron_right" class="text-base text-neutral-300" />
                <span class="font-medium text-primary-900">{{ mataPelajaran.nama }}</span>
            </nav>

            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Materi & Tujuan Pembelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ mataPelajaran.nama }} &middot; Tahun Ajaran {{ tahunAjaranAktif?.nama ?? '-' }}. Materi dipilih guru di jurnal; tujuan pembelajaran dipakai untuk nilai. Satu materi dapat memiliki satu atau lebih tujuan.</p>
                </div>
                <div class="flex items-center gap-2 rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2">
                    <MaterialIcon :name="isKoordinator ? 'shield_person' : 'visibility'" :class="isKoordinator ? 'text-warning' : 'text-neutral-400'" />
                    <span class="text-sm font-medium text-neutral-700">{{ isKoordinator ? 'Koordinator Mapel' : 'Lihat Saja' }}</span>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <div v-if="isKoordinator" class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-6 shadow-card lg:sticky lg:top-4 lg:col-span-4">
                    <div class="mb-5 flex items-center gap-2">
                        <MaterialIcon :name="editing ? 'edit' : 'add_circle'" class="text-primary-700" />
                        <h2 class="text-lg font-semibold text-neutral-900">{{ editing ? 'Edit Materi' : 'Tulis Materi Baru' }}</h2>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-neutral-700">Tingkat</label>
                                <select v-model="form.tingkat" class="input-field">
                                    <option value="10">Kelas 10</option>
                                    <option value="11">Kelas 11</option>
                                    <option value="12">Kelas 12</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-neutral-700">Semester</label>
                                <select v-model="form.semester" class="input-field">
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Jenis Kelas</label>
                            <select v-model="form.kelas_type" class="input-field">
                                <option value="reguler">Reguler</option>
                                <option value="pilihan">Pilihan</option>
                            </select>
                            <p v-if="form.errors.kelas_type" class="mt-1 text-xs text-red-600">{{ form.errors.kelas_type }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Materi</label>
                            <textarea v-model="form.judul" rows="3" placeholder="Mis. Sistem Persamaan Linear Tiga Variabel" class="input-field resize-none" />
                            <p class="mt-1 text-xs text-neutral-400">Setelah materi tersimpan, tambahkan tujuan pembelajarannya langsung di kartu materi.</p>
                            <p v-if="form.errors.judul" class="mt-1 text-xs text-red-600">{{ form.errors.judul }}</p>
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button v-if="editing" class="btn-secondary flex-1" @click="resetForm">Batal</button>
                            <button :disabled="form.processing" class="btn-primary flex flex-1 items-center justify-center gap-2" @click="submit">
                                <MaterialIcon name="save" class="text-base" />
                                {{ editing ? 'Simpan Perubahan' : 'Simpan Materi' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-5" :class="isKoordinator ? 'lg:col-span-8' : 'lg:col-span-12'">
                    <div class="relative">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="pencarian" type="text" placeholder="Cari materi atau tujuan pembelajaran..." class="input-field rounded-full bg-white pl-10" />
                    </div>

                    <p v-if="!kelompok.length" class="card py-10 text-center text-sm text-neutral-400">{{ pencarian ? 'Tidak ada yang cocok dengan pencarian.' : 'Belum ada materi.' }}</p>

                    <section v-for="[nama, items] in kelompok" :key="nama" class="space-y-3">
                        <h2 class="px-1 text-sm font-bold uppercase tracking-wide text-primary-900">{{ nama }}</h2>

                        <article v-for="m in items" :key="m.id" class="card overflow-hidden">
                            <div class="flex items-start gap-3 border-b border-neutral-100 bg-neutral-50/60 p-4">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-900 text-xs font-bold text-white">{{ m.urutan }}</span>
                                <p class="min-w-0 flex-1 text-sm font-semibold leading-snug text-neutral-900">{{ m.judul }}</p>
                                <div v-if="isKoordinator" class="flex shrink-0 gap-1">
                                    <button class="btn-icon btn-icon-primary" title="Edit materi" @click="mulaiEdit(m)"><MaterialIcon name="edit" class="text-lg" /></button>
                                    <button class="btn-icon btn-icon-danger" title="Hapus materi" @click="hapus(m)"><MaterialIcon name="delete" class="text-lg" /></button>
                                </div>
                            </div>

                            <div class="space-y-2 p-4">
                                <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                    <MaterialIcon name="target" class="text-base text-primary-700" /> Tujuan Pembelajaran ({{ m.tujuan.length }})
                                </p>

                                <ol v-if="m.tujuan.length" class="space-y-2">
                                    <li v-for="(t, i) in m.tujuan" :key="t.id" class="flex items-start gap-2 text-sm">
                                        <span class="mt-0.5 w-6 shrink-0 text-right text-xs font-semibold text-neutral-400">{{ m.urutan }}.{{ i + 1 }}</span>
                                        <template v-if="tpEdit.id === t.id">
                                            <textarea v-model="tpEdit.teks" rows="2" class="input-field flex-1 resize-none"></textarea>
                                            <div class="flex shrink-0 flex-col gap-1">
                                                <button class="btn-icon btn-icon-primary" title="Simpan" @click="simpanTp"><MaterialIcon name="check" class="text-lg" /></button>
                                                <button class="btn-icon" title="Batal" @click="tpEdit.id = null"><MaterialIcon name="close" class="text-lg" /></button>
                                            </div>
                                        </template>
                                        <template v-else>
                                            <p class="min-w-0 flex-1 leading-relaxed text-neutral-800">{{ t.deskripsi }}</p>
                                            <div v-if="isKoordinator" class="flex shrink-0 gap-0.5">
                                                <button class="btn-icon btn-icon-primary" title="Edit tujuan" @click="mulaiEditTp(t)"><MaterialIcon name="edit" class="text-base" /></button>
                                                <button class="btn-icon btn-icon-danger" title="Hapus tujuan" @click="hapusTp(t)"><MaterialIcon name="delete" class="text-base" /></button>
                                            </div>
                                        </template>
                                    </li>
                                </ol>
                                <p v-else class="text-xs text-amber-600">Belum ada tujuan pembelajaran untuk materi ini.</p>

                                <div v-if="isKoordinator" class="flex gap-2 pt-1">
                                    <input v-model="baru[m.id]" type="text" class="input-field flex-1" placeholder="Tambah tujuan pembelajaran..." @keyup.enter="tambahTp(m)" />
                                    <button class="btn-secondary shrink-0" @click="tambahTp(m)"><MaterialIcon name="add" class="text-lg" /> Tambah</button>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section v-if="tujuanLepas.length" class="card overflow-hidden border-l-4 border-l-amber-500">
                        <div class="bg-amber-50 p-4">
                            <p class="flex items-center gap-2 text-sm font-bold text-amber-900"><MaterialIcon name="link_off" class="text-amber-600" /> Tujuan pembelajaran belum dikaitkan ke materi ({{ tujuanLepas.length }})</p>
                            <p class="mt-1 text-xs text-amber-800">Tujuan lama tetap dipakai untuk nilai. Kaitkan ke materi agar rapi.</p>
                        </div>
                        <ul class="divide-y divide-neutral-100">
                            <li v-for="t in tujuanLepas" :key="t.id" class="space-y-2 p-4 text-sm">
                                <p class="text-xs text-neutral-500">Kelas {{ t.tingkat }} {{ t.kelas_type }} &middot; Smt {{ t.semester }}</p>
                                <p class="leading-relaxed text-neutral-800">{{ t.deskripsi }}</p>
                                <div v-if="isKoordinator" class="flex gap-2">
                                    <select v-model="pilihan[t.id]" class="input-field flex-1">
                                        <option :value="undefined" disabled>Pilih materi...</option>
                                        <option v-for="m in materiSejenis(t)" :key="m.id" :value="m.id">{{ m.urutan }}. {{ m.judul.length > 60 ? m.judul.slice(0, 60) + '...' : m.judul }}</option>
                                    </select>
                                    <button class="btn-secondary shrink-0" :disabled="!pilihan[t.id]" @click="kaitkan(t)">Kaitkan</button>
                                    <button class="btn-icon btn-icon-danger" title="Hapus tujuan" @click="hapusTp(t)"><MaterialIcon name="delete" class="text-lg" /></button>
                                </div>
                                <p v-if="isKoordinator && !materiSejenis(t).length" class="text-xs text-neutral-400">Belum ada materi sejenis; tulis materinya dulu.</p>
                            </li>
                        </ul>
                        <p v-if="galat" class="px-4 pb-3 text-xs text-red-600">{{ galat }}</p>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
