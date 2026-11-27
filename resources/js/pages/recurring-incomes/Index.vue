<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CircleArrowDown, Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import RecurringIncomeController from '@/actions/App/Http/Controllers/RecurringIncomeController';
import RecurringIncomeEditor from '@/components/recurring-incomes/RecurringIncomeEditor.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import RegistrySplit from '@/components/registry/RegistrySplit.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { formatMoney } from '@/lib/money';
import { formatPeriod } from '@/lib/months';
import type { RecurringIncomeData } from '@/types/generated';

const props = defineProps<{ incomes: RecurringIncomeData[] }>();

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.incomes.find((i) => i.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId);

const activeTotal = computed(() =>
    props.incomes
        .filter((i) => i.isActive)
        .reduce((sum, i) => sum + i.expectedCents, 0),
);

const toggle = (income: RecurringIncomeData, active: boolean) =>
    router.patch(
        RecurringIncomeController.active.url(income.id),
        { active },
        { preserveScroll: true },
    );
</script>

<template>
    <Head title="Receitas" />

    <RegistryHeader
        title="Receitas recorrentes"
        description="Salário, contrato fixo… Entram sozinhas em todo mês aberto. Serviços extras são lançados no próprio mês."
    >
        <template #actions>
            <Button @click="openEditor(null)">
                <Plus />
                Nova receita
            </Button>
        </template>
    </RegistryHeader>

    <RegistrySplit>
        <Card class="gap-0 py-0">
            <CardHeader class="py-5">
                <CardTitle>Receitas recorrentes</CardTitle>
                <CardDescription class="mt-1">
                    {{ formatMoney(activeTotal) }} por mês nas ativas
                </CardDescription>
            </CardHeader>
            <ul class="border-t border-border">
                <li
                    v-for="income in incomes"
                    :key="income.id"
                    :class="[
                        'flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-border px-6 py-3 last:border-b-0',
                        income.id === editingId
                            ? 'bg-accent'
                            : 'hover:bg-muted',
                        !income.isActive && 'opacity-60',
                    ]"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-positive-soft text-positive"
                    >
                        <CircleArrowDown class="size-4" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-medium">
                            {{ income.name }}
                        </div>
                        <div class="text-sm text-muted-foreground">
                            Todo dia {{ income.dayOfMonth }} ·
                            {{
                                formatPeriod(
                                    income.startsMonth,
                                    income.endsMonth,
                                )
                            }}
                        </div>
                    </div>
                    <span class="font-medium tabular-nums">{{
                        formatMoney(income.expectedCents)
                    }}</span>
                    <div class="flex items-center gap-2">
                        <Switch
                            :model-value="income.isActive"
                            :aria-label="`Ativa: ${income.name}`"
                            @update:model-value="toggle(income, $event)"
                        />
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="`Editar ${income.name}`"
                            @click="openEditor(income.id)"
                        >
                            <Pencil />
                        </Button>
                    </div>
                </li>
                <li
                    v-if="incomes.length === 0"
                    class="px-6 py-10 text-center text-muted-foreground"
                >
                    Nenhuma receita recorrente ainda.
                </li>
            </ul>
        </Card>

        <template #editor>
            <RecurringIncomeEditor
                :income="editing"
                @deleted="editingId = null"
            />
        </template>
    </RegistrySplit>
</template>
