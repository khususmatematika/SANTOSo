<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    pembelajaran: Object,
    tujuanPembelajarans: Array,
    pembobotan: Object,
    siswaList: Array,
});

const bobotTpMap = computed(() => {
    const map = {};
    (props.pembobotan.pembobotan_tp ?? []).forEach((bt) => {
        map[bt.tujuan_pembelajaran_id] = Number(bt.bobot);
    });
    return map;
});

const form = useForm({
    items: props.siswaList.map((s) => ({
        siswa_id: s.siswa_id,
        nilai_tp: Object.fromEntries(
            props.tujuanPembelajarans.map((tp) => [tp.id, s.nilai_tp?.[tp.id] ?? null])
        ),
        nilai_ujian_akhir: s.nilai_ujian_akhir,
    })),
});

const columns = computed(() => {
    const cols = props.tujuanPembelajarans.map((tp) => ({ type: 'tp', id: tp.id }));
    cols.push({ type: 'ujian_akhir' });
    return cols;
});

function setCellValue(item, col, value) {
    if (col.type === 'tp') {
        item.nilai_tp[col.id] = value;
    } else {
        item.nilai_ujian_akhir = value;
    }
}

function parseCell(raw) {
    const trimmed = raw.trim();
    if (trimmed === '') return null;
    const normalized = trimmed.replace(',', '.');
    const num = Number(normalized);
    return Number.isNaN(num) ? null : num;
}

function onPaste(event, rowIndex, colIndex) {
    const text = event.clipboardData ? event.clipboardData.getData('text') : '';
    if (!text) return;

    if (!text.includes('\t') && !text.includes('\n') && !text.includes('\r')) {
        return;
    }

    event.preventDefault();

    const rows = text
        .split(/\r\n|\n|\r/)
        .filter((r, idx, arr) => !(idx === arr.length - 1 && r === ''));

    rows.forEach((rowText, rOffset) => {
        const targetRow = rowIndex + rOffset;
        if (targetRow >= form.items.length) return;

        const cells = rowText.split('\t');
        cells.forEach((cellText, cOffset) => {
            const targetCol = colIndex + cOffset;
            if (targetCol >= columns.value.length) return;

            setCellValue(form.items[targetRow], columns.value[targetCol], parseCell(cellText));
        });
    });
}

function hitungPreview(item) {
    let total = 0;
    let lengkap = true;

    for (const tp of props.tujuanPembelajarans) {
        const nilai = item.nilai_tp[tp.id];
        if (nilai === null || nilai === '' || nilai === undefined) {
            lengkap = false;
            continue;
        }
        total += Number(nilai) * ((bobotTpMap.value[tp.id] ?? 0) / 100);
    }

    if (item.nilai_ujian_akhir === null || item.nilai_ujian_akhir === '' || item.nilai_ujian_akhir === undefined) {
        lengkap = false;
    } else {
        total += Number(item.nilai_ujian_akhir) * ((Number(props.pembobotan.bobot_ujian_akhir) || 0) / 100);
    }

    return lengkap ? total.toFixed(2) : '-';
}

function nilaiColor(preview) {
    if (preview === '-') return 'text-neutral-400';
    const num = Number(preview);
    if (num >= 75) return 'text-success';
    if (num >= 60) return 'text-warning';
    return 'text-danger';
}

const pencarian = ref('');
const baris = computed(() => {
    return form.items
        .map((item, index) => ({ item, index, siswa: props.siswaList[index] }))
        .filter(({ siswa }) => !pencarian.value.trim() || siswa.nama.toLowerCase().includes(pencarian.value.toLowerCase()) || siswa.nis.includes(pencarian.value));
});

function submit() {
    form.post(route('guru.input-nilai.nilai.store', props.pembelajaran.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex flex-1 flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-card">
        <div class="flex flex-col gap-3 border-b border-neutral-200 bg-neutral-50/50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-sm font-semibold text-neutral-800">Daftar Siswa ({{ siswaList.length }})</h3>
                <p class="text-xs text-neutral-400">Tip: blok sel di Excel, copy, klik satu sel di tabel, lalu paste (Ctrl+V).</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative">
                    <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                    <input v-model="pencarian" type="text" placeholder="Cari siswa atau NIS..." class="input-field w-48 pl-10" />
                </div>
                <a :href="route('guru.input-nilai.download', pembelajaran.id)" class="btn-secondary flex items-center gap-1.5 whitespace-nowrap">
                    <MaterialIcon name="download" class="text-base" /> Export
                </a>
                <button @click="submit" :disabled="form.processing" class="btn-primary flex items-center gap-1.5 whitespace-nowrap">
                    <MaterialIcon name="save" class="text-base" /> Simpan
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 z-10 bg-neutral-50">
                    <tr>
                        <th class="w-12 px-3 py-2 text-center text-xs font-semibold uppercase text-neutral-500">No</th>
                        <th class="w-24 px-3 py-2 text-xs font-semibold uppercase text-neutral-500">NIS</th>
                        <th class="min-w-[180px] px-3 py-2 text-xs font-semibold uppercase text-neutral-500">Nama Siswa</th>
                        <th v-for="(tp, index) in tujuanPembelajarans" :key="tp.id" class="px-3 py-2 text-center text-xs font-semibold uppercase text-neutral-500">
                            TP {{ index + 1 }}
                        </th>
                        <th class="bg-primary-50 px-3 py-2 text-center text-xs font-semibold uppercase text-primary-700">ASAS</th>
                        <th class="px-3 py-2 text-center text-xs font-semibold uppercase text-neutral-500">Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    <tr v-for="({ item, index, siswa }, rowNum) in baris" :key="item.siswa_id" class="hover:bg-neutral-50">
                        <td class="px-3 py-1.5 text-center text-neutral-500">{{ rowNum + 1 }}</td>
                        <td class="px-3 py-1.5 text-neutral-500">{{ siswa.nis }}</td>
                        <td class="px-3 py-1.5 font-medium text-neutral-800">{{ siswa.nama }}</td>
                        <td v-for="(tp, tpIndex) in tujuanPembelajarans" :key="tp.id" class="px-3 py-1.5 text-center">
                            <input
                                v-model.number="item.nilai_tp[tp.id]"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-16 rounded border border-neutral-200 px-2 py-1 text-right text-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                                @paste="onPaste($event, index, tpIndex)"
                            />
                        </td>
                        <td class="bg-primary-50/40 px-3 py-1.5 text-center">
                            <input
                                v-model.number="item.nilai_ujian_akhir"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-16 rounded border border-primary-200 px-2 py-1 text-right text-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                                @paste="onPaste($event, index, tujuanPembelajarans.length)"
                            />
                        </td>
                        <td class="px-3 py-1.5 text-center font-bold" :class="nilaiColor(hitungPreview(item))">
                            {{ hitungPreview(item) }}
                        </td>
                    </tr>
                    <tr v-if="baris.length === 0">
                        <td :colspan="tujuanPembelajarans.length + 5" class="px-4 py-8 text-center text-neutral-400">Tidak ada siswa yang cocok.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
