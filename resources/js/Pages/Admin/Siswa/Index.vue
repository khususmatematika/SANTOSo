<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FormModal from '@/Components/Siswa/FormModal.vue';
import ImportFileModal from '@/Components/Shared/ImportFileModal.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import { waLink, waTampil } from '@/utils/wa';

const props = defineProps({
    siswas: Array,
});

const page = usePage();
const importResult = computed(() => page.props.flash?.importResult);

const showFormModal = ref(false);
const editing = ref(null);
const showImportModal = ref(false);
const pencarian = ref('');

function openCreate() {
    editing.value = null;
    showFormModal.value = true;
}

function openEdit(s) {
    editing.value = s;
    showFormModal.value = true;
}

function hapus(s) {
    if (!confirm(`Hapus siswa "${s.nama}"?`)) return;
    router.delete(route('admin.siswa.destroy', s.id));
}

function statusBadgeClass(status) {
    return {
        aktif: 'bg-green-100 text-green-700',
        lulus: 'bg-blue-100 text-blue-700',
        pindah: 'bg-yellow-100 text-yellow-700',
        nonaktif: 'bg-neutral-100 text-neutral-500',
    }[status];
}

const siswaTersaring = computed(() => {
    const urut = [...props.siswas].sort((a, b) => a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' }));
    if (!pencarian.value.trim()) return urut;
    const kata = pencarian.value.toLowerCase();
    return urut.filter((s) => s.nama.toLowerCase().includes(kata) || s.nis.includes(kata) || (s.nisn ?? '').includes(kata));
});
</script>

<template>
    <AppLayout title="Data Siswa">
        <div class="space-y-6 p-4 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Data &amp; Profil Siswa</h1>
                    <p class="mt-1 text-sm text-neutral-500">
                        {{ siswas.length }} siswa. Akun siswa dan orang tua dibuat otomatis saat impor.
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="route('admin.siswa.template')" class="btn-secondary inline-flex items-center gap-1.5" title="Unduh Template Import">
                        <MaterialIcon name="download" class="text-lg" />
                        <span class="hidden sm:inline">Template</span>
                    </a>
                    <button @click="showImportModal = true" class="btn-secondary inline-flex items-center gap-1.5">
                        <MaterialIcon name="upload" class="text-lg" />
                        <span>Impor</span>
                    </button>
                    <button @click="openCreate" class="btn-primary inline-flex items-center gap-1.5">
                        <MaterialIcon name="add" class="text-lg" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div v-if="importResult" class="card border-l-4 border-l-success p-4">
                <p class="text-sm font-medium text-success">{{ importResult.sukses }} siswa berhasil diimpor.</p>
                <p v-for="(pesan, i) in importResult.info" :key="'info' + i" class="mt-1 text-xs text-neutral-600">{{ pesan }}</p>
                <div v-if="importResult.gagal?.length" class="mt-2">
                    <p class="text-sm font-medium text-danger">{{ importResult.gagal.length }} catatan/gagal:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                        <li v-for="(pesan, i) in importResult.gagal" :key="i">{{ pesan }}</li>
                    </ul>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-neutral-200 bg-neutral-50 p-4">
                    <div class="relative max-w-md">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="pencarian" type="text" placeholder="Cari nama, NIS, atau NISN..." class="input-field pl-10" />
                    </div>
                </div>

                <div class="space-y-3 p-4 md:hidden">
                    <div v-for="s in siswaTersaring" :key="s.id" class="rounded-lg border border-neutral-200 p-4">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-neutral-800">{{ s.nama }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(s.status)">{{ s.status }}</span>
                        </div>
                        <p class="mt-1 text-xs text-neutral-500">NIS: {{ s.nis }} - NISN: {{ s.nisn }}</p>
                        <p class="mt-1 text-xs text-neutral-500">{{ s.jenis_kelamin === 'L' ? 'Laki-laki' : s.jenis_kelamin === 'P' ? 'Perempuan' : '-' }} - {{ s.agama ?? '-' }}</p>
                        <p class="mt-1 text-xs text-neutral-500">Kelas: {{ s.kelas ?? '-' }}</p>
                        <p class="mt-1 text-xs text-neutral-500">WA:
                            <a v-if="s.no_whatsapp" :href="waLink(s.no_whatsapp)" target="_blank" rel="noopener" class="font-medium text-green-700 hover:underline">{{ waTampil(s.no_whatsapp) }}</a>
                            <template v-else>-</template>
                        </p>
                        <div class="mt-3 flex gap-3 text-sm">
                            <Link :href="route('profil-siswa.index', { siswa: s.id })" class="text-primary-700 hover:underline">Profil</Link>
                            <button @click="openEdit(s)" class="text-primary-700 hover:underline">Edit</button>
                            <button @click="hapus(s)" class="text-danger hover:underline">Hapus</button>
                        </div>
                    </div>
                    <p v-if="siswaTersaring.length === 0" class="text-center text-sm text-neutral-400">Belum ada data siswa.</p>
                </div>

                <div class="hidden md:block">
                    <table class="w-full table-fixed text-left text-sm">
                        <colgroup>
                            <col class="w-12" /><col /><col class="w-20" /><col class="w-40" /><col class="w-32" /><col class="w-44" /><col class="w-20" /><col class="w-28" />
                        </colgroup>
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                <th class="px-2 py-3">No</th>
                                <th class="px-2 py-3">Nama</th>
                                <th class="px-2 py-3">Kelas</th>
                                <th class="px-2 py-3">NIS / NISN</th>
                                <th class="px-2 py-3">L/P - Agama</th>
                                <th class="px-2 py-3">WhatsApp</th>
                                <th class="px-2 py-3">Status</th>
                                <th class="px-2 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="(s, i) in siswaTersaring" :key="s.id" class="transition-colors hover:bg-neutral-50">
                                <td class="px-2 py-2.5 text-neutral-500">{{ i + 1 }}</td>
                                <td class="break-words px-2 py-2.5 font-medium text-neutral-800">{{ s.nama }}</td>
                                <td class="px-2 py-2.5 text-neutral-600">{{ s.kelas ?? '-' }}</td>
                                <td class="px-2 py-2.5 text-neutral-600">{{ s.nis }}<span class="block text-xs text-neutral-400">{{ s.nisn }}</span></td>
                                <td class="px-2 py-2.5 text-neutral-600">{{ s.jenis_kelamin ?? '-' }} - {{ s.agama ?? '-' }}</td>
                                <td class="px-2 py-2.5 text-neutral-600">
                                    <a v-if="s.no_whatsapp" :href="waLink(s.no_whatsapp)" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-green-700 hover:underline" title="Buka WhatsApp"><MaterialIcon name="chat" class="text-base" />{{ waTampil(s.no_whatsapp) }}</a>
                                    <span v-else>-</span>
                                </td>
                                <td class="px-2 py-2.5">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(s.status)">{{ s.status }}</span>
                                </td>
                                <td class="px-2 py-2.5 text-right">
                                    <div class="flex justify-end gap-0.5">
                                        <Link :href="route('profil-siswa.index', { siswa: s.id })" class="btn-icon" title="Profil dan capaian nilai"><MaterialIcon name="person_search" class="text-lg" /></Link>
                                        <button @click="openEdit(s)" class="btn-icon btn-icon-edit" title="Edit"><MaterialIcon name="edit" class="text-lg" /></button>
                                        <button @click="hapus(s)" class="btn-icon btn-icon-danger" title="Hapus"><MaterialIcon name="delete" class="text-lg" /></button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="siswaTersaring.length === 0">
                                <td colspan="8" class="px-4 py-6 text-center text-neutral-400">Belum ada data siswa.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <FormModal :show="showFormModal" :editing="editing" @close="showFormModal = false" />
        <ImportFileModal
            :show="showImportModal"
            title="Impor Data Siswa"
            import-route="admin.siswa.import"
            @close="showImportModal = false"
        />
    </AppLayout>
</template>
