<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import InstallmentPlanEditor from '@/components/installment-plans/InstallmentPlanEditor.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { categoryIcon } from '@/lib/categoryIcons';
import { formatMoney } from '@/lib/money';
import { formatMonth } from '@/lib/months';
import type { Category } from '@/types/categories';
import type {
    InstallmentOrigin,
    InstallmentPlan,
} from '@/types/installmentPlans';
import type { PaymentSource } from '@/types/paymentSources';
import type { Person } from '@/types/people';

const props = defineProps<{
    plans: InstallmentPlan[];
    categories: Category[];
    people: Person[];
    paymentSources: PaymentSource[];
}>();

type Filter = 'all' | 'manual' | 'card';
const filter = ref<Filter>('all');
const filters: { value: Filter; label: string }[] = [
    { value: 'all', label: 'Todos' },
    { value: 'manual', label: 'Manuais' },
    { value: 'card', label: 'Cartão' },
];

const visible = computed(() =>
    props.plans.filter(
        (plan) =>
            filter.value === 'all' ||
            (filter.value === 'manual') === (plan.origin === 'manual'),
    ),
);

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.plans.find((p) => p.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId, 'plan-editor');

const originLabel: Record<InstallmentOrigin, string> = {
    manual: 'Manual',
    card: 'Cartão',
    invoice_split: 'Parcelamento de fatura',
};

const progress = (plan: InstallmentPlan) =>
    Math.round((plan.dueCount / plan.installmentsCount) * 100);
</script>

<template>
    <Head title="Parcelamentos" />

    <RegistryHeader
        title="Parcelamentos"
        description="Manuais geram uma conta por mês. Os de cartão nascem na importação da fatura e ficam dentro dela."
    >
        <template #actions>
            <Button @click="openEditor(null)">
                <Plus />
                Novo parcelamento manual
            </Button>
        </template>
    </RegistryHeader>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <Card class="min-w-0 gap-0 py-0 lg:flex-1">
            <CardHeader
                class="flex flex-row flex-wrap items-center justify-between gap-4 py-5"
            >
                <div>
                    <CardTitle>Parcelamentos</CardTitle>
                    <CardDescription class="mt-1"
                        >{{ visible.length }} no filtro</CardDescription
                    >
                </div>
                <div
                    role="radiogroup"
                    aria-label="Origem"
                    class="inline-flex h-9 items-center gap-0.5 rounded-lg bg-muted p-0.5"
                >
                    <button
                        v-for="option in filters"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="filter === option.value"
                        :class="[
                            'h-8 rounded-md px-3 text-sm font-medium transition-colors',
                            filter === option.value
                                ? 'bg-card text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="filter = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </CardHeader>
            <ul class="border-t border-border">
                <li
                    v-for="plan in visible"
                    :key="plan.id"
                    :class="[
                        'flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-border px-6 py-3 last:border-b-0',
                        plan.id === editingId ? 'bg-accent' : 'hover:bg-muted',
                    ]"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary"
                    >
                        <component
                            :is="categoryIcon(plan.categoryIcon)"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 font-medium">
                            <span class="truncate">{{ plan.name }}</span>
                            <Badge
                                :variant="
                                    plan.origin === 'manual'
                                        ? 'outline'
                                        : 'secondary'
                                "
                                >{{ originLabel[plan.origin] }}</Badge
                            >
                        </div>
                        <div class="text-sm text-muted-foreground">
                            {{ plan.categoryName }} ·
                            {{ plan.subcategoryName }} ·
                            {{ plan.paymentSourceName
                            }}<template v-if="plan.personName">
                                · para {{ plan.personName }}</template
                            >
                        </div>
                    </div>
                    <div class="flex w-48 items-center gap-2">
                        <div
                            class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                            role="progressbar"
                            :aria-valuenow="plan.dueCount"
                            aria-valuemin="0"
                            :aria-valuemax="plan.installmentsCount"
                            :aria-label="`${plan.dueCount} de ${plan.installmentsCount} parcelas`"
                        >
                            <div
                                class="h-full rounded-full bg-foreground"
                                :style="{ width: `${progress(plan)}%` }"
                            ></div>
                        </div>
                        <span
                            class="w-14 text-right text-sm text-muted-foreground tabular-nums"
                            >{{ plan.dueCount || '—' }}/{{
                                plan.installmentsCount
                            }}</span
                        >
                    </div>
                    <div class="w-32 text-right">
                        <div class="font-medium tabular-nums">
                            {{ formatMoney(plan.installmentCents) }}
                        </div>
                        <div class="text-xs text-muted-foreground">
                            até {{ formatMonth(plan.lastMonth) }}
                        </div>
                    </div>
                    <Button
                        v-if="plan.origin === 'manual'"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Editar ${plan.name}`"
                        @click="openEditor(plan.id)"
                    >
                        <Pencil />
                    </Button>
                    <span v-else class="size-8" aria-hidden="true"></span>
                </li>
                <li
                    v-if="visible.length === 0"
                    class="px-6 py-10 text-center text-muted-foreground"
                >
                    Nenhum parcelamento aqui.
                </li>
            </ul>
        </Card>

        <aside
            id="plan-editor"
            class="scroll-mt-20 lg:sticky lg:top-24 lg:w-96"
        >
            <InstallmentPlanEditor
                :plan="editing"
                :categories="categories"
                :people="people"
                :payment-sources="paymentSources"
                @deleted="editingId = null"
            />
        </aside>
    </div>
</template>
