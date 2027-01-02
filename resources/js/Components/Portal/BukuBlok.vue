<script setup>
import MaterialIcon from '@/Components/UI/MaterialIcon.vue';
defineProps({ blok: { type: Array, default: () => [] } });
</script>

<template>
    <div class="space-y-4">
        <template v-for="(x, i) in blok" :key="i">
            <h3 v-if="x.sub" class="pt-1 text-sm font-bold uppercase tracking-wide text-primary-800">{{ x.sub }}</h3>
            <p v-else-if="x.p">{{ x.p }}</p>
            <div v-else-if="x.info" class="flex gap-2.5 rounded-xl border border-blue-200 bg-blue-50 p-3.5 text-sm text-blue-900">
                <MaterialIcon name="info" class="mt-0.5 shrink-0 text-lg" /><p>{{ x.info }}</p>
            </div>
            <ol v-else-if="x.ol" class="space-y-2.5">
                <li v-for="(it, n) in x.ol" :key="n" class="flex gap-3">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-800">{{ n + 1 }}</span>
                    <div class="min-w-0">
                        <p>{{ typeof it === 'string' ? it : it.t }}</p>
                        <ul v-if="it.sub" class="mt-1.5 space-y-1 border-l-2 border-primary-100 pl-3 text-sm">
                            <li v-for="(s, k) in it.sub" :key="k">{{ s }}</li>
                        </ul>
                    </div>
                </li>
            </ol>
            <ul v-else-if="x.ul" class="space-y-2">
                <li v-for="(it, n) in x.ul" :key="n" class="flex gap-2.5"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary-500"></span><span>{{ it }}</span></li>
            </ul>
            <div v-else-if="x.chips" class="flex flex-wrap gap-2">
                <span v-for="c in x.chips" :key="c" class="rounded-full border border-primary-100 bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-900">{{ c }}</span>
            </div>
            <div v-else-if="x.tabel" class="overflow-hidden rounded-xl border border-neutral-200">
                <table class="w-full text-sm">
                    <thead class="bg-neutral-50 text-left text-xs font-bold uppercase tracking-wide text-neutral-500"><tr><th v-for="h in x.tabel.kepala" :key="h" class="px-4 py-2.5">{{ h }}</th></tr></thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="(r, n) in x.tabel.baris" :key="n"><td v-for="(c, k) in r" :key="k" class="px-4 py-2.5 align-top" :class="k === 0 ? 'w-2/5 font-semibold text-neutral-900' : ''">{{ c }}</td></tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
