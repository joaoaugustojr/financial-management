<script setup lang="ts">
import { Check, ChevronDown, Copy } from '@lucide/vue';
import { computed } from 'vue';
import { toast } from 'vue-sonner';
import ReceivableStatusBadge from '@/components/receivables/ReceivableStatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/lib/initials';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { debtSummary, isSettled, itemMeta, itemName } from '@/lib/receivables';
import { cn } from '@/lib/utils';
import type {
    ReceivableItemData,
    ReceivablePersonData,
} from '@/types/generated';

const props = defineProps<{
    person: ReceivablePersonData;
    showAll: boolean;
}>();
const emit = defineEmits<{ receive: []; editLoan: [loanId: number] }>();
const isOpen = defineModel<boolean>('open', { required: true });

const items = computed(() =>
    [...props.person.items]
        .reverse()
        .filter((item) => props.showAll || !isSettled(item)),
);
const openCount = computed(
    () => props.person.items.filter((item) => item.openCents > 0).length,
);

const shownCents = (item: ReceivableItemData) =>
    item.status === 'received' || item.status === 'expected'
        ? item.amountCents
        : item.openCents;

const copySummary = async () => {
    try {
        await navigator.clipboard.writeText(debtSummary(props.person));
        toast.success('Resumo copiado.');
    } catch {
        toast.error('Não foi possível copiar.');
    }
};
</script>

<template>
    <Collapsible
        v-model:open="isOpen"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <h3>
            <CollapsibleTrigger
                class="flex w-full items-center justify-between gap-4 rounded-xl px-6 py-4 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <span class="flex min-w-0 items-center gap-3">
                    <ChevronDown
                        :class="
                            cn(
                                'size-4 shrink-0 text-muted-foreground transition-transform',
                                !isOpen && '-rotate-90',
                            )
                        "
                        aria-hidden="true"
                    />
                    <Avatar
                        class="size-10 shrink-0 ring-1 ring-border"
                        aria-hidden="true"
                    >
                        <AvatarFallback
                            class="bg-secondary text-sm font-semibold text-foreground"
                            >{{ getInitials(person.name) }}</AvatarFallback
                        >
                    </Avatar>
                    <span class="min-w-0">
                        <span
                            class="block truncate font-semibold tracking-tight"
                            >{{ person.name }}</span
                        >
                        <span class="block text-sm text-muted-foreground">
                            {{
                                plural(
                                    openCount,
                                    'item em aberto',
                                    'itens em aberto',
                                )
                            }}
                            · recebido {{ formatMoney(person.receivedCents) }}
                        </span>
                    </span>
                </span>
                <span class="flex shrink-0 flex-col items-end">
                    <span class="text-lg font-semibold tabular-nums">{{
                        formatMoney(person.openCents)
                    }}</span>
                    <span class="text-sm text-muted-foreground">em aberto</span>
                </span>
            </CollapsibleTrigger>
        </h3>
        <CollapsibleContent>
            <ul class="border-t border-border">
                <li
                    v-for="item in items"
                    :key="item.key"
                    class="border-b border-border last:border-b-0"
                >
                    <component
                        :is="item.loan ? 'button' : 'div'"
                        :type="item.loan ? 'button' : undefined"
                        :aria-label="
                            item.loan
                                ? `Editar empréstimo ${itemName(item)}`
                                : undefined
                        "
                        :class="
                            cn(
                                'flex w-full flex-wrap items-center gap-x-4 gap-y-2 px-6 py-3 text-left sm:flex-nowrap',
                                item.loan &&
                                    'hover:bg-accent/50 focus-visible:bg-accent/50 focus-visible:outline-none',
                            )
                        "
                        @click="item.loan && emit('editLoan', item.loan.id)"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate font-medium">{{
                                    itemName(item)
                                }}</span>
                                <span
                                    v-if="item.installment"
                                    class="inline-flex h-6 shrink-0 items-center rounded-md border border-border px-2 text-xs font-medium tabular-nums"
                                    >{{ item.installment }}</span
                                >
                            </span>
                            <span class="block text-sm text-muted-foreground">{{
                                itemMeta(item)
                            }}</span>
                        </span>
                        <span class="flex flex-col items-end">
                            <span class="font-medium tabular-nums">{{
                                formatMoney(shownCents(item))
                            }}</span>
                            <span
                                v-if="
                                    item.receivedCents > 0 &&
                                    item.status !== 'received'
                                "
                                class="text-sm text-muted-foreground tabular-nums"
                                >recebido
                                {{ formatMoney(item.receivedCents) }} de
                                {{ formatMoney(item.amountCents) }}</span
                            >
                        </span>
                        <span class="w-full sm:flex sm:w-24 sm:justify-end">
                            <ReceivableStatusBadge :status="item.status" />
                        </span>
                    </component>
                </li>
                <li
                    v-if="items.length === 0"
                    class="px-6 py-4 text-sm text-muted-foreground"
                >
                    Nada em aberto.
                </li>
            </ul>
            <div
                class="flex flex-wrap gap-2 rounded-b-xl border-t border-border bg-muted/50 px-6 py-4"
            >
                <Button
                    size="sm"
                    :disabled="person.openCents === 0"
                    @click="emit('receive')"
                >
                    <Check />
                    Registrar recebimento
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="person.openCents === 0"
                    @click="copySummary"
                >
                    <Copy />
                    Copiar resumo
                </Button>
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
