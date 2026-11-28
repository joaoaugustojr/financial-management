<script setup lang="ts">
import { Users } from '@lucide/vue';
import { computed } from 'vue';
import { formatMoney } from '@/lib/money';
import type { BillData } from '@/types/generated';

const props = defineProps<{ bills: BillData[] }>();

const people = computed(() => {
    const totals = new Map<string, { cents: number; count: number }>();

    for (const bill of props.bills) {
        const name = bill.classification.personName;

        if (!name) {
            continue;
        }

        const entry = totals.get(name) ?? { cents: 0, count: 0 };
        entry.cents += bill.paidCents ?? bill.expectedCents;
        entry.count += 1;
        totals.set(name, entry);
    }

    return [...totals.entries()].map(([name, entry]) => ({ name, ...entry }));
});
</script>

<template>
    <section
        v-if="people.length > 0"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <h2
            class="flex items-center gap-2 px-6 py-4 text-base font-semibold tracking-tight"
        >
            <span
                class="flex size-8 items-center justify-center rounded-lg bg-secondary"
            >
                <Users class="size-4" aria-hidden="true" />
            </span>
            Por pessoa
        </h2>
        <ul class="border-t border-border">
            <li
                v-for="person in people"
                :key="person.name"
                class="flex items-center justify-between gap-4 border-b border-border px-6 py-3 last:border-b-0"
            >
                <span class="min-w-0">
                    <span class="block truncate font-medium">{{
                        person.name
                    }}</span>
                    <span class="block text-sm text-muted-foreground"
                        >{{ person.count }}
                        {{ person.count === 1 ? 'conta' : 'contas' }}</span
                    >
                </span>
                <span class="font-medium tabular-nums">{{
                    formatMoney(person.cents)
                }}</span>
            </li>
        </ul>
    </section>
</template>
