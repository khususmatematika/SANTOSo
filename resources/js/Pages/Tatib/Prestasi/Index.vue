<script setup>
import { reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    menunggu: Array,
    riwayat: Array,
    matriks: Object,
    opsi: Object,
    tahunAjaran: Object,
});

const tab = ref('antrean');

// Poin yang diterapkan per prestasi (default = usulan).
const poin = reactive(Object.fromEntries(props.menunggu.map((p) => [p.id, p.poin_usulan || 1])));
watch(
    () => props.menunggu,
    (daftar) => daftar.forEach((p) => { if (poin[p.id] === undefined) poin[p.id] = p.poin_usulan || 1; }),
);
const alasan = reactive({});
const galat = reactive({});

function setuju(p) {
    router.patch(route('tatib.prestasi.putuskan', p.id), { keputusan: 'setuju', poin: poin[p.id] }, { preserveScroll: true });
}

function tolak(p) {
    if (!(alasan[p.id] ?? '').trim()) {
        galat[p.id] = 'Isi alasan penolakan.';
        return;
    }
    router.patch(route('tatib.prestasi.putuskan', p.id), { keputusan: 'tolak', catatan: alasan[p.id] }, { preserveScroll: true });
}

function batalkan(p) {
    if (!confirm('Batalkan keputusan dan kembalikan ke antrean?')) return;
    router.patch(route('tatib.prestasi.batalkan', p.id), {}, { preserveScroll: true });
}

const aturan = useForm({
    poin: Object.fromEntries(Object.keys(props.opsi.tingkat).map((t) => [t, {
        perorangan: props.matriks?.[t]?.perorangan ?? 0,
        beregu: props.matriks?.[t]?.beregu ?? 0,
    }])),
});

function simpanAturan() {
    aturan.put(route('tatib.prestasi.aturan'), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Prestasi Siswa">
        <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Prestasi Siswa</h1>
                <p class="mt-1 text-sm text-neutral-500">Prestasi yang sudah diverifikasi wali kelas dan diajukan sebagai pengurang poin pelanggaran. Tahun ajaran {{ tahunAjaran?.nama ?? '-' }}.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in [{ v: 'antrean', l: `Antrean (${menunggu.length})` }, { v: 'riwayat', l: `Riwayat (${riwayat.length})` }, { v: 'aturan', l: 'Aturan poin prestasi' }]"
                    :key="t.v"
                    type="button"
                    class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
                    :class="tab === t.v ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 text-neutral-600 hover:bg-neutral-50'"
                    @click="tab = t.v"
                >{{ t.l }}</button>
            </div>

            <section v-if="tab === 'antrean'" class="space-y-3">
                <div v-if="menunggu.length === 0" class="card flex flex-col items-center gap-2 p-10 text-center">
                    <MaterialIcon name="task_alt" class="text-3xl text-neutral-300" />
                    <p class="text-sm text-neutral-400">Tidak ada prestasi yang menunggu keputusan.</p>
                </div>

                <div v-for="p in menunggu" :key="p.id" class="card border-l-4 border-l-blue-400 p-4">
                    <p class="text-xs text-neutral-500">{{ p.siswa_nama }} &middot; NIS {{ p.siswa_nis }}</p>
                    <p class="font-semibold text-neutral-900">{{ p.nama_prestasi }}</p>
                    <p class="text-sm text-neutral-600">{{ p.peringkat }} &middot; {{ p.tingkat_label }} &middot; {{ p.jenis_label }}<template v-if="p.nama_tim"> ({{ p.nama_tim }})</template></p>
                    <p class="text-xs text-neutral-400">{{ p.bidang }} &middot; {{ p.tanggal }}</p>
                    <p v-if="p.catatan_wali" class="mt-1 text-xs text-neutral-500">Catatan wali: {{ p.catatan_wali }}</p>

                    <div class="mt-3 flex flex-wrap items-end gap-3">
                        <a :href="p.piagam_url" target="_blank" rel="noopener" class="btn-secondary inline-flex items-center gap-1.5 text-sm">
                            <MaterialIcon name="visibility" class="text-base" /> Piagam
                        </a>
                        <div>
                            <label class="block text-[11px] text-neutral-500">Poin diterapkan (usulan {{ p.poin_usulan }})</label>
                            <input v-model.number="poin[p.id]" type="number" min="1" max="500" class="input-field w-28" />
                        </div>
                        <button class="btn-primary inline-flex items-center gap-1.5 text-sm" @click="setuju(p)">
                            <MaterialIcon name="check" class="text-base" /> Terapkan
                        </button>
                    </div>
                    <div class="mt-3 flex flex-wrap items-start gap-2">
                        <input v-model="alasan[p.id]" type="text" class="input-field min-w-0 flex-1" placeholder="Alasan jika ditolak" />
                        <button class="btn-danger text-sm" @click="tolak(p)">Tolak</button>
                    </div>
                    <p v-if="galat[p.id]" class="mt-1 text-xs text-danger">{{ galat[p.id] }}</p>
                </div>
            </section>

            <section v-if="tab === 'riwayat'" class="space-y-3">
                <div v-if="riwayat.length === 0" class="card p-10 text-center text-sm text-neutral-400">Belum ada keputusan.</div>
                <div v-for="p in riwayat" :key="p.id" class="card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs text-neutral-500">{{ p.siswa_nama }} &middot; NIS {{ p.siswa_nis }}</p>
                            <p class="font-medium text-neutral-900">{{ p.nama_prestasi }}</p>
                            <p class="text-sm text-neutral-600">{{ p.peringkat }} &middot; {{ p.tingkat_label }} &middot; {{ p.jenis_label }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="p.status === 'poin_disetujui' ? 'bg-green-50 text-success' : 'bg-neutral-100 text-neutral-600'">
                            {{ p.status === 'poin_disetujui' ? `Menurunkan ${p.poin_diterapkan} poin` : 'Ditolak' }}
                        </span>
                    </div>
                    <p v-if="p.catatan_tatib" class="mt-1 text-xs text-neutral-500">{{ p.catatan_tatib }}</p>
                    <button class="mt-2 text-xs text-primary-700 hover:underline" @click="batalkan(p)">Batalkan keputusan</button>
                </div>
            </section>

            <section v-if="tab === 'aturan'" class="card space-y-4 p-5">
                <div>
                    <h2 class="text-base font-semibold text-neutral-900">Poin prestasi per tingkat</h2>
                    <p class="mt-1 text-sm text-neutral-500">Nilai ini menjadi usulan poin. Poin yang disetujui mengurangi total poin pelanggaran siswa (tidak kurang dari 0).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="px-3 py-2 text-xs font-semibold uppercase text-neutral-500">Tingkat</th>
                                <th v-for="(j, k) in opsi.jenis" :key="k" class="px-3 py-2 text-xs font-semibold uppercase text-neutral-500">{{ j }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(t, tk) in opsi.tingkat" :key="tk">
                                <td class="px-3 py-2 font-medium text-neutral-800">{{ t }}</td>
                                <td v-for="(j, jk) in opsi.jenis" :key="jk" class="px-3 py-2">
                                    <input v-model.number="aturan.poin[tk][jk]" type="number" min="0" max="500" class="input-field w-24" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button :disabled="aturan.processing" class="btn-primary inline-flex items-center gap-2" @click="simpanAturan">
                    <MaterialIcon name="save" class="text-lg" /> Simpan aturan
                </button>
            </section>
        </div>
    </AppLayout>
</template>
