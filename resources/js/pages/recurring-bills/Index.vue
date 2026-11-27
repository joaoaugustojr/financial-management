<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import RecurringBillController from '@/actions/App/Http/Controllers/RecurringBillController';
import RecurringBillEditor from '@/components/recurring-bills/RecurringBillEditor.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { categoryIcon } from '@/lib/categoryIcons';
import { formatMoney } from '@/lib/money';
import { formatMonth } from '@/lib/months';
import { paymentKinds } from '@/lib/paymentKinds';
import type { Category } from '@/types/categories';
import type { PaymentSource } from '@/types/paymentSources';
import type { Person } from '@/types/people';
import type { RecurringBill } from '@/types/recurringBills';

const props = defineProps<{
    bills: RecurringBill[];
    categories: Category[];
    people: Person[];
    paymentSources: PaymentSource[];
}>();

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.bills.find((b) => b.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId, 'bill-editor');

const activeCount = computed(
    () => props.bills.filter((b) => b.isActive).length,
);

const activeTotal = computed(() =>
    props.bills
        .filter((b) => b.isActive)
        .reduce((sum, b) => sum + b.expectedCents, 0),
);

const period = (bill: RecurringBill) =>
    bill.endsMonth
        ? `${formatMonth(bill.startsMonth)} a ${formatMonth(bill.endsMonth)}`
        : `desde ${formatMonth(bill.startsMonth)}`;

const toggle = (bill: RecurringBill, active: boolean) =>
    router.patch(
        RecurringBillController.toggle.url(bill.id),
        { active },
        { preserveScroll: true },
    );
</script>

<template>
    <Head title="Contas recorrentes" />

    <RegistryHeader
        title="Contas recorrentes"
        description="Energia, internet, escola… Entram sozinhas em todo mês aberto enquanto estiverem ativas."
    >
        <template #actions>
            <Button @click="openEditor(null)">
                <Plus />
                Nova conta recorrente
            </Button>
        </template>
    </RegistryHeader>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <Card class="min-w-0 gap-0 py-0 lg:flex-1">
            <CardHeader class="py-5">
                <CardTitle>Contas recorrentes</CardTitle>
                <CardDescription class="mt-1">
                    {{ activeCount }}
                    {{ activeCount === 1 ? 'ativa' : 'ativas' }} ·
                    {{ formatMoney(activeTotal) }} por mês
                </CardDescription>
            </CardHeader>
            <ul class="border-t border-border">
                <li
                    v-for="bill in bills"
                    :key="bill.id"
                    :class="[
                        'flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-border px-6 py-3 last:border-b-0',
                        bill.id === editingId ? 'bg-accent' : 'hover:bg-muted',
                        !bill.isActive && 'opacity-60',
                    ]"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary"
                    >
                        <component
                            :is="categoryIcon(bill.categoryIcon)"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-medium">
                            {{ bill.name }}
                            <span
                                v-if="bill.personName"
                                class="font-normal text-muted-foreground"
                                >· para {{ bill.personName }}</span
                            >
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground"
                        >
                            <span
                                >{{ bill.categoryName }} ·
                                {{ bill.subcategoryName }}</span
                            >
                            <span aria-hidden="true">·</span>
                            <span class="inline-flex items-center gap-1">
                                <component
                                    :is="paymentKinds[bill.paymentKind].icon"
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                {{ bill.paymentSourceName }}, dia
                                {{ bill.dueDay }}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span>{{ period(bill) }}</span>
                        </div>
                    </div>
                    <span class="font-medium tabular-nums">{{
                        formatMoney(bill.expectedCents)
                    }}</span>
                    <div class="flex items-center gap-2">
                        <Switch
                            :model-value="bill.isActive"
                            :aria-label="`Ativa: ${bill.name}`"
                            @update:model-value="toggle(bill, $event)"
                        />
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="`Editar ${bill.name}`"
                            @click="openEditor(bill.id)"
                        >
                            <Pencil />
                        </Button>
                    </div>
                </li>
                <li
                    v-if="bills.length === 0"
                    class="px-6 py-10 text-center text-muted-foreground"
                >
                    Nenhuma conta recorrente ainda. Crie a primeira ao lado.
                </li>
            </ul>
        </Card>

        <aside
            id="bill-editor"
            class="scroll-mt-20 lg:sticky lg:top-24 lg:w-96"
        >
            <RecurringBillEditor
                :bill="editing"
                :categories="categories"
                :people="people"
                :payment-sources="paymentSources"
                @deleted="editingId = null"
            />
        </aside>
    </div>
</template>
