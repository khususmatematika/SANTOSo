<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmDialog from '@/Components/BankSoal/ui/ConfirmDialog.vue';
import FlashToasts from '@/Components/BankSoal/ui/FlashToasts.vue';
import { navFor, roleLabels } from '@/Composables/BankSoal/nav';
import type { RoleKey } from '@/types/bank-soal';

const page = usePage();

const bs = computed<any>(() => page.props.bs ?? {});
const activeRole = computed<RoleKey | null>(() => bs.value.active_role ?? null);
const context = computed<any>(() => bs.value.context ?? { period: null, periods: [] });
const groups = computed(() => navFor(activeRole.value));
const items = computed(() => groups.value.flatMap((g) => g.items));
const path = computed(() => page.url.split('?')[0]);

function aktif(item: { href: string; match?: string }): boolean {
    const base = item.match ?? item.href;
    return path.value === item.href || path.value.startsWith(`${base}/`) || (item.match !== undefined && path.value.startsWith(item.match));
}

function gantiPeriode(event: Event): void {
    const id = Number((event.target as HTMLSelectElement).value);
    router.post('/bank-soal/semester/switch', { period_id: id }, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Bank Soal">
        <div class="bs-app">
            <div class="card mb-5 p-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="mr-auto">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-faint">Modul</p>
                        <p class="text-base font-bold text-ink">Bank Soal</p>
                    </div>

                    <span v-if="activeRole" class="rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700">{{ roleLabels[activeRole] }}</span>

                    <select
                        v-if="context.periods?.length"
                        class="input !w-auto !py-1.5 text-xs"
                        :value="context.period?.id ?? ''"
                        aria-label="Periode asesmen"
                        @change="gantiPeriode"
                    >
                        <option v-for="p in context.periods" :key="p.id" :value="p.id">{{ p.label }}</option>
                    </select>


                </div>

                <nav v-if="items.length" class="-mb-1 mt-3 flex gap-1 overflow-x-auto border-t border-line pt-3" aria-label="Menu Bank Soal">
                    <Link
                        v-for="item in items"
                        :key="item.href"
                        :href="item.href"
                        class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition"
                        :class="aktif(item) ? 'bg-primary-50 text-primary-700' : 'text-ink-soft hover:bg-surface-2 hover:text-ink'"
                    >
                        <component :is="item.icon" class="size-4" />
                        {{ item.label }}
                    </Link>
                </nav>
            </div>

            <slot />

            <FlashToasts />
            <ConfirmDialog />
        </div>
    </AppLayout>
</template>
