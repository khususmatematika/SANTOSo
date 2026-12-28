<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    rows: Array,
    stats: Object,
    adaKredensial: Boolean,
    batasPerProses: Number,
});

const page = usePage();
const hasil = computed(() => page.props.flash?.importResult);

const cari = ref('');
const hanyaBelum = ref(false);
const memproses = ref(false);

const tersaring = computed(() => {
    const k = cari.value.trim().toLowerCase();
    return props.rows.filter((r) => {
        if (hanyaBelum.value && r.punya_akun_siswa && r.jumlah_ortu > 0) return false;
        return !k || r.nama.toLowerCase().includes(k) || String(r.nis).includes(k) || r.kelas.toLowerCase().includes(k);
    });
});

function generate(target) {
    const nama = { siswa: 'akun siswa', orang_tua: 'akun orang tua', keduanya: 'akun siswa dan orang tua' }[target];
    if (!confirm(`Buat ${nama} untuk maksimal ${props.batasPerProses} siswa yang belum punya akun?`)) return;
    memproses.value = true;
    router.post(route('admin.akun-siswa.generate'), { target }, { preserveScroll: true, onFinish: () => (memproses.value = false) });
}

function hapusKredensial() {
    if (!confirm('Hapus data kredensial sementara dari server? File yang sudah diunduh tidak terpengaruh.')) return;
    router.delete(route('admin.akun-siswa.kredensial.hapus'), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Akun Siswa & Orang Tua">
        <div class="p-4 md:p-6">
            <h1 class="text-xl font-semibold text-neutral-800 md:text-2xl">Akun Siswa & Orang Tua</h1>
            <p class="text-sm text-neutral-500">Buat akun login massal. Username siswa = NIS, orang tua = ortu + NIS. Password awal acak, diunduh dalam file Excel.</p>

            <div class="mt-4 grid grid-cols-3 gap-3">
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold">{{ stats.total }}</p><p class="text-xs text-neutral-500">Siswa aktif</p></div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold text-orange-600">{{ stats.tanpa_akun_siswa }}</p><p class="text-xs text-neutral-500">Belum punya akun siswa</p></div>
                <div class="rounded-lg border bg-white p-4 text-center shadow-sm"><p class="text-2xl font-bold text-orange-600">{{ stats.tanpa_akun_ortu }}</p><p class="text-xs text-neutral-500">Belum punya akun ortu</p></div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <button :disabled="memproses" @click="generate('keduanya')" class="rounded-md bg-primary-700 px-4 py-2 text-sm font-medium text-white hover:bg-primary-800 disabled:opacity-50">Generate Siswa + Orang Tua</button>
                <button :disabled="memproses" @click="generate('siswa')" class="rounded-md border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50 disabled:opacity-50">Siswa saja</button>
                <button :disabled="memproses" @click="generate('orang_tua')" class="rounded-md border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50 disabled:opacity-50">Orang tua saja</button>
                <template v-if="adaKredensial">
                    <a :href="route('admin.akun-siswa.kredensial')" class="rounded-md bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700">Unduh Kredensial (.xlsx)</a>
                    <button @click="hapusKredensial" class="rounded-md px-3 py-2 text-sm text-red-600 hover:bg-red-50">Hapus kredensial sementara</button>
                </template>
            </div>
            <p v-if="memproses" class="mt-2 text-sm text-neutral-500">Memproses, mohon tunggu...</p>

            <div v-if="hasil" class="mt-4 rounded-md border border-neutral-200 bg-white p-4">
                <p class="text-sm font-medium text-green-700">{{ hasil.sukses }} akun berhasil dibuat.</p>
                <ul v-if="hasil.gagal?.length" class="mt-2 list-disc pl-5 text-xs text-red-600">
                    <li v-for="(p, i) in hasil.gagal" :key="i">{{ p }}</li>
                </ul>
            </div>

            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:items-center">
                <input v-model="cari" type="text" placeholder="Cari nama, NIS, atau kelas..." class="input-field sm:max-w-xs" />
                <label class="flex items-center gap-2 text-sm text-neutral-600"><input v-model="hanyaBelum" type="checkbox" class="rounded border-neutral-300" /> Hanya yang belum lengkap</label>
            </div>

            <div class="mt-3 overflow-x-auto rounded-lg border bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-neutral-50 text-left text-xs uppercase text-neutral-500">
                        <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">NIS</th><th class="px-4 py-3">Kelas</th><th class="px-4 py-3">Akun Siswa</th><th class="px-4 py-3">Akun Ortu</th></tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="r in tersaring.slice(0, 200)" :key="r.id">
                            <td class="px-4 py-3">{{ r.nama }}</td>
                            <td class="px-4 py-3">{{ r.nis }}</td>
                            <td class="px-4 py-3">{{ r.kelas }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs" :class="r.punya_akun_siswa ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ r.punya_akun_siswa ? 'Ada' : 'Belum' }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs" :class="r.jumlah_ortu ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ r.jumlah_ortu ? r.jumlah_ortu + ' akun' : 'Belum' }}</span></td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="tersaring.length > 200" class="px-4 py-2 text-xs text-neutral-400">Menampilkan 200 dari {{ tersaring.length }} data. Gunakan pencarian untuk mempersempit.</p>
            </div>
        </div>
    </AppLayout>
</template>
