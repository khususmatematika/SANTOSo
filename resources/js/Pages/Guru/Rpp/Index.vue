<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    mapel: Array,
    rpp: Array,
    semesterAktif: String,
    tahunAjaranAktif: Object,
});

const form = useForm({
    mata_pelajaran_id: props.mapel.length === 1 ? props.mapel[0].id : '',
    tingkat: '',
    semester: props.semesterAktif,
    judul: '',
    keterangan: '',
    berkas: null,
});

const input = ref(null);
const namaBerkas = computed(() => form.berkas?.name ?? '');

function pilihBerkas(e) {
    form.berkas = e.target.files[0] ?? null;
}

function unggah() {
    form.post(route('guru.rpp.store'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset('judul', 'keterangan', 'berkas', 'tingkat');
            if (input.value) input.value.value = '';
        },
    });
}

function hapus(r) {
    if (!confirm(`Hapus RPP "${r.judul}"?`)) return;
    router.delete(route('guru.rpp.destroy', r.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Rencana Pembelajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Rencana Pembelajaran (RPP)</h1>
                <p class="mt-1 text-sm text-neutral-500">Tahun Ajaran {{ tahunAjaranAktif?.nama ?? '-' }}. Format PDF, DOC, DOCX, ODT, PPT, PPTX (maks. 10 MB).</p>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <form class="card space-y-4 p-5 lg:col-span-4" @submit.prevent="unggah">
                    <div class="flex items-center gap-2">
                        <MaterialIcon name="upload_file" class="text-primary-700" />
                        <h2 class="text-lg font-semibold text-neutral-900">Unggah Rencana Pembelajaran</h2>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Mata pelajaran</label>
                        <select v-model="form.mata_pelajaran_id" class="input-field">
                            <option value="" disabled>Pilih mata pelajaran</option>
                            <option v-for="m in mapel" :key="m.id" :value="m.id">{{ m.nama }}</option>
                        </select>
                        <p v-if="form.errors.mata_pelajaran_id" class="mt-1 text-xs text-danger">{{ form.errors.mata_pelajaran_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Tingkat</label>
                            <select v-model="form.tingkat" class="input-field">
                                <option value="">Semua</option>
                                <option value="10">10</option>
                                <option value="11">11</option>
                                <option value="12">12</option>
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
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Judul</label>
                        <input v-model="form.judul" type="text" class="input-field" placeholder="Mis. Modul Ajar Fungsi Kuadrat" />
                        <p v-if="form.errors.judul" class="mt-1 text-xs text-danger">{{ form.errors.judul }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-neutral-700">Keterangan (opsional)</label>
                        <textarea v-model="form.keterangan" rows="2" class="input-field resize-none"></textarea>
                    </div>

                    <div>
                        <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 border-dashed border-neutral-300 px-4 py-5 text-center text-sm text-neutral-500 transition hover:border-primary-700 hover:bg-primary-50">
                            <MaterialIcon name="cloud_upload" class="text-3xl text-primary-700" />
                            <span v-if="namaBerkas" class="font-medium text-neutral-800">{{ namaBerkas }}</span>
                            <span v-else>Klik untuk memilih berkas</span>
                            <input ref="input" type="file" class="sr-only" accept=".pdf,.doc,.docx,.odt,.ppt,.pptx" @change="pilihBerkas" />
                        </label>
                        <p v-if="form.errors.berkas" class="mt-1 text-xs text-danger">{{ form.errors.berkas }}</p>
                    </div>

                    <button type="submit" :disabled="form.processing" class="btn-primary flex w-full items-center justify-center gap-2">
                        <MaterialIcon name="upload" class="text-base" />
                        {{ form.processing ? 'Mengunggah...' : 'Unggah' }}
                    </button>
                </form>

                <div class="card overflow-hidden lg:col-span-8">
                    <div class="border-b border-neutral-200 bg-neutral-50/50 px-5 py-4">
                        <h2 class="text-lg font-semibold text-neutral-900">Rencana Pembelajaran Saya <span class="text-sm font-normal text-neutral-400">({{ rpp.length }})</span></h2>
                    </div>

                    <ul class="divide-y divide-neutral-100">
                        <li v-for="r in rpp" :key="r.id" class="flex items-start gap-3 p-4">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                                <MaterialIcon name="description" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-neutral-900">{{ r.judul }}</p>
                                <p class="text-xs text-neutral-500">
                                    {{ r.mata_pelajaran }}<template v-if="r.tingkat"> &middot; Kelas {{ r.tingkat }}</template> &middot; Smt {{ r.semester }} &middot; {{ r.diunggah }}
                                </p>
                                <p v-if="r.keterangan" class="mt-1 text-sm text-neutral-600">{{ r.keterangan }}</p>
                                <a :href="r.url" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-sm text-primary-700 hover:underline">
                                    <MaterialIcon name="download" class="text-base" /> {{ r.file_nama }} ({{ r.ukuran }})
                                </a>
                            </div>
                            <button class="btn-icon btn-icon-danger" title="Hapus" @click="hapus(r)">
                                <MaterialIcon name="delete" class="text-lg" />
                            </button>
                        </li>
                        <li v-if="rpp.length === 0" class="p-10 text-center text-sm text-neutral-400">Belum ada RPP yang diunggah.</li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
