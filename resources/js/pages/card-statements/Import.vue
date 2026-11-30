<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CopyX,
    FileCheck,
    FileUp,
    ReceiptText,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import MonthController from '@/actions/App/Http/Controllers/MonthController';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDay, formatMonthTitle } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import type { CardStatementData, PaymentSourceData } from '@/types/generated';

const props = defineProps<{
    months: string[];
    cards: PaymentSourceData[];
    month: string | null;
    cardId: number | null;
    statement: CardStatementData | null;
}>();

const page = usePage();
const result = computed(
    () =>
        page.flash.import as
            | {
                  imported: number;
                  linked: number;
                  duplicates: number;
              }
            | undefined,
);

const monthOptions = computed(() =>
    props.months.map((month) => ({
        value: month,
        label: formatMonthTitle(month),
    })),
);
const cardOptions = computed(() =>
    props.cards.map((card) => ({ value: String(card.id), label: card.name })),
);

const choose = (query: { month: string | null; card: string | null }) =>
    router.get(CardStatementController.create.url({ query }), undefined, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });

const selectedMonth = computed({
    get: () => props.month,
    set: (month) => choose({ month, card: String(props.cardId) }),
});
const selectedCard = computed({
    get: () => (props.cardId === null ? null : String(props.cardId)),
    set: (card) => choose({ month: props.month, card }),
});

const fileInputKey = ref(0);
const form = useForm<{ payment_source_id: number | null; file: File | null }>({
    payment_source_id: null,
    file: null,
});

const pickFile = (event: Event) => {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.clearErrors('file');
};

const submit = () => {
    if (props.month === null) {
        return;
    }

    form.payment_source_id = props.cardId;
    form.post(CardStatementController.store.url(props.month), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            fileInputKey.value++;
        },
    });
};
</script>

<template>
    <Head title="Importar fatura" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="pb-2">
            <p
                class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
            >
                Fatura do cartão
            </p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                Importar fatura
            </h1>
            <p class="mt-2 text-base text-muted-foreground">
                Escolha o mês de pagamento e o cartão e envie o CSV exportado do
                Nubank. Enviar o mesmo arquivo de novo não duplica lançamentos.
            </p>
        </div>

        <p
            v-if="months.length === 0 || cards.length === 0"
            class="rounded-xl border border-dashed border-border px-6 py-10 text-center text-muted-foreground"
        >
            <template v-if="months.length === 0">
                Abra um mês antes de importar a fatura.
                <Link
                    :href="MonthController.current()"
                    class="font-medium text-foreground underline underline-offset-4"
                    >Ir para o mês</Link
                >
            </template>
            <template v-else>
                Cadastre um cartão de crédito antes de importar a fatura.
                <Link
                    :href="PaymentSourceController.index()"
                    class="font-medium text-foreground underline underline-offset-4"
                    >Formas de pagamento</Link
                >
            </template>
        </p>

        <template v-else>
            <form
                class="grid items-start gap-4 rounded-xl border border-border bg-card p-6 shadow-sm md:grid-cols-2 lg:grid-cols-4"
                @submit.prevent="submit"
            >
                <div class="grid content-start gap-2">
                    <Label for="import-month">Mês de pagamento</Label>
                    <OptionSelect
                        id="import-month"
                        v-model="selectedMonth"
                        :options="monthOptions"
                    />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="import-card">Cartão</Label>
                    <OptionSelect
                        id="import-card"
                        v-model="selectedCard"
                        :options="cardOptions"
                        :invalid="!!form.errors.payment_source_id"
                    />
                    <InputError :message="form.errors.payment_source_id" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="import-file">Arquivo CSV</Label>
                    <div
                        class="flex min-w-0 items-center gap-3 rounded-md has-focus-visible:ring-3 has-focus-visible:ring-ring/50"
                    >
                        <input
                            id="import-file"
                            :key="fileInputKey"
                            type="file"
                            accept=".csv,text/csv"
                            class="sr-only"
                            :aria-invalid="!!form.errors.file"
                            @change="pickFile"
                        />
                        <Button variant="outline" as-child>
                            <label for="import-file" class="cursor-pointer">
                                <FileUp />
                                Escolher arquivo
                            </label>
                        </Button>
                        <span class="truncate text-sm text-muted-foreground">{{
                            form.file?.name ?? 'Nenhum arquivo'
                        }}</span>
                    </div>
                    <InputError :message="form.errors.file" />
                </div>
                <Button
                    type="submit"
                    class="self-end"
                    :disabled="form.processing || form.file === null"
                >
                    <Spinner v-if="form.processing" />
                    <Upload v-else />
                    {{ form.processing ? 'Importando…' : 'Importar' }}
                </Button>
            </form>

            <section
                v-if="statement || result"
                class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4"
                aria-label="Resultado da importação"
            >
                <div
                    v-if="result"
                    class="flex flex-col gap-2 rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <span
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <FileCheck class="size-4" aria-hidden="true" />
                        Importados agora
                    </span>
                    <span
                        class="text-3xl font-semibold tracking-tight tabular-nums"
                        >{{ result.imported }}</span
                    >
                    <span class="text-sm text-muted-foreground"
                        >lançamentos novos · {{ result.linked }} categorizados
                        pelo vínculo</span
                    >
                </div>
                <div
                    v-if="result"
                    class="flex flex-col gap-2 rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <span
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <CopyX class="size-4" aria-hidden="true" />
                        Duplicados
                    </span>
                    <span
                        class="text-3xl font-semibold tracking-tight tabular-nums"
                        >{{ result.duplicates }}</span
                    >
                    <span class="text-sm text-muted-foreground"
                        >já estavam na fatura, ignorados</span
                    >
                </div>
                <div
                    v-if="statement"
                    class="flex flex-col gap-2 rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <span
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <ReceiptText class="size-4" aria-hidden="true" />
                        Total da fatura
                    </span>
                    <span
                        class="text-3xl font-semibold tracking-tight tabular-nums"
                        >{{ formatMoney(statement.totalCents) }}</span
                    >
                    <span class="text-sm text-muted-foreground"
                        >{{
                            plural(
                                statement.transactionsCount,
                                'lançamento',
                                'lançamentos',
                            )
                        }}
                        · vence {{ formatDay(statement.dueDate) }}</span
                    >
                </div>
                <div
                    v-if="statement && month"
                    class="flex flex-col items-start justify-between gap-2 rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <span
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <CalendarDays class="size-4" aria-hidden="true" />
                        {{ formatMonthTitle(month) }}
                    </span>
                    <span class="text-sm text-muted-foreground"
                        >A fatura já conta nas despesas e no saldo do mês.</span
                    >
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="MonthController.show(month)">
                            <CalendarDays />
                            Ver o mês
                        </Link>
                    </Button>
                </div>
            </section>
        </template>
    </div>
</template>
