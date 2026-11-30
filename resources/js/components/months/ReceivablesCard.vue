<script setup lang="ts">
import { Users } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import type { CardStatementData } from '@/types/generated';

const props = defineProps<{ statements: CardStatementData[] }>();

const people = computed(() => {
    const totals = new Map<string, { cents: number; count: number }>();

    for (const share of props.statements.flatMap(
        (statement) => statement.thirdParties,
    )) {
        const entry = totals.get(share.personName) ?? { cents: 0, count: 0 };
        entry.cents += share.totalCents;
        entry.count += share.transactionsCount;
        totals.set(share.personName, entry);
    }

    return [...totals.entries()]
        .map(([name, entry]) => ({ name, ...entry }))
        .sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'));
});

const totalCents = computed(() =>
    people.value.reduce((sum, person) => sum + person.cents, 0),
);
</script>

<template>
    <section
        v-if="people.length > 0"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <div class="flex items-center justify-between gap-4 px-6 py-4">
            <h2
                class="flex items-center gap-2 text-base font-semibold tracking-tight"
            >
                <IconTile :icon="Users" class="size-8" />
                A receber neste mês
            </h2>
            <span class="font-medium tabular-nums">{{
                formatMoney(totalCents)
            }}</span>
        </div>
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
                        >{{
                            plural(person.count, 'lançamento', 'lançamentos')
                        }}
                        no cartão</span
                    >
                </span>
                <span class="font-medium tabular-nums">{{
                    formatMoney(person.cents)
                }}</span>
            </li>
        </ul>
    </section>
</template>
