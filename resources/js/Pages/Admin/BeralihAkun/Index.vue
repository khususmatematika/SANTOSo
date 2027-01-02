<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

const props = defineProps({
    pengguna: Object,
    filters: Object,
    roleOptions: Array,
});

const q = ref(props.filters.q ?? '');
const role = ref(props.filters.role ?? '');
const sedangBeralih = ref(null);

const roleLabels = {
    admin: 'Admin',
    guru: 'Guru',
    tatib: 'Tatib',
    bk: 'BK',
    piket: 'Piket',
    admin_kurikulum: 'Admin Kurikulum',
    admin_kesiswaan: 'Admin Kesiswaan',
    kepala_sekolah: 'Kepala Sekolah',
    siswa: 'Siswa',
    orang_tua: 'Orang Tua',
};

const roleWarna = {
    guru: 'bg-primary-50 text-primary-800',
    tatib: 'bg-amber-50 text-amber-700',
    bk: 'bg-purple-50 text-purple-700',
    piket: 'bg-sky-50 text-sky-700',
    admin_kurikulum: 'bg-indigo-50 text-indigo-700',
    admin_kesiswaan: 'bg-indigo-50 text-indigo-700',
    kepala_sekolah: 'bg-rose-50 text-rose-700',
    siswa: 'bg-emerald-50 text-emerald-700',
    orang_tua: 'bg-teal-50 text-teal-700',
};

let timer = null;
function cari() {
    router.get(route('admin.beralih-akun.index'), { q: q.value || undefined, role: role.value || undefined }, { preserveState: true, replace: true });
}
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(cari, 350);
});
watch(role, cari);

function masuk(u) {
    if (!u.bisa_dimasuki) return;
    if (!confirm(`Masuk sebagai "${u.nama}"?\n\nAnda akan melihat aplikasi persis seperti akun ini. Anda bisa kembali ke akun admin kapan saja lewat banner di bagian atas.`)) return;
    sedangBeralih.value = u.id;
    router.post(route('admin.beralih-akun.masuk', u.id), {}, { onFinish: () => (sedangBeralih.value = null) });
}

function inisial(nama) {
    return (nama || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((s) => s[0]).join('').toUpperCase();
}
</script>

<template>
    <AppLayout title="Beralih Akun">
        <div class="space-y-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">Beralih Akun</h1>
                <p class="mt-1 text-sm text-neutral-500">Masuk sebagai guru, tatib, siswa, atau orang tua untuk membantu atau memeriksa tampilannya. Semua peralihan tercatat di Audit Trail.</p>
            </div>

            <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                <MaterialIcon name="info" class="shrink-0 text-xl" />
                <p>Selama beralih akun, semua tindakan dilakukan atas nama pengguna tersebut. Gunakan hanya untuk bantuan atau pengecekan, lalu klik <strong>Kembali ke Admin</strong> pada banner di atas halaman.</p>
            </div>

            <div class="card p-4">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <MaterialIcon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />
                        <input v-model="q" type="search" class="input-field pl-10" placeholder="Cari nama, username, atau email..." />
                    </div>
                    <select v-model="role" class="input-field sm:w-52">
                        <option value="">Semua role</option>
                        <option v-for="r in roleOptions" :key="r" :value="r">{{ roleLabels[r] }}</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="u in pengguna.data" :key="u.id" class="card flex items-center gap-3 p-4 transition-shadow hover:shadow-card-hover">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-900 text-sm font-semibold text-white">{{ inisial(u.nama) }}</div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-neutral-900">{{ u.nama }}</p>
                        <p class="truncate text-xs text-neutral-500">@{{ u.username }}</p>
                        <div class="mt-1.5 flex flex-wrap gap-1">
                            <span v-for="r in u.roles" :key="r" class="badge" :class="roleWarna[r] ?? 'bg-neutral-100 text-neutral-600'">{{ roleLabels[r] ?? r }}</span>
                            <span v-if="u.status !== 'aktif'" class="badge bg-red-50 text-danger">Nonaktif</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn-action shrink-0"
                        :disabled="!u.bisa_dimasuki || sedangBeralih === u.id"
                        :class="!u.bisa_dimasuki ? 'cursor-not-allowed opacity-40' : ''"
                        :title="u.bisa_dimasuki ? 'Masuk sebagai ' + u.nama : 'Tidak dapat dimasuki'"
                        @click="masuk(u)"
                    >
                        <MaterialIcon name="switch_account" class="text-base" />
                        {{ sedangBeralih === u.id ? 'Masuk...' : 'Masuk' }}
                    </button>
                </div>
            </div>

            <p v-if="pengguna.data.length === 0" class="py-10 text-center text-sm text-neutral-400">Tidak ada pengguna yang cocok.</p>

            <div v-if="pengguna.last_page > 1" class="flex flex-wrap items-center justify-center gap-1">
                <template v-for="(l, i) in pengguna.links" :key="i">
                    <Link v-if="l.url" :href="l.url" preserve-scroll class="rounded-lg border px-3 py-1.5 text-sm" :class="l.active ? 'border-primary-900 bg-primary-900 text-white' : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'" v-html="l.label" />
                    <span v-else class="rounded-lg px-3 py-1.5 text-sm text-neutral-300" v-html="l.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
