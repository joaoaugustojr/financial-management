<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowUpCircle,
    CalendarPlus,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronsDownUp,
    ChevronsUpDown,
    Plus,
    RefreshCw,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import MonthController from '@/actions/App/Http/Controllers/MonthController';
import MonthPicker from '@/components/forms/MonthPicker.vue';
import BillEditor from '@/components/months/BillEditor.vue';
import CategoryBills from '@/components/months/CategoryBills.vue';
import DeferredStatementCard from '@/components/months/DeferredStatementCard.vue';
import IncomeEditor from '@/components/months/IncomeEditor.vue';
import IncomesCard from '@/components/months/IncomesCard.vue';
import MonthOverview from '@/components/months/MonthOverview.vue';
import PeopleCard from '@/components/months/PeopleCard.vue';
import ReceivablesCard from '@/components/months/ReceivablesCard.vue';
import SettleSection from '@/components/months/SettleSection.vue';
import SplitStatementDialog from '@/components/months/SplitStatementDialog.vue';
import StatementCard from '@/components/months/StatementCard.vue';
import UndoMonthOpeningButton from '@/components/months/UndoMonthOpeningButton.vue';
import EditorDialog from '@/components/registry/EditorDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useRegistryEditor } from '@/composables/useRegistryEditor';
import { formatMonthTitle, monthName } from '@/lib/dates';
import type {
    BillData,
    CardStatementData,
    CategoryData,
    ExpenseGroupData,
    IncomeData,
    MonthSummaryData,
    PaymentSourceData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    month: string;
    previousMonth: string;
    nextMonth: string;
    isOpen: boolean;
    bills: BillData[];
    expenseGroups: ExpenseGroupData[];
    incomes: IncomeData[];
    statements: CardStatementData[];
    summary: MonthSummaryData;
    categories: CategoryData[];
    people: PersonData[];
    paymentSources: PaymentSourceData[];
}>();

const title = computed(() => formatMonthTitle(props.month));
const selectedMonth = computed({
    get: () => props.month,
    set: (month: string) => {
        if (month && month !== props.month) {
            router.visit(MonthController.show(month));
        }
    },
});

const purchasesOf = computed(() => monthName(props.previousMonth));

const groups = computed(() => props.expenseGroups);

const collapsed = ref(new Set<string>());
const setOpen = (name: string, open: boolean) => {
    const next = new Set(collapsed.value);

    if (open) {
        next.delete(name);
    } else {
        next.add(name);
    }

    collapsed.value = next;
};
const expandAll = () => (collapsed.value = new Set());
const collapseAll = () =>
    (collapsed.value = new Set(groups.value.map((group) => group.key)));

const billEditor = useRegistryEditor(() => props.bills);
const incomeEditor = useRegistryEditor(() => props.incomes);
const isBillEditorOpen = billEditor.isOpen;
const isIncomeEditorOpen = incomeEditor.isOpen;
const editingBill = billEditor.editing;
const editingIncome = incomeEditor.editing;

const cards = computed(() =>
    props.paymentSources
        .filter((source) => source.kind === 'credit_card')
        .map((card) => ({
            card,
            statement:
                props.statements.find(
                    (statement) => statement.paymentSourceId === card.id,
                ) ?? null,
        }))
        .filter(
            ({ card, statement }) =>
                statement || (card.importsStatements && !card.archived),
        ),
);

const statementEditor = useRegistryEditor(() => props.statements);
const isStatementEditorOpen = statementEditor.isOpen;
const payingStatement = statementEditor.editing;
const splitEditor = useRegistryEditor(() => props.statements);
const isSplitEditorOpen = splitEditor.isOpen;
const splittingStatement = splitEditor.editing;
const splitStatements = computed(() =>
    props.statements.filter((statement) => statement.downPaymentCents !== null),
);

const isOpening = ref(false);
const openMonth = () =>
    router.post(
        MonthController.store.url(),
        { month: props.month },
        {
            preserveScroll: true,
            onStart: () => (isOpening.value = true),
            onFinish: () => (isOpening.value = false),
        },
    );
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="flex flex-wrap items-end justify-between gap-4 pb-2">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Mês de pagamento · compras de {{ purchasesOf }}
                </p>
                <div class="mt-1 flex flex-wrap items-center gap-4">
                    <h1>
                        <MonthPicker v-model="selectedMonth">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="-mx-2 flex items-center gap-2 rounded-lg px-2 text-3xl font-semibold tracking-tight hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                                    :aria-label="`${title}, escolher outro mês`"
                                >
                                    {{ title }}
                                    <ChevronDown
                                        class="size-5 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </button>
                            </template>
                        </MonthPicker>
                    </h1>
                    <div class="flex gap-1.5">
                        <Button variant="outline" size="icon-sm" as-child>
                            <Link
                                :href="MonthController.show(previousMonth)"
                                aria-label="Mês anterior"
                            >
                                <ChevronLeft />
                            </Link>
                        </Button>
                        <Button variant="outline" size="icon-sm" as-child>
                            <Link
                                :href="MonthController.show(nextMonth)"
                                aria-label="Próximo mês"
                            >
                                <ChevronRight />
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
            <div v-if="isOpen" class="flex flex-wrap gap-2">
                <UndoMonthOpeningButton
                    :month="month"
                    :title="title"
                    :bills="bills"
                    :incomes="incomes"
                    :statements="statements"
                />
                <Button
                    variant="outline"
                    :disabled="isOpening"
                    title="Traz o que falta do cadastro e atualiza nome, classificação e vencimento das contas não pagas. Não muda valores nem exclui nada."
                    @click="openMonth"
                >
                    <RefreshCw />
                    {{ isOpening ? 'Sincronizando…' : 'Sincronizar' }}
                </Button>
                <Button @click="billEditor.openNew()">
                    <Plus />
                    Nova conta
                </Button>
            </div>
        </div>

        <section
            v-if="!isOpen"
            class="flex flex-col items-center gap-4 rounded-xl border border-dashed border-border px-6 py-16 text-center"
        >
            <span
                class="flex size-12 items-center justify-center rounded-xl bg-secondary"
            >
                <CalendarPlus class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 class="text-lg font-semibold tracking-tight">
                    {{ title }} ainda não foi aberto
                </h2>
                <p class="mt-1 max-w-md text-muted-foreground">
                    Abrir o mês traz as contas recorrentes, as parcelas dos
                    parcelamentos e as receitas recorrentes.
                </p>
            </div>
            <Button :disabled="isOpening" @click="openMonth">
                <Spinner v-if="isOpening" />
                <CalendarPlus v-else />
                Abrir mês
            </Button>
        </section>

        <template v-else>
            <MonthOverview :summary="summary" />

            <div class="grid grid-cols-1 gap-3 sm:gap-4 lg:grid-cols-3">
                <div class="flex flex-col gap-3 sm:gap-4 lg:col-span-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="flex items-center gap-2 text-lg font-semibold tracking-tight"
                        >
                            <ArrowUpCircle class="size-5" aria-hidden="true" />
                            Despesas
                        </h2>
                        <div v-if="groups.length > 0" class="flex gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="expandAll"
                            >
                                <ChevronsUpDown />
                                Expandir todas
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="collapseAll"
                            >
                                <ChevronsDownUp />
                                Recolher todas
                            </Button>
                        </div>
                    </div>

                    <CategoryBills
                        v-for="group in groups"
                        :key="group.key"
                        :open="!collapsed.has(group.key)"
                        :month="month"
                        :name="group.name"
                        :icon="group.icon"
                        :bills="group.bills"
                        :card-spending="group.cardSpending"
                        :total-cents="group.totalCents"
                        @update:open="setOpen(group.key, $event)"
                        @edit="billEditor.openEdit"
                    />

                    <DeferredStatementCard
                        v-for="statement in splitStatements"
                        :key="statement.id"
                        :statement="statement"
                    />

                    <p
                        v-if="groups.length === 0"
                        class="rounded-xl border border-dashed border-border px-6 py-10 text-center text-muted-foreground"
                    >
                        Nenhuma despesa neste mês.
                    </p>
                </div>

                <aside class="flex flex-col gap-3 sm:gap-4">
                    <IncomesCard
                        :incomes="incomes"
                        @add="incomeEditor.openNew()"
                        @edit="incomeEditor.openEdit"
                    />
                    <StatementCard
                        v-for="{ card, statement } in cards"
                        :key="card.id"
                        :month="month"
                        :card-id="card.id"
                        :card-name="card.name"
                        :statement="statement"
                        @pay="statementEditor.openEdit"
                        @split="splitEditor.openEdit"
                    />
                    <ReceivablesCard :statements="statements" />
                    <PeopleCard :bills="bills" />
                </aside>
            </div>
        </template>
    </div>

    <EditorDialog v-model:open="isBillEditorOpen">
        <BillEditor
            :bill="editingBill"
            :month="month"
            :categories="categories"
            :people="people"
            :payment-sources="paymentSources"
            @done="billEditor.close()"
        />
    </EditorDialog>

    <EditorDialog v-model:open="isStatementEditorOpen">
        <template v-if="payingStatement">
            <DialogHeader>
                <DialogTitle>Fatura {{ payingStatement.cardName }}</DialogTitle>
                <DialogDescription
                    >O valor sugerido é o que a fatura cobra neste mês: o total
                    dos lançamentos, ou a entrada quando ela foi
                    parcelada.</DialogDescription
                >
            </DialogHeader>
            <SettleSection
                :key="payingStatement.id"
                :url="CardStatementController.paid.url(payingStatement.id)"
                :labels="{
                    title: 'Pagamento',
                    amount: 'Valor pago',
                    date: 'Data do pagamento',
                    settle: 'Marcar como paga',
                    save: 'Salvar pagamento',
                    settled: 'Paga',
                }"
                :expected-cents="payingStatement.expectedCents"
                :settled-cents="payingStatement.paidCents"
                :settled-on="payingStatement.paidOn"
                @done="statementEditor.close()"
            />
        </template>
    </EditorDialog>

    <EditorDialog v-model:open="isSplitEditorOpen">
        <SplitStatementDialog
            v-if="splittingStatement"
            :key="splittingStatement.id"
            :statement="splittingStatement"
            :month="month"
            @done="splitEditor.close()"
        />
    </EditorDialog>

    <EditorDialog v-model:open="isIncomeEditorOpen">
        <IncomeEditor
            :income="editingIncome"
            :month="month"
            @done="incomeEditor.close()"
        />
    </EditorDialog>
</template>
