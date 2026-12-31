<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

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
    const urut = [...props.rows].sort((a, b) => a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' }));
    return urut.filter((r) => {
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
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Akun Siswa &amp; Orang Tua</h1>
                <p class="mt-1 text-sm text-neutral-500">Buat akun login massal. Username siswa = NIS, orang tua = ortu + NIS. Password awal acak, diunduh dalam file Excel.</p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Siswa aktif</p>
                    <p class="mt-1 text-2xl font-bold text-neutral-900">{{ stats.total }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Belum punya akun siswa</p>
                    <p class="mt-1 text-2xl font-bold text-warning">{{ stats.tanpa_akun_siswa }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Belum punya akun ortu</p>
                    <p class="mt-1 text-2xl font-bold text-warning">{{ stats.tanpa_akun_ortu }}</p>
                </div>
            </div>

            <div class="card p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button :disabled="memproses" @click="generate('keduanya')" class="btn-primary inline-flex items-center gap-1.5 disabled:opacity-50">
                        <MaterialIcon name="group_add" class="text-lg" />
                        <span>Generate Siswa + Orang Tua</span>
                    </button>
                    <button :disabled="memproses" @click="generate('siswa')" class="btn-secondary inline-flex items-center gap-1.5 disabled:opacity-50">
                        <MaterialIcon name="person_add" class="text-lg" />
                        <span>Siswa saja</span>
                    </button>
                    <button :disabled="memproses" @click="generate('orang_tua')" class="btn-secondary inline-flex items-center gap-1.5 disabled:opacity-50">
                        <MaterialIcon name="family_restroom" class="text-lg" />
                        <span>Orang tua saja</span>
                    </button>
                    <template v-if="adaKredensial">
                        <a :href="route('admin.akun-siswa.kredensial')" class="btn-primary inline-flex items-center gap-1.5 bg-success hover:bg-success">
                            <MaterialIcon name="download" class="text-lg" />
                            <span>Unduh Kredensial (.xlsx)</span>
                        </a>
                        <button @click="hapusKredensial" class="btn-ghost inline-flex items-center gap-1.5 text-danger">
                            <MaterialIcon name="delete" class="text-lg" />
                            <span>Hapus kredensial sementara</span>
                        </button>
                    </template>
                </div>
                <p v-if="memproses" class="mt-3 text-sm text-neutral-500">Memproses, mohon tunggu...</p>
            </div>

            <div v-if="hasil" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ hasil.sukses }} akun berhasil dibuat.</p>
                <ul v-if="hasil.gagal?.length" class="mt-2 list-disc pl-5 text-xs text-danger">
                    <li v-for="(p, i) in hasil.gagal" :key="i">{{ p }}</li>
                </ul>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative w-full sm:max-w-md">
                            <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                            <input v-model="cari" type="text" placeholder="Cari nama, NIS, atau kelas..." class="input-field pl-10" />
                        </div>
                        <label class="flex items-center gap-2 text-sm text-neutral-600">
                            <input v-model="hanyaBelum" type="checkbox" class="rounded border-neutral-300" />
                            Hanya yang belum lengkap
                        </label>
                    </div>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="r in tersaring.slice(0, 200)" :key="r.id" class="rounded-lg border border-neutral-200 p-4">
                        <p class="font-semibold text-neutral-800">{{ r.nama }}</p>
                        <p class="mt-1 text-xs text-neutral-500">NIS: {{ r.nis }} - Kelas: {{ r.kelas }}</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full px-2 py-0.5 font-medium" :class="r.punya_akun_siswa ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">Siswa: {{ r.punya_akun_siswa ? 'Ada' : 'Belum' }}</span>
                            <span class="rounded-full px-2 py-0.5 font-medium" :class="r.jumlah_ortu ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">Ortu: {{ r.jumlah_ortu ? r.jumlah_ortu + ' akun' : 'Belum' }}</span>
                        </div>
                    </div>
                    <p v-if="tersaring.length === 0" class="text-center text-sm text-neutral-400">Tidak ada data.</p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50">
                                <th class="w-14 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">No</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Nama</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">NIS</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Kelas</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Akun Siswa</th>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Akun Ortu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(r, i) in tersaring.slice(0, 200)" :key="r.id" class="transition-colors hover:bg-neutral-50">
                                <td class="px-4 py-3 text-neutral-500">{{ i + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-neutral-800">{{ r.nama }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ r.nis }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ r.kelas }}</td>
                                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.punya_akun_siswa ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ r.punya_akun_siswa ? 'Ada' : 'Belum' }}</span></td>
                                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="r.jumlah_ortu ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500'">{{ r.jumlah_ortu ? r.jumlah_ortu + ' akun' : 'Belum' }}</span></td>
                            </tr>
                            <tr v-if="tersaring.length === 0">
                                <td colspan="6" class="px-4 py-6 text-center text-neutral-400">Tidak ada data.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="tersaring.length > 200" class="border-t border-neutral-100 px-4 py-2 text-xs text-neutral-400">Menampilkan 200 dari {{ tersaring.length }} data. Gunakan pencarian untuk mempersempit.</p>
            </div>
        </div>
    </AppLayout>
</template>
