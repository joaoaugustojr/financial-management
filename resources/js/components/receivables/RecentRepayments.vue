<script setup lang="ts">
import RepaymentController from '@/actions/App/Http/Controllers/RepaymentController';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import { formatDay } from '@/lib/dates';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/lib/initials';
import { formatMoney } from '@/lib/money';
import type { RepaymentData } from '@/types/generated';

defineProps<{ repayments: RepaymentData[] }>();
</script>

<template>
    <section
        v-if="repayments.length > 0"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <h2 class="px-6 py-4 text-base font-semibold tracking-tight">
            Recebimentos recentes
        </h2>
        <ul class="border-t border-border">
            <li
                v-for="repayment in repayments"
                :key="repayment.id"
                class="flex items-center justify-between gap-3 border-b border-border py-2 pr-3 pl-6 last:border-b-0"
            >
                <span class="flex min-w-0 items-center gap-3">
                    <Avatar
                        class="size-8 shrink-0 ring-1 ring-border"
                        aria-hidden="true"
                    >
                        <AvatarFallback
                            class="bg-secondary text-xs font-semibold text-foreground"
                            >{{
                                getInitials(repayment.personName)
                            }}</AvatarFallback
                        >
                    </Avatar>
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{
                            repayment.personName
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            formatDay(repayment.receivedOn)
                        }}</span>
                    </span>
                </span>
                <span class="flex shrink-0 items-center gap-1">
                    <span class="font-medium text-positive tabular-nums"
                        >+ {{ formatMoney(repayment.amountCents) }}</span
                    >
                    <DeleteRecordButton
                        :url="RepaymentController.destroy.url(repayment.id)"
                        title="Excluir recebimento?"
                        :description="`${repayment.personName} volta a dever ${formatMoney(repayment.amountCents)}, e o saldo realizado do mês do recebimento diminui.`"
                    />
                </span>
            </li>
        </ul>
    </section>
</template>
