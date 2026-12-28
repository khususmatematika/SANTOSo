<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    mataPelajaran: Object,
    tujuanPembelajarans: Array,
    isKoordinator: Boolean,
    tahunAjaranAktif: Object,
});

const editing = ref(null);

const form = useForm({
    tingkat: '10',
    kelas_type: 'reguler',
    semester: 'ganjil',
    deskripsi: '',
});

const fasePreview = computed(() => {
    if (form.tingkat === '10') return 'Fase E';
    return form.kelas_type === 'pilihan' ? 'Fase F+' : 'Fase F';
});

function resetForm() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.tingkat = '10';
    form.kelas_type = 'reguler';
    form.semester = 'ganjil';
    form.deskripsi = '';
}

function mulaiEdit(tp) {
    editing.value = tp;
    form.clearErrors();
    form.tingkat = tp.tingkat;
    form.kelas_type = tp.kelas_type;
    form.semester = tp.semester;
    form.deskripsi = tp.deskripsi;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submit() {
    if (editing.value) {
        form.put(route('guru.tujuan-pembelajaran.update', [props.mataPelajaran.id, editing.value.id]), {
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('guru.tujuan-pembelajaran.store', props.mataPelajaran.id), {
            onSuccess: () => resetForm(),
        });
    }
}

function hapus(tp) {
    if (!confirm('Hapus Tujuan Pembelajaran ini?')) return;
    router.delete(route('guru.tujuan-pembelajaran.destroy', [props.mataPelajaran.id, tp.id]), {
        onSuccess: () => {
            if (editing.value?.id === tp.id) resetForm();
        },
    });
}

const pencarian = ref('');
const tpTersaring = computed(() => {
    if (!pencarian.value.trim()) return props.tujuanPembelajarans;
    const kata = pencarian.value.toLowerCase();
    return props.tujuanPembelajarans.filter((tp) => tp.deskripsi.toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Tujuan Pembelajaran">
        <div class="p-4 md:p-6">
            <nav class="mb-2 flex items-center gap-2 text-sm text-neutral-500">
                <Link :href="route('guru.tujuan-pembelajaran.index')" class="flex items-center gap-1 hover:text-primary-700">
                    <MaterialIcon name="home" class="text-base" />
                    Tujuan Pembelajaran
                </Link>
                <MaterialIcon name="chevron_right" class="text-base text-neutral-300" />
                <span class="font-medium text-primary-900">{{ mataPelajaran.nama }}</span>
            </nav>

            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Tujuan Pembelajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">Mata Pelajaran: {{ mataPelajaran.nama }} · Tahun Ajaran {{ tahunAjaranAktif?.nama ?? '-' }}</p>
                </div>
                <div class="flex items-center gap-2 rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2">
                    <MaterialIcon :name="isKoordinator ? 'shield_person' : 'visibility'" :class="isKoordinator ? 'text-warning' : 'text-neutral-400'" />
                    <span class="text-sm font-medium text-neutral-700">Role: {{ isKoordinator ? 'Koordinator Mapel' : 'Lihat Saja' }}</span>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <div v-if="isKoordinator" class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white p-6 shadow-card lg:col-span-4">
                    <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-primary-100 opacity-40 blur-2xl"></div>

                    <div class="relative z-10 mb-6 flex items-center gap-2">
                        <MaterialIcon :name="editing ? 'edit' : 'add_circle'" class="text-primary-700" />
                        <h2 class="text-lg font-semibold text-neutral-900">{{ editing ? 'Edit Tujuan Pembelajaran' : 'Input TP Baru' }}</h2>
                    </div>

                    <div class="relative z-10 space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Tingkat Kelas</label>
                            <select v-model="form.tingkat" class="input-field">
                                <option value="10">Kelas 10</option>
                                <option value="11">Kelas 11</option>
                                <option value="12">Kelas 12</option>
                            </select>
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
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Fase (otomatis)</label>
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2 text-sm font-medium text-neutral-500">
                                {{ fasePreview }}
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Semester</label>
                            <select v-model="form.semester" class="input-field">
                                <option value="ganjil">Ganjil</option>
                                <option value="genap">Genap</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-neutral-700">Deskripsi Tujuan Pembelajaran</label>
                            <textarea
                                v-model="form.deskripsi"
                                rows="4"
                                placeholder="Misal: Menyelesaikan operasi aritmetika pada bilangan bulat dengan tepat..."
                                class="input-field resize-none"
                            />
                            <p class="mt-1 text-xs text-neutral-400">Mulai langsung dengan Kata Kerja Operasional (KKO) yang terukur, tanpa awalan "Peserta didik" (contoh: Menganalisis, Menjelaskan, Menyusun).</p>
                            <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-red-600">{{ form.errors.deskripsi }}</p>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button v-if="editing" @click="resetForm" class="btn-secondary flex-1">Batal</button>
                            <button @click="submit" :disabled="form.processing" class="btn-primary flex flex-1 items-center justify-center gap-2">
                                <MaterialIcon name="save" class="text-base" />
                                {{ editing ? 'Simpan Perubahan' : 'Simpan Tujuan Pembelajaran' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex h-full flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card" :class="isKoordinator ? 'lg:col-span-8' : 'lg:col-span-12'">
                    <div class="flex flex-col gap-4 border-b border-neutral-200 bg-neutral-50/50 p-6 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2">
                            <MaterialIcon name="list_alt" class="text-primary-700" />
                            <h2 class="text-lg font-semibold text-neutral-900">Daftar Tujuan Pembelajaran</h2>
                        </div>
                        <div class="relative w-full sm:w-64">
                            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                            <input v-model="pencarian" type="text" placeholder="Cari TP..." class="input-field rounded-full pl-10" />
                        </div>
                    </div>

                    <div class="hidden flex-1 overflow-x-auto md:block">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-neutral-200 bg-neutral-50">
                                    <th class="w-14 py-3 pl-6 pr-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">No</th>
                                    <th class="w-24 px-3 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kelas</th>
                                    <th class="w-20 px-3 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Fase</th>
                                    <th class="w-20 px-3 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Smt</th>
                                    <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Deskripsi TP</th>
                                    <th v-if="isKoordinator" class="w-28 px-3 py-3 pr-6 text-center text-xs font-semibold uppercase tracking-wide text-neutral-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="(tp, index) in tpTersaring" :key="tp.id" class="group transition-colors hover:bg-neutral-50">
                                    <td class="py-3 pl-6 pr-3 text-neutral-500">{{ index + 1 }}</td>
                                    <td class="px-3 py-3">
                                        <span class="rounded bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">Kls {{ tp.tingkat }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-neutral-600">{{ tp.fase }}</td>
                                    <td class="px-3 py-3 capitalize text-neutral-600">{{ tp.semester }}</td>
                                    <td class="px-3 py-4 leading-relaxed text-neutral-800">{{ tp.deskripsi }}</td>
                                    <td v-if="isKoordinator" class="px-3 py-3 pr-6 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <button @click="mulaiEdit(tp)" class="btn-icon btn-icon-primary" title="Edit">
                                                <MaterialIcon name="edit" class="text-lg" />
                                            </button>
                                            <button @click="hapus(tp)" class="btn-icon btn-icon-danger" title="Hapus">
                                                <MaterialIcon name="delete" class="text-lg" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="tpTersaring.length === 0">
                                    <td :colspan="isKoordinator ? 6 : 5" class="px-4 py-8 text-center text-neutral-400">
                                        {{ pencarian ? 'Tidak ada TP yang cocok dengan pencarian.' : 'Belum ada Tujuan Pembelajaran.' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-1 flex-col gap-3 bg-neutral-50 p-4 md:hidden">
                        <div v-for="(tp, index) in tpTersaring" :key="tp.id" class="rounded-lg border border-neutral-200 bg-white p-4 shadow-sm">
                            <div class="mb-2 flex items-start justify-between">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">Kelas {{ tp.tingkat }}</span>
                                    <span class="rounded bg-neutral-100 px-2 py-0.5 text-xs font-medium capitalize text-neutral-600">Smt {{ tp.semester }}</span>
                                    <span class="rounded bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600">{{ tp.fase }}</span>
                                </div>
                                <span class="text-xs font-medium text-neutral-400">#{{ index + 1 }}</span>
                            </div>
                            <p class="mb-3 text-sm leading-snug text-neutral-800">{{ tp.deskripsi }}</p>
                            <div v-if="isKoordinator" class="flex justify-end gap-2 border-t border-neutral-100 pt-3">
                                <button @click="mulaiEdit(tp)" class="flex h-10 w-10 items-center justify-center rounded-md bg-primary-50 text-primary-700" aria-label="Edit TP">
                                    <MaterialIcon name="edit" class="text-lg" />
                                </button>
                                <button @click="hapus(tp)" class="flex h-10 w-10 items-center justify-center rounded-md bg-red-50 text-danger" aria-label="Hapus TP">
                                    <MaterialIcon name="delete" class="text-lg" />
                                </button>
                            </div>
                        </div>

                        <p v-if="tpTersaring.length === 0" class="py-6 text-center text-sm text-neutral-400">
                            {{ pencarian ? 'Tidak ada TP yang cocok dengan pencarian.' : 'Belum ada Tujuan Pembelajaran.' }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between border-t border-neutral-200 bg-white p-4 text-sm text-neutral-500">
                        <span>Menampilkan {{ tpTersaring.length }} TP</span>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
