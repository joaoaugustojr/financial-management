<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    AlertCircle,
    Check,
    Clock,
    CreditCard,
    Plus,
    Users,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import IconTile from '@/components/IconTile.vue';
import DebtorCard from '@/components/receivables/DebtorCard.vue';
import LoanEditor from '@/components/receivables/LoanEditor.vue';
import RecentRepayments from '@/components/receivables/RecentRepayments.vue';
import RepaymentForm from '@/components/receivables/RepaymentForm.vue';
import EditorDialog from '@/components/registry/EditorDialog.vue';
import { Button } from '@/components/ui/button';
import { useRegistryEditor } from '@/composables/useRegistryEditor';
import { formatDay, monthName } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { cn } from '@/lib/utils';
import type {
    PersonData,
    ReceivablePersonData,
    ReceivablesSummaryData,
    RepaymentData,
} from '@/types/generated';

const props = defineProps<{
    debtors: ReceivablePersonData[];
    repayments: RepaymentData[];
    summary: ReceivablesSummaryData;
    people: PersonData[];
}>();

const showAll = ref(false);
const filters = [
    { value: false, label: 'Em aberto' },
    { value: true, label: 'Tudo' },
];

const shownDebtors = computed(() =>
    showAll.value
        ? props.debtors
        : props.debtors.filter((person) =>
              person.items.some((item) => item.status !== 'received'),
          ),
);

const collapsed = ref(new Set<number>());
const setOpen = (id: number, open: boolean) => {
    const next = new Set(collapsed.value);

    if (open) {
        next.delete(id);
    } else {
        next.add(id);
    }

    collapsed.value = next;
};

const receivingPersonId = ref<number | null>(null);
const receiveFrom = async (id: number) => {
    receivingPersonId.value = id;
    await nextTick();
    const form = document.getElementById('repayment-form');
    form?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    form?.querySelector<HTMLElement>('#repayment-amount')?.focus();
};

const loans = computed(() =>
    props.debtors.flatMap((person) =>
        person.items.flatMap((item) => (item.loan ? [item.loan] : [])),
    ),
);
const loanEditor = useRegistryEditor(() => loans.value);
const isLoanEditorOpen = loanEditor.isOpen;
const editingLoan = loanEditor.editing;

const overdueFoot = computed(() => {
    const overdue = props.debtors.flatMap((person) =>
        person.items
            .filter((item) => item.status === 'overdue')
            .map((item) => ({ person, item })),
    );

    if (overdue.length !== 1) {
        return plural(overdue.length, 'item vencido', 'itens vencidos');
    }

    const [{ person, item }] = overdue;

    return item.loan?.dueOn
        ? `${person.name} · combinado para ${formatDay(item.loan.dueOn)}`
        : person.name;
});
</script>

<template>
    <Head title="A receber" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="flex flex-wrap items-end justify-between gap-4 pb-2">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Dinheiro que te devem
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    A receber
                </h1>
                <p class="mt-2 max-w-2xl text-muted-foreground">
                    Gastos de outras pessoas nos seus cartões e empréstimos.
                    Cada pagamento abate primeiro o valor mais antigo.
                </p>
            </div>
            <Button @click="loanEditor.openNew()">
                <Plus />
                Novo empréstimo
            </Button>
        </div>

        <section
            class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4"
            aria-label="Resumo"
        >
            <div
                class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
            >
                <span
                    class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                >
                    <IconTile
                        :icon="Clock"
                        class="size-7 bg-pending-soft text-pending"
                    />
                    Em aberto
                </span>
                <span
                    class="text-2xl font-semibold tracking-tight tabular-nums"
                    >{{ formatMoney(summary.openCents) }}</span
                >
                <span class="text-sm text-muted-foreground">{{
                    plural(
                        summary.debtorsCount,
                        'pessoa devendo',
                        'pessoas devendo',
                    )
                }}</span>
            </div>
            <div
                class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
            >
                <span
                    class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                >
                    <IconTile
                        :icon="Check"
                        class="size-7 bg-positive-soft text-positive"
                    />
                    Recebido em {{ monthName(summary.month) }}
                </span>
                <span
                    class="text-2xl font-semibold tracking-tight text-positive tabular-nums"
                    >{{ formatMoney(summary.receivedThisMonthCents) }}</span
                >
                <span class="text-sm text-muted-foreground">{{
                    plural(
                        summary.repaymentsThisMonthCount,
                        'pagamento',
                        'pagamentos',
                    )
                }}</span>
            </div>
            <div
                class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
            >
                <span
                    class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                >
                    <IconTile
                        :icon="AlertCircle"
                        class="size-7 bg-negative-soft text-negative"
                    />
                    Vencido
                </span>
                <span
                    :class="
                        cn(
                            'text-2xl font-semibold tracking-tight tabular-nums',
                            summary.overdueCents > 0 && 'text-negative',
                        )
                    "
                    >{{ formatMoney(summary.overdueCents) }}</span
                >
                <span class="text-sm text-muted-foreground">{{
                    overdueFoot
                }}</span>
            </div>
            <div
                class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
            >
                <span
                    class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                >
                    <IconTile :icon="CreditCard" class="size-7" />
                    Nos cartões em {{ monthName(summary.month) }}
                </span>
                <span
                    class="text-2xl font-semibold tracking-tight tabular-nums"
                    >{{ formatMoney(summary.onCardsThisMonthCents) }}</span
                >
                <span class="text-sm text-muted-foreground"
                    >fora das suas despesas</span
                >
            </div>
        </section>

        <div class="grid grid-cols-1 gap-3 sm:gap-4 lg:grid-cols-3">
            <div class="flex flex-col gap-3 sm:gap-4 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        class="flex items-center gap-2 text-lg font-semibold tracking-tight"
                    >
                        <Users class="size-5" aria-hidden="true" />
                        Por pessoa
                    </h2>
                    <div
                        role="radiogroup"
                        aria-label="Filtro"
                        class="inline-flex h-9 items-center gap-0.5 rounded-lg bg-muted p-0.5"
                    >
                        <button
                            v-for="filter in filters"
                            :key="filter.label"
                            type="button"
                            role="radio"
                            :aria-checked="showAll === filter.value"
                            :class="
                                cn(
                                    'flex h-8 items-center rounded-md px-2.5 text-sm font-medium transition-colors',
                                    showAll === filter.value
                                        ? 'bg-card text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )
                            "
                            @click="showAll = filter.value"
                        >
                            {{ filter.label }}
                        </button>
                    </div>
                </div>

                <DebtorCard
                    v-for="person in shownDebtors"
                    :key="person.id"
                    :person="person"
                    :show-all="showAll"
                    :open="!collapsed.has(person.id)"
                    @update:open="setOpen(person.id, $event)"
                    @receive="receiveFrom(person.id)"
                    @edit-loan="loanEditor.openEdit"
                />

                <p
                    v-if="shownDebtors.length === 0"
                    class="rounded-xl border border-dashed border-border px-6 py-10 text-center text-muted-foreground"
                >
                    Ninguém te deve nada. Marque "reembolsado por" num
                    lançamento do cartão ou registre um empréstimo.
                </p>
            </div>

            <aside class="flex flex-col gap-3 sm:gap-4">
                <RepaymentForm
                    v-model:person-id="receivingPersonId"
                    :debtors="debtors"
                />
                <RecentRepayments :repayments="repayments" />
            </aside>
        </div>
    </div>

    <EditorDialog v-model:open="isLoanEditorOpen">
        <LoanEditor
            :loan="editingLoan"
            :people="people"
            @done="loanEditor.close()"
        />
    </EditorDialog>
</template>
