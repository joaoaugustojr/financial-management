<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import PersonPicker from '@/components/card-statements/PersonPicker.vue';
import SubcategoryPicker from '@/components/card-statements/SubcategoryPicker.vue';
import type { NewSubcategory } from '@/components/card-statements/SubcategoryPicker.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useCategorize } from '@/composables/useCategorize';
import type { Changes, PersonField } from '@/composables/useCategorize';
import { formatShortDate } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { cn } from '@/lib/utils';
import type {
    CategoryData,
    PersonData,
    TransactionGroupData,
} from '@/types/generated';

type Field = 'subcategory' | PersonField;

const props = defineProps<{
    groups: TransactionGroupData[];
    categories: CategoryData[];
    people: PersonData[];
    label: string;
}>();

const { apply, createSubcategory, createPerson } = useCategorize();

const focusedKey = ref<string | null>(props.groups[0]?.key ?? null);
const selected = ref(new Set<string>());
const openPicker = ref<{ key: string; field: Field } | null>(null);
const toolbarSubcategoryOpen = ref(false);
const toolbarReimbursedOpen = ref(false);
const rows = new Map<string, HTMLElement>();

watch(
    () => props.groups.map((group) => group.key),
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
    props.groups.filter((group) => selected.value.has(group.key)),
);
const selectedCount = computed(() =>
    selectedGroups.value.reduce(
        (sum, group) => sum + group.transactionIds.length,
        0,
    ),
);
const allSelected = computed(
    () =>
        props.groups.length > 0 && selected.value.size === props.groups.length,
);

const setRow = (key: string, element: unknown) => {
    if (element instanceof HTMLElement) {
        rows.set(key, element);
    } else {
        rows.delete(key);
    }
};

const focusRow = (key: string | null) => {
    if (key === null) {
        return;
    }

    focusedKey.value = key;
    nextTick(() => rows.get(key)?.focus());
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
        : new Set(props.groups.map((group) => group.key)));

const targetsOf = (group: TransactionGroupData) =>
    selected.value.has(group.key) ? selectedGroups.value : [group];

const idsOf = (groups: TransactionGroupData[]) =>
    groups.flatMap((group) => group.transactionIds);

const nextUncategorizedAfter = (
    group: TransactionGroupData,
    done: TransactionGroupData[],
) => {
    const index = props.groups.findIndex((item) => item.key === group.key);
    const doneKeys = new Set(done.map((item) => item.key));

    return (
        [
            ...props.groups.slice(index + 1),
            ...props.groups.slice(0, index),
        ].find((item) => !item.isCategorized && !doneKeys.has(item.key))?.key ??
        null
    );
};

const save = (group: TransactionGroupData, changes: Changes) => {
    const targets = targetsOf(group);
    const next =
        changes.subcategory_id !== undefined
            ? nextUncategorizedAfter(group, targets)
            : group.key;

    apply(idsOf(targets), changes, () => {
        selected.value = new Set();
        focusRow(next);
    });
};

const saveNewSubcategory = (
    group: TransactionGroupData,
    subcategory: NewSubcategory,
) => {
    const targets = targetsOf(group);
    const next = nextUncategorizedAfter(group, targets);

    createSubcategory(subcategory, (subcategoryId) =>
        apply(idsOf(targets), { subcategory_id: subcategoryId }, () => {
            selected.value = new Set();
            focusRow(next);
        }),
    );
};

const saveNewPerson = (
    group: TransactionGroupData,
    field: PersonField,
    name: string,
) =>
    createPerson(name, (personId) =>
        apply(idsOf(targetsOf(group)), { [field]: personId }, () => {
            selected.value = new Set();
            focusRow(group.key);
        }),
    );

const applyToSelected = (changes: Changes) =>
    apply(idsOf(selectedGroups.value), changes, () => {
        selected.value = new Set();
    });

const isOpen = (group: TransactionGroupData, field: Field) =>
    openPicker.value?.key === group.key && openPicker.value.field === field;

const setOpen = (group: TransactionGroupData, field: Field, open: boolean) => {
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

    const group = props.groups[index];
    const fields: Record<string, Field> = {
        Enter: 'subcategory',
        p: 'person_id',
        P: 'person_id',
        r: 'reimbursed_by_id',
        R: 'reimbursed_by_id',
    };

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const nextIndex = Math.min(
            Math.max(index + (event.key === 'ArrowDown' ? 1 : -1), 0),
            props.groups.length - 1,
        );
        focusRow(props.groups[nextIndex].key);
    } else if (event.key === ' ') {
        event.preventDefault();
        toggle(group.key);
    } else if (fields[event.key]) {
        event.preventDefault();
        setOpen(group, fields[event.key], true);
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
                    @pick="(id) => applyToSelected({ subcategory_id: id })"
                    @create="
                        (sub) =>
                            selectedGroups[0] &&
                            saveNewSubcategory(selectedGroups[0], sub)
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
                    @pick="(id) => applyToSelected({ reimbursed_by_id: id })"
                    @create="
                        (name) =>
                            selectedGroups[0] &&
                            saveNewPerson(
                                selectedGroups[0],
                                'reimbursed_by_id',
                                name,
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
                v-for="(group, index) in groups"
                :key="group.key"
                :ref="(element) => setRow(group.key, element)"
                role="row"
                :tabindex="focusedKey === group.key ? 0 : -1"
                :aria-selected="selected.has(group.key)"
                :class="
                    cn(
                        'flex flex-col gap-3 border-b border-border px-6 py-3 last:border-b-0 focus-visible:bg-muted focus-visible:outline-none lg:flex-row lg:items-center',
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
                            @update:open="setOpen(group, 'subcategory', $event)"
                            @pick="(id) => save(group, { subcategory_id: id })"
                            @create="(sub) => saveNewSubcategory(group, sub)"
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
                            @pick="(id) => save(group, { person_id: id })"
                            @create="
                                (name) =>
                                    saveNewPerson(group, 'person_id', name)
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
                                (id) => save(group, { reimbursed_by_id: id })
                            "
                            @create="
                                (name) =>
                                    saveNewPerson(
                                        group,
                                        'reimbursed_by_id',
                                        name,
                                    )
                            "
                        />
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
