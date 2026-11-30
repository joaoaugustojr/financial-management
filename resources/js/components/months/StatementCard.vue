<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock, Check, CreditCard, Upload } from '@lucide/vue';
import { computed } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import IconTile from '@/components/IconTile.vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { billStatuses } from '@/lib/billStatus';
import { formatDay, monthName } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import type { CardStatementData } from '@/types/generated';

const props = defineProps<{
    month: string;
    cardId: number;
    cardName: string;
    statement: CardStatementData | null;
}>();
defineEmits<{ pay: [id: number]; split: [id: number] }>();

const meta = computed(() => {
    const statement = props.statement;

    if (!statement) {
        return 'Fatura ainda não importada';
    }

    const when = statement.paidOn
        ? `paga em ${formatDay(statement.paidOn)}`
        : `vence ${formatDay(statement.dueDate)}`;

    return `Fatura · ${when} · ${plural(statement.transactionsCount, 'lançamento', 'lançamentos')}`;
});

const isSplit = computed(() => props.statement?.downPaymentCents != null);
const canSplit = computed(
    () =>
        props.statement !== null &&
        !isSplit.value &&
        props.statement.paidOn === null &&
        props.statement.totalCents > 0,
);

const minePercent = computed(() => {
    const statement = props.statement;

    if (!statement || statement.totalCents <= 0) {
        return 100;
    }

    return Math.min(
        100,
        Math.max(
            0,
            Math.round((statement.mineCents / statement.totalCents) * 100),
        ),
    );
});

const importUrl = computed(() =>
    CardStatementController.create.url({
        query: { month: props.month, card: props.cardId },
    }),
);
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex items-start justify-between gap-4 px-6 py-4">
            <h2 class="flex items-center gap-2 tracking-tight">
                <IconTile :icon="CreditCard" class="size-8" />
                <span class="flex flex-col">
                    <span class="text-base font-semibold">{{ cardName }}</span>
                    <span class="text-sm font-normal text-muted-foreground">{{
                        meta
                    }}</span>
                </span>
            </h2>
            <Badge
                v-if="statement && isSplit && !statement.paidOn"
                variant="secondary"
                >Parcelada</Badge
            >
            <StatusBadge
                v-else-if="statement"
                :tone="billStatuses[statement.status].tone"
                :label="billStatuses[statement.status].label"
            />
            <Button v-else variant="outline" size="sm" as-child>
                <Link :href="importUrl">
                    <Upload />
                    Importar CSV
                </Link>
            </Button>
        </div>
        <template v-if="statement">
            <div class="flex flex-col gap-3 px-6 pb-4">
                <span
                    class="text-3xl font-semibold tracking-tight tabular-nums"
                    >{{ formatMoney(statement.totalCents) }}</span
                >
                <dl
                    v-if="isSplit || statement.paidCents !== null"
                    class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm"
                >
                    <template v-if="isSplit">
                        <dt class="text-muted-foreground">Entrada neste mês</dt>
                        <dd class="text-right tabular-nums">
                            {{ formatMoney(statement.downPaymentCents ?? 0) }}
                        </dd>
                        <dt class="text-muted-foreground">
                            Parcelas a partir de
                            {{ monthName(statement.splitFirstMonth ?? month) }}
                        </dt>
                        <dd class="text-right tabular-nums">
                            {{ statement.splitInstallmentsCount }} ×
                            {{
                                formatMoney(
                                    statement.splitInstallmentCents ?? 0,
                                )
                            }}
                        </dd>
                    </template>
                    <template
                        v-if="
                            statement.paidCents !== null &&
                            statement.paidCents !== statement.expectedCents
                        "
                    >
                        <dt class="text-muted-foreground">Pago</dt>
                        <dd class="text-right tabular-nums">
                            {{ formatMoney(statement.paidCents) }}
                        </dd>
                    </template>
                </dl>
                <template v-if="statement.thirdParties.length > 0">
                    <div
                        class="flex h-2 overflow-hidden rounded-full bg-muted"
                        role="img"
                        :aria-label="`Minha parte ${minePercent}%, de terceiros ${100 - minePercent}%`"
                    >
                        <div
                            class="h-full bg-primary"
                            :style="{ width: `${minePercent}%` }"
                        />
                        <div class="h-full flex-1 bg-third-party" />
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <dt class="flex items-center gap-2">
                            <span
                                class="size-2 rounded-full bg-primary"
                                aria-hidden="true"
                            />
                            Minha parte
                        </dt>
                        <dd class="text-right tabular-nums">
                            {{ formatMoney(statement.mineCents) }}
                        </dd>
                        <template
                            v-for="share in statement.thirdParties"
                            :key="share.personName"
                        >
                            <dt
                                class="flex items-center gap-2 text-third-party"
                            >
                                <span
                                    class="size-2 rounded-full bg-third-party"
                                    aria-hidden="true"
                                />
                                {{ share.personName }} · reembolsa
                            </dt>
                            <dd
                                class="text-right text-third-party tabular-nums"
                            >
                                {{ formatMoney(share.totalCents) }}
                            </dd>
                        </template>
                    </dl>
                </template>
            </div>
            <div
                class="flex flex-wrap justify-end gap-2 border-t border-border px-6 py-4"
            >
                <Button variant="outline" size="sm" as-child>
                    <Link :href="importUrl">
                        <Upload />
                        Importar CSV
                    </Link>
                </Button>
                <Button
                    v-if="canSplit"
                    variant="outline"
                    size="sm"
                    @click="$emit('split', statement.id)"
                >
                    <CalendarClock />
                    Parcelar fatura
                </Button>
                <Button size="sm" @click="$emit('pay', statement.id)">
                    <Check />
                    {{
                        statement.paidOn
                            ? 'Pagamento'
                            : isSplit
                              ? 'Marcar entrada paga'
                              : 'Marcar como paga'
                    }}
                </Button>
            </div>
        </template>
    </section>
</template>
