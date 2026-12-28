<script setup>
import { ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    tanggal: String,
    labelTanggal: String,
    jadwalTanggal: Array,
    riwayat: Array,
    alasanOptions: Array,
    maksTanggal: String,
});

function hariIni() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

const form = useForm({
    tanggal: props.tanggal,
    jadwal_ids: [],
    alasan: 'izin',
    judul: '',
    instruksi: '',
    tautan: '',
    lampiran: null,
});

watch(
    () => form.tanggal,
    (v) => {
        if (!v || v === props.tanggal) return;
        form.jadwal_ids = [];
        router.get(route('guru.tugas.index'), { tanggal: v }, { preserveState: true, preserveScroll: true, replace: true, only: ['tanggal', 'labelTanggal', 'jadwalTanggal'] });
    }
);

function semua() {
    const bisa = props.jadwalTanggal.filter((j) => !j.sudah_jurnal).map((j) => j.id);
    form.jadwal_ids = form.jadwal_ids.length === bisa.length ? [] : bisa;
}

function kirim() {
    form.post(route('guru.tugas.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset('jadwal_ids', 'judul', 'instruksi', 'tautan', 'lampiran'),
    });
}

function hapus(t) {
    if (!confirm(`Hapus tugas "${t.judul}" untuk ${t.kelas}? Siswa tidak akan melihatnya lagi.`)) return;
    router.delete(route('guru.tugas.destroy', t.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Tugas Pengganti">
        <div class="mx-auto max-w-6xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Tugas Pengganti</h1>
                <p class="mt-1 text-sm text-neutral-500">Berhalangan hadir? Kirim tugas di sini. Piket KBM langsung mengetahuinya dan siswa di kelas yang Anda ajar langsung menerima tugasnya.</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <form class="card space-y-5 p-5 lg:col-span-3" @submit.prevent="kirim">
                    <h2 class="text-lg font-bold tracking-tight text-neutral-900">Kirim Tugas Baru</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-neutral-700">Tanggal berhalangan</label>
                            <input v-model="form.tanggal" type="date" :min="hariIni()" :max="maksTanggal" class="input-field" />
                            <p class="mt-1 text-xs text-neutral-400">{{ labelTanggal }}</p>
                            <p v-if="form.errors.tanggal" class="mt-1 text-xs text-red-600">{{ form.errors.tanggal }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-neutral-700">Alasan</label>
                            <select v-model="form.alasan" class="input-field">
                                <option v-for="a in alasanOptions" :key="a.v" :value="a.v">{{ a.l }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label class="text-sm font-medium text-neutral-700">Jam pelajaran yang diganti tugas</label>
                            <button v-if="jadwalTanggal.length" type="button" class="text-xs font-semibold text-primary-900 hover:underline" @click="semua">Pilih / lepas semua</button>
                        </div>
                        <p v-if="!jadwalTanggal.length" class="rounded-xl bg-neutral-50 py-6 text-center text-sm text-neutral-500">Tidak ada jadwal mengajar Anda pada tanggal ini.</p>
                        <div class="space-y-2">
                            <label
                                v-for="j in jadwalTanggal"
                                :key="j.id"
                                class="flex items-center gap-3 rounded-xl border p-3 text-sm transition-colors"
                                :class="[j.sudah_jurnal ? 'cursor-not-allowed border-neutral-200 bg-neutral-50 opacity-60' : form.jadwal_ids.includes(j.id) ? 'cursor-pointer border-primary-700 bg-primary-50' : 'cursor-pointer border-neutral-200 hover:border-primary-200']"
                            >
                                <input v-model="form.jadwal_ids" type="checkbox" :value="j.id" :disabled="j.sudah_jurnal" class="rounded text-primary-900 focus:ring-primary-700" />
                                <span class="min-w-0 flex-1">
                                    <span class="font-bold text-neutral-900">{{ j.kelas }}</span>
                                    <span class="text-neutral-500"> &middot; {{ j.mata_pelajaran }}</span>
                                    <span class="block text-xs text-neutral-400">{{ j.jam }}</span>
                                </span>
                                <span v-if="j.sudah_jurnal" class="badge bg-green-50 text-success">Jurnal sudah diisi</span>
                                <span v-else-if="j.sudah_tugas" class="badge bg-amber-50 text-amber-700">Tugas sudah ada (akan diganti)</span>
                            </label>
                        </div>
                        <p v-if="form.errors.jadwal_ids" class="mt-1 text-xs text-red-600">{{ form.errors.jadwal_ids }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-neutral-700">Judul tugas</label>
                        <input v-model="form.judul" type="text" class="input-field" placeholder="Mis. Latihan soal bab Barisan dan Deret" />
                        <p v-if="form.errors.judul" class="mt-1 text-xs text-red-600">{{ form.errors.judul }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-neutral-700">Instruksi untuk siswa</label>
                        <textarea v-model="form.instruksi" rows="5" class="input-field" placeholder="Jelaskan apa yang harus dikerjakan, cara mengumpulkan, dan batas waktunya."></textarea>
                        <p v-if="form.errors.instruksi" class="mt-1 text-xs text-red-600">{{ form.errors.instruksi }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-neutral-700">Tautan (opsional)</label>
                            <input v-model="form.tautan" type="url" class="input-field" placeholder="https://..." />
                            <p v-if="form.errors.tautan" class="mt-1 text-xs text-red-600">{{ form.errors.tautan }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-neutral-700">Lampiran (opsional, maks 5 MB)</label>
                            <input type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png" class="block w-full rounded-lg border border-dashed border-neutral-300 bg-neutral-50 p-2 text-sm text-neutral-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary-900" @change="form.lampiran = $event.target.files[0]" />
                            <p v-if="form.errors.lampiran" class="mt-1 text-xs text-red-600">{{ form.errors.lampiran }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-neutral-100 pt-4">
                        <button type="submit" class="btn-primary" :disabled="form.processing">
                            <MaterialIcon name="send" class="text-lg" />
                            {{ form.processing ? 'Mengirim...' : 'Kirim Tugas ke Siswa & Piket' }}
                        </button>
                    </div>
                </form>

                <section class="space-y-3 lg:col-span-2">
                    <h2 class="text-lg font-bold tracking-tight text-neutral-900">Tugas yang Sudah Dikirim</h2>
                    <p v-if="!riwayat.length" class="card p-8 text-center text-sm text-neutral-400">Belum ada tugas yang dikirim.</p>
                    <article v-for="t in riwayat" :key="t.id" class="card p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs text-neutral-500">{{ t.label_tanggal }} &middot; {{ t.jam }}</p>
                                <p class="font-bold text-neutral-900">{{ t.kelas }} <span class="text-sm font-normal text-neutral-500">{{ t.mata_pelajaran }}</span></p>
                            </div>
                            <button v-if="t.bisa_dihapus" type="button" class="btn-icon btn-icon-danger" title="Hapus tugas" @click="hapus(t)"><MaterialIcon name="delete" class="text-lg" /></button>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-neutral-800">{{ t.judul }}</p>
                        <p class="mt-1 line-clamp-3 whitespace-pre-line text-sm text-neutral-600">{{ t.instruksi }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="badge bg-amber-50 text-amber-700">{{ t.alasan }}</span>
                            <a v-if="t.lampiran_url" :href="t.lampiran_url" target="_blank" class="text-xs font-semibold text-primary-900 hover:underline">{{ t.lampiran_nama }}</a>
                        </div>
                    </article>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
