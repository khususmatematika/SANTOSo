<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    materi: Array,
    jumlahModul: Number,
    tahunAjaranAktif: Object,
});

const form = useForm({
    materi_pembelajaran_id: '',
    catatan: '',
    berkas: null,
});

const input = ref(null);
const formEl = ref(null);
const filter = ref('semua');
const namaBerkas = computed(() => form.berkas?.name ?? '');
const terpilih = computed(() => props.materi.find((m) => m.id === form.materi_pembelajaran_id));

function kelompokkan(daftar) {
    const peta = new Map();
    daftar.forEach((m) => {
            const k = `${m.mapel} - Kelas ${m.tingkat}`;
            if (!peta.has(k)) peta.set(k, []);
            peta.get(k).push(m);
        });
    return [...peta.entries()];
}

const opsiSelect = computed(() => kelompokkan(props.materi));
const kelompok = computed(() => kelompokkan(props.materi.filter((m) => filter.value === 'semua' || (filter.value === 'sudah' ? m.modul : !m.modul))));

function pilihBerkas(e) {
    form.berkas = e.target.files[0] ?? null;
}

function pilihMateri(m) {
    form.materi_pembelajaran_id = m.id;
    formEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function unggah() {
    form.post(route('guru.modul-ajar.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            if (input.value) input.value.value = '';
        },
    });
}

function hapus(m) {
    if (!confirm(`Hapus LKPD untuk materi "${m.judul}"?`)) return;
    router.delete(route('guru.modul-ajar.destroy', m.modul.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="LKPD">
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">LKPD</h1>
                <p class="mt-1 text-sm text-neutral-500">Pilih materi lalu unggah LKPD-nya. LKPD tampil untuk seluruh siswa pada tingkat dan fase yang sama dengan materi (bukan hanya kelas yang Anda ajar). Format PDF, DOC, DOCX, ODT, PPT, PPTX (maks. 15 MB).</p>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <form ref="formEl" class="card scroll-mt-4 space-y-4 p-5 lg:sticky lg:top-4 lg:col-span-4" @submit.prevent="unggah">
                    <div class="flex items-center gap-2">
                        <MaterialIcon name="upload_file" class="text-primary-700" />
                        <h2 class="text-lg font-semibold text-neutral-900">Unggah LKPD</h2>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Materi</label>
                        <select v-model="form.materi_pembelajaran_id" class="input-field">
                            <option value="" disabled>Pilih materi...</option>
                            <optgroup v-for="[nama, items] in opsiSelect" :key="nama" :label="nama">
                                <option v-for="m in items" :key="m.id" :value="m.id">{{ m.urutan }}. {{ m.judul.length > 70 ? m.judul.slice(0, 70) + '...' : m.judul }}{{ m.modul ? ' (sudah ada)' : '' }}</option>
                            </optgroup>
                        </select>
                        <p v-if="form.errors.materi_pembelajaran_id" class="mt-1 text-xs text-danger">{{ form.errors.materi_pembelajaran_id }}</p>
                        <p v-if="terpilih?.modul" class="mt-1 text-xs text-amber-600">Materi ini sudah punya LKPD. Mengunggah akan menggantinya.</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Catatan untuk siswa (opsional)</label>
                        <textarea v-model="form.catatan" rows="2" maxlength="500" class="input-field resize-none" placeholder="Mis. Baca bab 1 sebelum pertemuan berikutnya"></textarea>
                    </div>

                    <div>
                        <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 border-dashed border-neutral-300 px-4 py-5 text-center text-sm text-neutral-500 transition hover:border-primary-700 hover:bg-primary-50">
                            <MaterialIcon name="cloud_upload" class="text-3xl text-primary-700" />
                            <span v-if="namaBerkas" class="break-all font-medium text-neutral-800">{{ namaBerkas }}</span>
                            <span v-else>Klik untuk memilih berkas</span>
                            <input ref="input" type="file" class="sr-only" accept=".pdf,.doc,.docx,.odt,.ppt,.pptx" @change="pilihBerkas" />
                        </label>
                        <p v-if="form.errors.berkas" class="mt-1 text-xs text-danger">{{ form.errors.berkas }}</p>
                    </div>

                    <button type="submit" :disabled="form.processing || !materi.length" class="btn-primary flex w-full items-center justify-center gap-2">
                        <MaterialIcon name="upload" class="text-base" />
                        {{ form.processing ? 'Mengunggah...' : 'Unggah' }}
                    </button>
                </form>

                <div class="space-y-4 lg:col-span-8">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-neutral-900">Daftar Materi <span class="text-sm font-normal text-neutral-400">({{ jumlahModul }} / {{ materi.length }} sudah ada LKPD)</span></h2>
                        <div class="flex gap-1.5">
                            <button v-for="f in [['semua', 'Semua'], ['belum', 'Belum ada'], ['sudah', 'Sudah ada']]" :key="f[0]" type="button" class="rounded-full border px-3 py-1 text-xs font-semibold" :class="filter === f[0] ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600'" @click="filter = f[0]">{{ f[1] }}</button>
                        </div>
                    </div>

                    <div v-if="!materi.length" class="card p-10 text-center text-sm text-neutral-500">
                        Belum ada materi untuk mapel dan tingkat yang Anda ampu. Materi ditulis oleh koordinator mapel di menu Materi Pembelajaran.
                    </div>

                    <section v-for="[nama, items] in kelompok" :key="nama" class="card overflow-hidden">
                        <h3 class="border-b border-neutral-200 bg-neutral-50/60 px-4 py-3 text-sm font-bold text-neutral-800">{{ nama }}</h3>
                        <ul class="divide-y divide-neutral-100">
                            <li v-for="m in items" :key="m.id" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-start">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-neutral-900"><span class="text-neutral-400">{{ m.urutan }}.</span> {{ m.judul }}</p>
                                    <template v-if="m.modul">
                                        <a :href="m.modul.url" target="_blank" rel="noopener" class="mt-1 inline-flex max-w-full items-center gap-1 text-sm text-primary-700 hover:underline">
                                            <MaterialIcon name="download" class="text-base" /> <span class="truncate">{{ m.modul.file_nama }}</span> <span class="shrink-0 text-neutral-400">({{ m.modul.ukuran }})</span>
                                        </a>
                                        <p class="text-xs text-neutral-400">Diperbarui {{ m.modul.diunggah }}<template v-if="m.modul.catatan"> &middot; {{ m.modul.catatan }}</template></p>
                                    </template>
                                    <p v-else class="mt-1 text-xs text-amber-600">Belum ada LKPD</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <button type="button" class="btn-action" @click="pilihMateri(m)"><MaterialIcon name="upload" class="text-base" /> {{ m.modul ? 'Ganti' : 'Unggah' }}</button>
                                    <button v-if="m.modul" type="button" class="btn-icon btn-icon-danger" title="Hapus modul" @click="hapus(m)"><MaterialIcon name="delete" class="text-lg" /></button>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
