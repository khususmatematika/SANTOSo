<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PemilihSiswaKelas from '@/Components/Kesiswaan/PemilihSiswaKelas.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    show: Boolean,
    kelasList: Array,
    jenisList: Array,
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

watch(
    () => props.show,
    (v) => {
        if (v) {
            form.reset();
            form.clearErrors();
            kelasId.value = null;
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
                    <p v-if="jenisTerpilih" class="mt-1.5 text-xs text-neutral-500">Setiap siswa terpilih akan mendapat <b>{{ jenisTerpilih.poin }} poin</b>.</p>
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
