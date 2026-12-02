<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Check,
    ChevronDown,
    CircleDashed,
    FileUp,
    Link2,
    ReceiptText,
    RefreshCw,
    Upload,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import MonthController from '@/actions/App/Http/Controllers/MonthController';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import CategorizeTable from '@/components/card-statements/CategorizeTable.vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import SearchInput from '@/components/forms/SearchInput.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDay, formatMonthTitle } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { categorizeHints } from '@/lib/categorizeShortcuts';
import { statementImportUrl } from '@/lib/cardStatements';
import { plural } from '@/lib/plural';
import { normalizeSearch } from '@/lib/search';
import { cn } from '@/lib/utils';
import type {
    CardStatementData,
    CategoryData,
    ImportResultData,
    PaymentSourceData,
    PersonData,
    TransactionGroupData,
} from '@/types/generated';

const props = defineProps<{
    months: string[];
    cards: PaymentSourceData[];
    month: string | null;
    cardId: number | null;
    statement: CardStatementData | null;
    groups: TransactionGroupData[];
    categories: CategoryData[];
    people: PersonData[];
}>();

const page = usePage();
const result = computed(
    () => page.flash.import as ImportResultData | undefined,
);

const pendingAtVisit = ref(new Set<string>());

watch(
    () => props.statement?.id,
    () =>
        (pendingAtVisit.value = new Set(
            props.groups
                .filter((group) => !group.isFromLink && !group.isCategorized)
                .map((group) => group.key),
        )),
    { immediate: true },
);

const isToCategorize = (group: TransactionGroupData) =>
    !group.isCategorized || pendingAtVisit.value.has(group.key);
const linkedGroups = computed(() =>
    props.groups.filter((group) => !isToCategorize(group)),
);
const manualGroups = computed(() => props.groups.filter(isToCategorize));
const countOf = (groups: TransactionGroupData[]) =>
    groups.reduce((sum, group) => sum + group.transactionIds.length, 0);
const linkedCount = computed(() => countOf(linkedGroups.value));
const fromLinkCount = computed(() =>
    countOf(props.groups.filter((group) => group.isFromLink)),
);
const pendingCount = computed(() =>
    countOf(props.groups.filter((group) => !group.isCategorized)),
);
const isLinkedOpen = ref(false);

const search = ref('');
const matchesSearch = (group: TransactionGroupData) => {
    const term = normalizeSearch(search.value);

    return (
        normalizeSearch(group.name).includes(term) ||
        formatMoney(group.totalCents).includes(search.value.trim())
    );
};
const visibleManualGroups = computed(() =>
    manualGroups.value.filter(matchesSearch),
);
const visibleLinkedGroups = computed(() =>
    linkedGroups.value.filter(matchesSearch),
);

watch(search, (term) => {
    if (term.trim() !== '') {
        isLinkedOpen.value = true;
    }
});

const stats = computed(() => {
    const statement = props.statement;

    if (!statement) {
        return [];
    }

    const pendingGroups = props.groups.filter(
        (group) => !group.isCategorized,
    ).length;

    return [
        {
            label: 'Pelo vínculo',
            icon: Link2,
            tone: 'text-positive',
            value: fromLinkCount.value,
            foot: 'categorizados sozinhos',
        },
        {
            label: 'Para categorizar',
            icon: CircleDashed,
            tone: 'text-pending',
            value: pendingCount.value,
            foot: `em ${plural(pendingGroups, 'grupo', 'grupos')}`,
        },
        {
            label: 'Última importação',
            icon: RefreshCw,
            tone: '',
            value: result.value ? `+${result.value.imported}` : '—',
            foot: result.value
                ? `${plural(result.value.duplicates, 'duplicado ignorado', 'duplicados ignorados')}`
                : 'reimportar não duplica',
        },
        {
            label: 'Total da fatura',
            icon: ReceiptText,
            tone: '',
            value: formatMoney(statement.totalCents),
            foot: `${plural(statement.transactionsCount, 'lançamento', 'lançamentos')} · vence ${formatDay(statement.dueDate)}`,
        },
    ];
});

const monthOptions = computed(() =>
    props.months.map((month) => ({
        value: month,
        label: formatMonthTitle(month),
    })),
);
const cardOptions = computed(() =>
    props.cards.map((card) => ({ value: String(card.id), label: card.name })),
);

const choose = (month: string | null, cardId: number | null) =>
    router.get(statementImportUrl(month, cardId), undefined, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });

const selectedMonth = computed({
    get: () => props.month,
    set: (month) => choose(month, props.cardId),
});
const selectedCard = computed({
    get: () => (props.cardId === null ? null : String(props.cardId)),
    set: (card) => choose(props.month, card === null ? null : Number(card)),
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
    <Head title="Importar e categorizar" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="pb-2">
            <p
                class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
            >
                Fatura do cartão
            </p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                Importar e categorizar
            </h1>
            <p class="mt-2 text-base text-muted-foreground">
                Envie o CSV do Nubank para o mês de pagamento e o cartão.
                Lançamentos com vínculo chegam categorizados; os outros ficam
                abaixo, agrupados pela descrição: escolha uma vez e vale para
                todos.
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
                v-if="statement"
                class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4"
                aria-label="Resultado da importação"
            >
                <div
                    v-for="stat in stats"
                    :key="stat.label"
                    class="flex flex-col gap-2 rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <span
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <component
                            :is="stat.icon"
                            :class="cn('size-4', stat.tone)"
                            aria-hidden="true"
                        />
                        {{ stat.label }}
                    </span>
                    <span
                        class="text-3xl font-semibold tracking-tight tabular-nums"
                        >{{ stat.value }}</span
                    >
                    <span class="text-sm text-muted-foreground">{{
                        stat.foot
                    }}</span>
                </div>
            </section>

            <section
                v-if="statement"
                class="rounded-xl border border-border bg-card shadow-sm"
            >
                <div class="flex flex-col gap-3 px-6 py-4">
                    <div
                        class="flex flex-wrap items-start justify-between gap-4"
                    >
                        <div>
                            <h2 class="text-base font-semibold tracking-tight">
                                Para categorizar
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    plural(
                                        manualGroups.length,
                                        'grupo',
                                        'grupos',
                                    )
                                }}
                                ·
                                {{
                                    plural(
                                        pendingCount,
                                        'lançamento sem subcategoria',
                                        'lançamentos sem subcategoria',
                                    )
                                }}
                            </p>
                        </div>
                        <SearchInput
                            v-model="search"
                            label="Buscar descrição ou valor"
                        />
                    </div>
                    <p
                        class="hidden flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground lg:flex"
                    >
                        <span v-for="hint in categorizeHints" :key="hint.key"
                            ><kbd
                                class="mr-1 rounded border border-border bg-muted px-1.5 py-0.5 font-mono"
                                >{{ hint.key }}</kbd
                            >{{ hint.label }}</span
                        >
                    </p>
                </div>
                <CategorizeTable
                    v-if="visibleManualGroups.length > 0"
                    class="border-t border-border"
                    :groups="visibleManualGroups"
                    :categories="categories"
                    :people="people"
                    label="Lançamentos para categorizar"
                />
                <p
                    v-else-if="manualGroups.length > 0"
                    class="border-t border-border px-6 py-8 text-center text-sm text-muted-foreground"
                >
                    Nenhum lançamento encontrado.
                </p>
                <p
                    v-else
                    class="border-t border-border px-6 py-8 text-center text-sm text-muted-foreground"
                >
                    Tudo desta fatura já está categorizado.
                </p>
            </section>

            <Collapsible
                v-if="visibleLinkedGroups.length > 0"
                v-model:open="isLinkedOpen"
                class="rounded-xl border border-border bg-card shadow-sm"
            >
                <h2>
                    <CollapsibleTrigger
                        class="flex w-full items-center justify-between gap-4 rounded-xl px-6 py-4 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <ChevronDown
                                :class="
                                    cn(
                                        'size-4 shrink-0 text-muted-foreground transition-transform',
                                        !isLinkedOpen && '-rotate-90',
                                    )
                                "
                                aria-hidden="true"
                            />
                            <span class="flex min-w-0 flex-col">
                                <span
                                    class="text-base font-semibold tracking-tight"
                                    >Já categorizados</span
                                >
                                <span class="text-sm text-muted-foreground"
                                    >{{
                                        plural(
                                            linkedCount,
                                            'lançamento',
                                            'lançamentos',
                                        )
                                    }}
                                    · pelo vínculo ou antes, abra para revisar
                                    ou corrigir</span
                                >
                            </span>
                        </span>
                        <Badge variant="secondary">{{ linkedCount }}</Badge>
                    </CollapsibleTrigger>
                </h2>
                <CollapsibleContent>
                    <CategorizeTable
                        class="border-t border-border"
                        :groups="visibleLinkedGroups"
                        :categories="categories"
                        :people="people"
                        label="Lançamentos já categorizados"
                    />
                </CollapsibleContent>
            </Collapsible>

            <div
                v-if="statement && month"
                class="flex flex-wrap items-center justify-end gap-3"
            >
                <span v-if="pendingCount > 0" class="text-sm text-pending"
                    >{{
                        plural(
                            pendingCount,
                            'lançamento ainda sem subcategoria',
                            'lançamentos ainda sem subcategoria',
                        )
                    }}
                    · {{ pendingCount === 1 ? 'ficará' : 'ficarão' }} como “Sem
                    categoria”</span
                >
                <Button as-child>
                    <Link :href="MonthController.show(month)">
                        <Check />
                        Concluir importação
                    </Link>
                </Button>
            </div>
        </template>
    </div>
</template>
