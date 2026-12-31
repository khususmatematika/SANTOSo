<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PemilihSiswaKelas from '@/Components/Kesiswaan/PemilihSiswaKelas.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    kelasList: Array,
    jenisList: Array,
    ambang: { type: Number, default: 3 },
});

const emit = defineEmits(['close']);

const kelasId = ref(null);

const form = useForm({
    siswa_ids: [],
    jenis_pelanggaran_id: '',
    tanggal: new Date().toLocaleDateString('en-CA'), // YYYY-MM-DD lokal
    keterangan: '',
});

const jenisAktif = computed(() => props.jenisList.filter((j) => j.aktif));
const jenisTerpilih = computed(() => props.jenisList.find((j) => j.id === form.jenis_pelanggaran_id));

// Riwayat pelanggaran siswa terpilih
const riwayat = ref([]);
const memuatRiwayat = ref(false);
let timer = null;

watch(
    () => [...form.siswa_ids],
    (ids) => {
        clearTimeout(timer);
        if (!ids.length) {
            riwayat.value = [];
            return;
        }
        timer = setTimeout(async () => {
            memuatRiwayat.value = true;
            try {
                const res = await window.axios.get(route('tatib.pelanggaran.riwayat-siswa'), { params: { siswa_ids: ids } });
                riwayat.value = res.data;
            } catch (e) {
                riwayat.value = [];
            } finally {
                memuatRiwayat.value = false;
            }
        }, 250);
    },
);

const LABEL = { pembinaan: 'Pembinaan', menunggu: 'Menunggu konfirmasi', diterapkan: 'Poin diterapkan' };
const WARNA = { pembinaan: 'bg-neutral-100 text-neutral-600', menunggu: 'bg-amber-100 text-amber-700', diterapkan: 'bg-red-100 text-danger' };

// Pelanggaran yang akan dicatat itu akan menjadi yang ke berapa bagi tiap siswa
function keBerapa(r) {
    return (Number(r.per_jenis?.[form.jenis_pelanggaran_id] ?? 0)) + 1;
}

watch(
    () => props.show,
    (v) => {
        if (v) {
            form.reset();
            form.clearErrors();
            kelasId.value = null;
            riwayat.value = [];
        }
    }
);

function submit() {
    form.post(route('tatib.pelanggaran.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4">
        <div class="max-h-[94vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-2xl sm:rounded-2xl">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-50 text-danger"><MaterialIcon name="gavel" /></div>
                <div>
                    <h2 class="text-lg font-semibold text-neutral-900">Catat Pelanggaran</h2>
                    <p class="text-xs text-neutral-500">Pilih kelas dan siswa, lalu tentukan jenis pelanggarannya.</p>
                </div>
            </div>

            <div class="mt-5">
                <PemilihSiswaKelas v-model="form.siswa_ids" v-model:kelas-id="kelasId" :kelas-list="kelasList" />
                <p v-if="form.errors.siswa_ids" class="mt-1 text-xs text-danger">{{ form.errors.siswa_ids }}</p>
            </div>

            <div v-if="form.siswa_ids.length" class="mt-4 rounded-xl border border-neutral-200 bg-neutral-50 p-3">
                <p class="text-sm font-semibold text-neutral-700">Riwayat pelanggaran siswa terpilih <span class="font-normal text-neutral-400">(tahun ajaran ini)</span></p>
                <p v-if="memuatRiwayat" class="mt-2 text-xs text-neutral-400">Memuat riwayat...</p>
                <div v-else class="mt-2 max-h-56 space-y-3 overflow-y-auto pr-1">
                    <div v-for="r in riwayat" :key="r.siswa_id" class="rounded-lg bg-white p-2.5 shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-neutral-900">{{ r.nama }}</p>
                            <span class="text-xs text-neutral-500">{{ r.jumlah }} pelanggaran</span>
                        </div>
                        <p v-if="jenisTerpilih" class="mt-1 text-xs" :class="keBerapa(r) >= ambang ? 'font-semibold text-amber-700' : 'text-neutral-500'">
                            Pelanggaran ini akan tercatat sebagai <b>ke-{{ keBerapa(r) }}</b> untuk jenis yang sama{{ keBerapa(r) >= ambang ? ' - poin menunggu konfirmasi tatib.' : ' - masuk pembinaan.' }}
                        </p>
                        <p v-if="!r.riwayat.length" class="mt-1 text-xs text-neutral-400">Belum pernah melanggar.</p>
                        <ul v-else class="mt-1.5 space-y-1">
                            <li v-for="h in r.riwayat" :key="h.id" class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-neutral-600">
                                <span class="text-neutral-400">{{ h.tanggal }}</span>
                                <span class="min-w-0 break-words">{{ h.jenis }}</span>
                                <span class="rounded bg-neutral-100 px-1.5 py-0.5 text-[10px] font-semibold text-neutral-600">ke-{{ h.urutan_ke }}</span>
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold" :class="WARNA[h.status_poin]">{{ LABEL[h.status_poin] }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="mt-5 space-y-4">
                <div>
                    <label class="flex items-center gap-2 text-sm font-semibold text-neutral-700">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-700">3</span>
                        Jenis pelanggaran
                    </label>
                    <select v-model="form.jenis_pelanggaran_id" class="input-field mt-1.5">
                        <option value="" disabled>Pilih jenis pelanggaran</option>
                        <option v-for="j in jenisAktif" :key="j.id" :value="j.id">[{{ j.kode }}] {{ j.nama }} ({{ j.poin }} poin)</option>
                    </select>
                    <p v-if="jenisTerpilih" class="mt-1.5 text-xs text-neutral-500">Poin jenis ini: <b>{{ jenisTerpilih.poin }}</b>. Poin baru dihitung setelah dikonfirmasi tatib.</p>
                    <p v-if="form.errors.jenis_pelanggaran_id" class="mt-1 text-xs text-danger">{{ form.errors.jenis_pelanggaran_id }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Tanggal kejadian</label>
                    <input v-model="form.tanggal" type="date" class="input-field mt-1" />
                    <p v-if="form.errors.tanggal" class="mt-1 text-xs text-danger">{{ form.errors.tanggal }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-neutral-700">Keterangan (opsional)</label>
                    <textarea v-model="form.keterangan" rows="2" class="input-field mt-1"></textarea>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2 border-t border-neutral-100 pt-4">
                <button @click="$emit('close')" class="btn-ghost">Batal</button>
                <button @click="submit" :disabled="form.processing || !form.siswa_ids.length || !form.jenis_pelanggaran_id" class="btn-primary">
                    <MaterialIcon name="check" class="text-lg" />
                    Catat ({{ form.siswa_ids.length }} siswa)
                </button>
            </div>
        </div>
    </div>
</template>
