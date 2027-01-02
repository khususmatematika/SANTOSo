<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
import SiswaPicker from '@/Components/Pengguna/SiswaPicker.vue';

const props = defineProps({
    show: Boolean,
    editing: Object,
    roles: Array,
    siswaOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const labelRole = {
    admin: 'Admin Utama',
    admin_kurikulum: 'Admin Kurikulum',
    admin_kesiswaan: 'Admin Kesiswaan',
    guru: 'Guru',
    tatib: 'Petugas Tatib',
    bk: 'Guru BK',
    piket: 'Piket KBM',
    ekstra_bi: 'Ekstra dan BI',
    kepala_sekolah: 'Kepala Sekolah',
    siswa: 'Siswa',
    orang_tua: 'Orang Tua',
};

const form = useForm({
    username: '',
    nip: '',
    nama: '',
    email: '',
    password: '',
    roles: [],
    siswa_ids: [],
    status: 'aktif',
});

const tampilSandi = ref(false);

const portal = computed(() => form.roles.includes('siswa') || form.roles.includes('orang_tua'));

watch(
    () => props.show,
    (val) => {
        if (!val) return;
        form.clearErrors();
        if (props.editing) {
            form.username = props.editing.username;
            form.nip = props.editing.nip ?? '';
            form.nama = props.editing.nama;
            form.email = props.editing.email;
            form.password = '';
            form.roles = [...(props.editing.roles ?? [])];
            form.siswa_ids = [...(props.editing.siswa_ids ?? [])];
            form.status = props.editing.status;
        } else {
            form.reset();
            form.status = 'aktif';
            form.roles = [];
            form.siswa_ids = [];
        }
    }
);

// Siswa/Orang Tua tidak boleh digabung dengan role lain.
function toggleRole(r) {
    const ada = form.roles.includes(r);
    if (ada) {
        form.roles = form.roles.filter((x) => x !== r);
        return;
    }
    if (r === 'siswa' || r === 'orang_tua') {
        form.roles = [r];
    } else {
        form.roles = [...form.roles.filter((x) => x !== 'siswa' && x !== 'orang_tua'), r];
    }
    if (!(r === 'siswa' || r === 'orang_tua')) form.siswa_ids = [];
}

function submit() {
    if (props.editing) {
        form.put(route('admin.pengguna.update', props.editing.id), { onSuccess: () => emit('close') });
    } else {
        form.post(route('admin.pengguna.store'), { onSuccess: () => emit('close') });
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-neutral-900/50 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="card flex max-h-[92vh] w-full flex-col rounded-b-none shadow-xl sm:max-w-lg sm:rounded-b-xl">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700"><MaterialIcon :name="editing ? 'edit' : 'person_add'" /></span>
                    <h2 class="text-lg font-semibold text-neutral-900">{{ editing ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h2>
                </div>
                <button type="button" class="btn-ghost !px-2" aria-label="Tutup" @click="$emit('close')"><MaterialIcon name="close" /></button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Username</label>
                        <input v-model="form.username" type="text" class="input-field mt-1" />
                        <p v-if="form.errors.username" class="mt-1 text-xs text-red-600">{{ form.errors.username }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700">Nama</label>
                        <input v-model="form.nama" type="text" class="input-field mt-1" />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-red-600">{{ form.errors.nama }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-neutral-700">Email</label>
                    <input v-model="form.email" type="email" class="input-field mt-1" />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-neutral-700">Password <span v-if="editing" class="font-normal text-neutral-400">(kosongkan jika tidak diubah)</span></label>
                    <div class="relative mt-1">
                        <input v-model="form.password" :type="tampilSandi ? 'text' : 'password'" class="input-field pr-10" />
                        <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3 text-neutral-400 hover:text-neutral-600" :aria-label="tampilSandi ? 'Sembunyikan password' : 'Tampilkan password'" @click="tampilSandi = !tampilSandi">
                            <MaterialIcon :name="tampilSandi ? 'visibility_off' : 'visibility'" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-neutral-700">Role <span class="font-normal text-neutral-400">(boleh lebih dari satu, mis. Guru + Petugas Tatib)</span></label>
                    <div class="mt-1 grid grid-cols-1 gap-2 min-[420px]:grid-cols-2">
                        <label v-for="r in roles" :key="r" class="flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-sm transition-colors" :class="form.roles.includes(r) ? 'border-primary-500 bg-primary-50 text-primary-900' : 'border-neutral-200 text-neutral-700 hover:bg-neutral-50'">
                            <input type="checkbox" :checked="form.roles.includes(r)" class="rounded border-neutral-300 text-primary-700 focus:ring-primary-700/30" @change="toggleRole(r)" />
                            {{ labelRole[r] ?? r }}
                        </label>
                    </div>
                    <p v-if="form.errors.roles" class="mt-1 text-xs text-red-600">{{ form.errors.roles }}</p>
                </div>

                <p v-if="form.roles.some((r) => r !== 'siswa' && r !== 'orang_tua')" class="rounded-lg bg-neutral-50 px-3 py-2 text-xs text-neutral-600">
                    <b>NIP</b> terisi otomatis dari username: bila username berupa angka maka itu NIP-nya, bila berupa nama maka NIP kosong.
                </p>

                <div v-if="portal">
                    <label class="block text-sm font-medium text-neutral-700">
                        {{ form.roles.includes('siswa') ? 'Data Siswa' : 'Anak (siswa) yang dipantau' }}
                    </label>
                    <SiswaPicker v-model="form.siswa_ids" :options="siswaOptions" :single="form.roles.includes('siswa')" class="mt-1" />
                    <p v-if="form.errors.siswa_ids" class="mt-1 text-xs text-red-600">{{ form.errors.siswa_ids }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-neutral-700">Status</label>
                    <select v-model="form.status" class="input-field mt-1">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    <p v-if="form.errors.status" class="mt-1 text-xs text-red-600">{{ form.errors.status }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-neutral-200 bg-neutral-50/60 px-5 py-3">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="button" class="btn-primary" :disabled="form.processing" @click="submit">Simpan</button>
            </div>
        </div>
    </div>
</template>
