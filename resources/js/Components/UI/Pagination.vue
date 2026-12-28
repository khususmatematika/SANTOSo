<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, default: () => [] },
});
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center justify-center gap-1 py-3">
        <template v-for="(l, i) in links" :key="i">
            <Link
                v-if="l.url"
                :href="l.url"
                preserve-scroll
                class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-lg border px-3 text-sm font-medium transition-colors"
                :class="l.active ? 'border-primary-900 bg-primary-900 text-white shadow-sm' : 'border-neutral-200 bg-white text-neutral-600 hover:border-primary-200 hover:bg-primary-50 hover:text-primary-900'"
                v-html="l.label"
            />
            <span v-else class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-lg border border-neutral-100 bg-neutral-50 px-3 text-sm text-neutral-300" v-html="l.label" />
        </template>
    </nav>
</template>
