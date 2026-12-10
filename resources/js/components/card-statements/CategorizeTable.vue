<script setup lang="ts">
import { ChevronsDownUp, ChevronsUpDown, X } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import CardTransactionController from '@/actions/App/Http/Controllers/CardTransactionController';
import PersonPicker from '@/components/forms/PersonPicker.vue';
import SubcategoryPicker from '@/components/forms/SubcategoryPicker.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useCreateOptions } from '@/composables/useCreateOptions';
import { pickerFieldFor, splitShortcut } from '@/lib/categorizeShortcuts';
import type { PickerField } from '@/lib/categorizeShortcuts';
import { showFirstError } from '@/lib/flashToast';
import { formatShortDate } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { cn } from '@/lib/utils';
import type {
    CategorizeTransactionsData,
    CategoryData,
    PersonData,
    TransactionGroupData,
} from '@/types/generated';

type Changes = Omit<CategorizeTransactionsData, 'ids'>;

const props = defineProps<{
    groups: TransactionGroupData[];
    categories: CategoryData[];
    people: PersonData[];
    label: string;
}>();

const { createSubcategory, createPerson } = useCreateOptions();

const isMixed = (group: TransactionGroupData) =>
    group.transactions.some(
        (part) =>
            part.subcategoryId !== group.subcategoryId ||
            part.personId !== group.personId ||
            part.reimbursedById !== group.reimbursedById,
    );

const expanded = ref(
    new Set(props.groups.filter(isMixed).map((group) => group.key)),
);
const rows = computed(() =>
    props.groups.flatMap((group) =>
        expanded.value.has(group.key) && group.transactions.length > 0
            ? group.transactions
            : [group],
    ),
);
const parentOf = computed(
    () =>
        new Map(
            props.groups.flatMap((group) =>
                group.transactions.map((part) => [part.key, group] as const),
            ),
        ),
);

const focusedKey = ref<string | null>(props.groups[0]?.key ?? null);
const selected = ref(new Set<string>());
const openPicker = ref<{ key: string; field: PickerField } | null>(null);
const toolbarSubcategoryOpen = ref(false);
const toolbarReimbursedOpen = ref(false);
const rowElements = new Map<string, HTMLElement>();

watch(
    () => rows.value.map((row) => row.key),
    (keys) => {
        selected.value = new Set(
            [...selected.value].filter((key) => keys.includes(key)),
        );

        if (focusedKey.value === null || !keys.includes(focusedKey.value)) {
            focusedKey.value = keys[0] ?? null;
        }
    },
);

const selectedGroups = computed(() =>
    rows.value.filter((group) => selected.value.has(group.key)),
);
const selectedCount = computed(() =>
    selectedGroups.value.reduce(
        (sum, group) => sum + group.transactionIds.length,
        0,
    ),
);
const allSelected = computed(
    () => rows.value.length > 0 && selected.value.size === rows.value.length,
);

const setRow = (key: string, element: unknown) => {
    if (element instanceof HTMLElement) {
        rowElements.set(key, element);
    } else {
        rowElements.delete(key);
    }
};

const focusRow = (key: string | null) => {
    if (key === null) {
        return;
    }

    focusedKey.value = key;
    nextTick(() => rowElements.get(key)?.focus());
};

const toggle = (key: string) => {
    const next = new Set(selected.value);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    selected.value = next;
};

const toggleAll = () =>
    (selected.value = allSelected.value
        ? new Set()
        : new Set(rows.value.map((group) => group.key)));

const isSplit = (group: TransactionGroupData) => parentOf.value.has(group.key);
const canSplit = (group: TransactionGroupData) =>
    group.transactions.length > 0 || isSplit(group);
const isFirstPart = (group: TransactionGroupData) =>
    parentOf.value.get(group.key)?.transactions[0].key === group.key;

const toggleSplit = (group: TransactionGroupData) => {
    const parent = parentOf.value.get(group.key) ?? group;

    if (parent.transactions.length === 0) {
        return;
    }

    const next = new Set(expanded.value);

    if (next.has(parent.key)) {
        next.delete(parent.key);
        focusRow(parent.key);
    } else {
        next.add(parent.key);
        focusRow(parent.transactions[0].key);
    }

    expanded.value = next;
};

const targetsOf = (group: TransactionGroupData) =>
    selected.value.has(group.key) ? selectedGroups.value : [group];

const idsOf = (groups: TransactionGroupData[]) =>
    groups.flatMap((group) => group.transactionIds);

const nextUncategorizedAfter = (
    group: TransactionGroupData,
    done: TransactionGroupData[],
) => {
    const index = rows.value.findIndex((item) => item.key === group.key);
    const doneKeys = new Set(done.map((item) => item.key));

    return (
        [...rows.value.slice(index + 1), ...rows.value.slice(0, index)].find(
            (item) => !item.isCategorized && !doneKeys.has(item.key),
        )?.key ?? null
    );
};

const categorize = (
    targets: TransactionGroupData[],
    changes: Changes,
    focusKey: string | null,
) =>
    router.patch(
        CardTransactionController.categorize.url(),
        { ids: idsOf(targets), ...changes },
        {
            preserveScroll: true,
            preserveState: true,
            onError: showFirstError,
            onSuccess: () => {
                selected.value = new Set();
                focusRow(focusKey);
            },
        },
    );

const saveRow = (group: TransactionGroupData, changes: Changes) => {
    const targets = targetsOf(group);
    const focusKey =
        typeof changes.subcategory_id === 'number'
            ? nextUncategorizedAfter(group, targets)
            : group.key;

    categorize(targets, changes, focusKey);
};

const saveSelected = (changes: Changes) =>
    categorize(selectedGroups.value, changes, null);

const isOpen = (group: TransactionGroupData, field: PickerField) =>
    openPicker.value?.key === group.key && openPicker.value.field === field;

const setOpen = (
    group: TransactionGroupData,
    field: PickerField,
    open: boolean,
) => {
    if (open) {
        openPicker.value = { key: group.key, field };
    } else if (isOpen(group, field)) {
        openPicker.value = null;
    }
};

const onRowKeydown = (event: KeyboardEvent, index: number) => {
    if (event.target !== event.currentTarget) {
        return;
    }

    const group = rows.value[index];
    const field = pickerFieldFor(event.key);

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const nextIndex = Math.min(
            Math.max(index + (event.key === 'ArrowDown' ? 1 : -1), 0),
            rows.value.length - 1,
        );
        focusRow(rows.value[nextIndex].key);
    } else if (event.key === ' ') {
        event.preventDefault();
        toggle(group.key);
    } else if (event.key.toLowerCase() === splitShortcut.key.toLowerCase()) {
        event.preventDefault();
        toggleSplit(group);
    } else if (field !== null) {
        event.preventDefault();
        setOpen(group, field, true);
    }
};

const meta = (group: TransactionGroupData) => {
    const dates = group.dates.slice(0, 4).map(formatShortDate).join(', ');
    const more = group.dates.length > 4 ? '…' : '';

    return `${plural(group.dates.length, 'lançamento', 'lançamentos')} · ${dates}${more}`;
};
</script>

<template>
    <div class="flex flex-col">
        <div
            v-if="selected.size > 0"
            role="toolbar"
            aria-label="Ações em lote"
            class="flex flex-wrap items-center gap-2 border-b border-border bg-accent px-6 py-3"
        >
            <span class="text-sm font-medium"
                >{{ plural(selected.size, 'grupo', 'grupos') }} ·
                {{ plural(selectedCount, 'lançamento', 'lançamentos') }}</span
            >
            <Button variant="ghost" size="sm" @click="selected = new Set()">
                <X />
                Limpar
            </Button>
            <span class="text-sm text-muted-foreground sm:ml-auto"
                >Aplicar aos selecionados</span
            >
            <div class="w-48">
                <SubcategoryPicker
                    v-model:open="toolbarSubcategoryOpen"
                    :categories="categories"
                    :subcategory-id="null"
                    placeholder="Subcategoria"
                    @pick="(id) => saveSelected({ subcategory_id: id })"
                    @create="
                        (sub) =>
                            createSubcategory(sub, (id) =>
                                saveSelected({ subcategory_id: id }),
                            )
                    "
                />
            </div>
            <div class="w-48">
                <PersonPicker
                    v-model:open="toolbarReimbursedOpen"
                    :people="people"
                    :person-id="null"
                    none-label="Ninguém"
                    label="Reembolsado por"
                    placeholder="Reembolsado por"
                    @pick="(id) => saveSelected({ reimbursed_by_id: id })"
                    @create="
                        (name) =>
                            createPerson(name, (id) =>
                                saveSelected({ reimbursed_by_id: id }),
                            )
                    "
                />
            </div>
        </div>

        <div role="table" :aria-label="label">
            <div
                role="row"
                class="hidden items-center gap-3 border-b border-border px-6 py-2 text-xs font-medium tracking-wider text-muted-foreground uppercase lg:flex"
            >
                <span role="columnheader" class="flex">
                    <Checkbox
                        :model-value="allSelected"
                        aria-label="Selecionar todos"
                        @update:model-value="toggleAll"
                    />
                </span>
                <span role="columnheader" class="flex-1">Descrição</span>
                <span role="columnheader" class="w-28 text-right">Valor</span>
                <span role="columnheader" class="grid w-xl grid-cols-3 gap-2">
                    <span>Subcategoria</span>
                    <span>Para quem</span>
                    <span>Reembolsado por</span>
                </span>
            </div>

            <div
                v-for="(group, index) in rows"
                :key="group.key"
                :ref="(element) => setRow(group.key, element)"
                role="row"
                :tabindex="focusedKey === group.key ? 0 : -1"
                :aria-selected="selected.has(group.key)"
                :class="
                    cn(
                        'flex flex-col gap-3 border-b border-border px-6 py-3 last:border-b-0 focus-visible:bg-muted focus-visible:outline-none lg:flex-row lg:items-center',
                        isSplit(group) && 'bg-muted/40 pl-12',
                        selected.has(group.key) && 'bg-accent',
                    )
                "
                @focus="focusedKey = group.key"
                @keydown="onRowKeydown($event, index)"
            >
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <span role="cell" class="flex">
                        <Checkbox
                            :model-value="selected.has(group.key)"
                            :aria-label="`Selecionar ${group.name}`"
                            tabindex="-1"
                            @update:model-value="toggle(group.key)"
                        />
                    </span>
                    <div role="cell" class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="truncate font-medium">{{
                                group.name
                            }}</span>
                            <Badge
                                v-if="group.installment"
                                variant="outline"
                                class="tabular-nums"
                                >{{ group.installment }}</Badge
                            >
                            <Button
                                v-if="
                                    canSplit(group) &&
                                    (!isSplit(group) || isFirstPart(group))
                                "
                                variant="ghost"
                                size="sm"
                                tabindex="-1"
                                class="h-auto py-0 text-muted-foreground"
                                @click="toggleSplit(group)"
                            >
                                <ChevronsDownUp v-if="isSplit(group)" />
                                <ChevronsUpDown v-else />
                                {{ isSplit(group) ? 'Agrupar' : 'Desagrupar' }}
                            </Button>
                        </div>
                        <div class="text-sm text-muted-foreground">
                            {{ meta(group) }}
                        </div>
                    </div>
                    <span
                        role="cell"
                        class="shrink-0 text-right font-medium tabular-nums lg:w-28"
                        >{{ formatMoney(group.totalCents) }}</span
                    >
                </div>
                <div class="grid gap-2 sm:grid-cols-3 lg:w-xl lg:shrink-0">
                    <span role="cell">
                        <SubcategoryPicker
                            :open="isOpen(group, 'subcategory')"
                            :categories="categories"
                            :subcategory-id="group.subcategoryId"
                            clearable
                            @update:open="setOpen(group, 'subcategory', $event)"
                            @clear="saveRow(group, { subcategory_id: null })"
                            @pick="
                                (id) => saveRow(group, { subcategory_id: id })
                            "
                            @create="
                                (sub) =>
                                    createSubcategory(sub, (id) =>
                                        saveRow(group, { subcategory_id: id }),
                                    )
                            "
                        />
                    </span>
                    <span role="cell">
                        <PersonPicker
                            :open="isOpen(group, 'person_id')"
                            :people="people"
                            :person-id="group.personId"
                            none-label="Eu"
                            label="Para quem"
                            @update:open="setOpen(group, 'person_id', $event)"
                            @pick="(id) => saveRow(group, { person_id: id })"
                            @create="
                                (name) =>
                                    createPerson(name, (id) =>
                                        saveRow(group, { person_id: id }),
                                    )
                            "
                        />
                    </span>
                    <span
                        role="cell"
                        :class="
                            group.reimbursedById !== null && 'text-third-party'
                        "
                    >
                        <PersonPicker
                            :open="isOpen(group, 'reimbursed_by_id')"
                            :people="people"
                            :person-id="group.reimbursedById"
                            none-label="Ninguém"
                            label="Reembolsado por"
                            @update:open="
                                setOpen(group, 'reimbursed_by_id', $event)
                            "
                            @pick="
                                (id) => saveRow(group, { reimbursed_by_id: id })
                            "
                            @create="
                                (name) =>
                                    createPerson(name, (id) =>
                                        saveRow(group, {
                                            reimbursed_by_id: id,
                                        }),
                                    )
                            "
                        />
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
