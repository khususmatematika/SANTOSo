<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';

// Navigasi satu menu "Eligible": potensi, prestasi, nilai semester lalu, dan impor/pengaturan (admin).
const page = usePage();
const roles = computed(() => page.props.auth?.user?.roles ?? []);
const tabs = computed(() => {
    const r = roles.value;
    const t = [{ label: 'Potensi Eligible', route: 'eligible.index', cocok: ['eligible.index'], icon: 'workspace_premium' }];
    if (r.includes('bk') || r.includes('admin') || r.includes('admin_kurikulum')) t.push({ label: 'Eligible + Prestasi', route: 'eligible-prestasi.index', cocok: ['eligible-prestasi.*'], icon: 'military_tech' });
    t.push({ label: 'Nilai Semester Lalu', route: 'nilai-lama.index', cocok: ['nilai-lama.index'], icon: 'history_edu' });
    if (r.includes('admin') || r.includes('admin_kurikulum')) t.push({ label: 'Impor & Pengaturan', route: 'admin.nilai-lama.index', cocok: ['admin.nilai-lama.*'], icon: 'upload_file' });
    return t;
});
const aktif = (t) => t.cocok.some((c) => route().current(c));
</script>

<template>
    <nav class="-mx-1 flex gap-1 overflow-x-auto border-b border-neutral-200 px-1">
        <Link v-for="t in tabs" :key="t.route" :href="route(t.route)" class="inline-flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2 text-sm font-medium transition" :class="aktif(t) ? 'border-primary-900 text-primary-900' : 'border-transparent text-neutral-500 hover:text-neutral-800'">
            <MaterialIcon :name="t.icon" class="text-lg" />{{ t.label }}
        </Link>
    </nav>
</template>
