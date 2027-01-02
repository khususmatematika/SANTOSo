<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import FormModal from '@/Components/TahunAjaran/FormModal.vue';

const props = defineProps({
    tahunAjarans: Array,
});

const showModal = ref(false);
const editing = ref(null);

function openCreate() {
    editing.value = null;
    showModal.value = true;
}

function openEdit(ta) {
    editing.value = ta;
    showModal.value = true;
}

function hapus(ta) {
    if (!confirm(`Hapus tahun ajaran "${ta.nama}"?`)) return;
    router.delete(route('admin.tahun-ajaran.destroy', ta.id));
}

const aktivasiForm = useForm({ semester_aktif: 'ganjil' });
const showAktivasiModal = ref(false);
const tahunAjaranDiaktifkan = ref(null);

function openAktivasi(ta) {
    tahunAjaranDiaktifkan.value = ta;
    aktivasiForm.semester_aktif = ta.semester_aktif ?? 'ganjil';
    showAktivasiModal.value = true;
}

function submitAktivasi() {
    aktivasiForm.post(route('admin.tahun-ajaran.aktifkan', tahunAjaranDiaktifkan.value.id), {
        onSuccess: () => (showAktivasiModal.value = false),
    });
}

function gantiSemester(ta, semesterBaru) {
    if (semesterBaru === ta.semester_aktif) return;
    if (!confirm(`Ganti semester tahun ajaran "${ta.nama}" ke ${semesterBaru}? Data nilai semester sebelumnya tidak akan terhapus.`)) return;

    router.post(route('admin.tahun-ajaran.ganti-semester', ta.id), { semester_aktif: semesterBaru }, { preserveScroll: true });
}

function statusBadgeClass(status) {
    return {
        draft: 'bg-neutral-100 text-neutral-600',
        aktif: 'bg-green-100 text-green-700',
        arsip: 'bg-yellow-100 text-yellow-700',
    }[status];
}

const pencarian = ref('');
const tahunAjaranTersaring = computed(() => {
    if (!pencarian.value.trim()) return props.tahunAjarans;
    const kata = pencarian.value.toLowerCase();
    return props.tahunAjarans.filter((t) => t.nama.toLowerCase().includes(kata));
});
</script>

<template>
    <AppLayout title="Tahun Ajaran">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Manajemen Tahun Ajaran</h1>
                    <p class="mt-1 text-sm text-neutral-500">Atur tahun ajaran, aktivasi, dan semester yang sedang berjalan.</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button @click="openCreate" class="btn-primary">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div class="relative w-full sm:max-w-xs">
                <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                <input v-model="pencarian" type="text" placeholder="Cari tahun ajaran..." class="input-field pl-10" />
            </div>

            <div class="space-y-3">
                <div v-for="ta in tahunAjaranTersaring" :key="ta.id" class="card p-4 md:p-5">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="ta.status === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">
                                <MaterialIcon name="calendar_month" />
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-neutral-900">{{ ta.nama }}</span>
                                    <span class="badge capitalize" :class="statusBadgeClass(ta.status)">{{ ta.status }}</span>
                                </div>
                                <p class="mt-1 text-xs text-neutral-500">{{ ta.tanggal_mulai }} s/d {{ ta.tanggal_selesai }}</p>
                                <div class="mt-1.5 space-y-0.5 text-xs text-neutral-500">
                                    <p v-for="s in ['ganjil', 'genap']" :key="s" :class="ta.status === 'aktif' && ta.semester_aktif === s ? 'font-semibold text-primary-900' : ''">
                                        <span class="capitalize">{{ s }}</span>:
                                        <template v-if="ta[s + '_mulai'] && ta[s + '_selesai']">{{ ta[s + '_mulai'] }} s/d {{ ta[s + '_selesai'] }}</template>
                                        <template v-else><span class="text-neutral-400">tanggal belum diisi</span></template>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1">
                            <button v-if="ta.status !== 'aktif'" @click="openAktivasi(ta)" class="btn-secondary !px-3 !py-1.5 text-green-700">
                                <MaterialIcon name="check_circle" class="text-lg" />
                                Aktifkan
                            </button>
                            <button @click="openEdit(ta)" class="btn-icon btn-icon-edit" title="Edit">
                                <MaterialIcon name="edit" class="text-lg" />
                            </button>
                            <button v-if="ta.status === 'draft'" @click="hapus(ta)" class="btn-icon btn-icon-danger" title="Hapus">
                                <MaterialIcon name="delete" class="text-lg" />
                            </button>
                        </div>
                    </div>

                    <div v-if="ta.status === 'aktif'" class="mt-4 flex flex-wrap items-center gap-2 border-t border-neutral-100 pt-4">
                        <span class="text-xs font-medium text-neutral-500">Semester Aktif:</span>
                        <div class="inline-flex overflow-hidden rounded-lg border border-neutral-300">
                            <button
                                @click="gantiSemester(ta, 'ganjil')"
                                class="px-3 py-1 text-xs font-semibold transition-colors"
                                :class="ta.semester_aktif === 'ganjil' ? 'bg-primary-900 text-white' : 'bg-white text-neutral-600 hover:bg-neutral-50'"
                            >
                                Ganjil
                            </button>
                            <button
                                @click="gantiSemester(ta, 'genap')"
                                class="border-l border-neutral-300 px-3 py-1 text-xs font-semibold transition-colors"
                                :class="ta.semester_aktif === 'genap' ? 'bg-primary-900 text-white' : 'bg-white text-neutral-600 hover:bg-neutral-50'"
                            >
                                Genap
                            </button>
                        </div>
                        <span class="text-xs text-neutral-400">Data nilai semester lama tetap tersimpan, tidak terhapus.</span>
                    </div>
                </div>

                <div v-if="tahunAjaranTersaring.length === 0" class="card flex flex-col items-center px-4 py-12 text-center">
                    <MaterialIcon name="event_busy" class="text-4xl text-neutral-300" />
                    <p class="mt-2 text-sm text-neutral-400">Belum ada data tahun ajaran.</p>
                </div>
            </div>
        </div>

        <FormModal :show="showModal" :editing="editing" @close="showModal = false" />

        <div v-if="showAktivasiModal" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:max-w-md sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-100 text-green-700">
                            <MaterialIcon name="check_circle" />
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold tracking-tight text-neutral-900">Aktifkan "{{ tahunAjaranDiaktifkan?.nama }}"?</h2>
                            <p class="mt-0.5 text-sm text-neutral-500">Tahun ajaran yang sedang aktif akan otomatis diarsipkan.</p>
                        </div>
                    </div>
                    <button type="button" @click="showAktivasiModal = false" class="rounded-lg p-1.5 text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-600" title="Tutup">
                        <MaterialIcon name="close" />
                    </button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-5">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Semester Aktif</label>
                        <select v-model="aktivasiForm.semester_aktif" class="input-field mt-1">
                            <option value="ganjil">Ganjil</option>
                            <option value="genap">Genap</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-neutral-100 bg-neutral-50 px-5 py-3">
                    <button type="button" @click="showAktivasiModal = false" class="btn-secondary">Batal</button>
                    <button type="button" @click="submitAktivasi" :disabled="aktivasiForm.processing" class="btn-primary">
                        <MaterialIcon name="check" class="text-lg" />
                        Ya, Aktifkan
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
