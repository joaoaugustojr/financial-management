<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarX } from '@lucide/vue';
import { computed } from 'vue';
import MonthController from '@/actions/App/Http/Controllers/MonthController';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import type { BillData, IncomeData } from '@/types/generated';

const props = defineProps<{
    month: string;
    title: string;
    bills: BillData[];
    incomes: IncomeData[];
}>();

const plural = (count: number, one: string, many: string) =>
    `${count} ${count === 1 ? one : many}`;

const description = computed(() => {
    const settled =
        props.bills.filter((bill) => bill.paidOn).length +
        props.incomes.filter((income) => income.receivedOn).length;
    const removed = `Saem ${plural(props.bills.length, 'conta', 'contas')} e ${plural(props.incomes.length, 'receita', 'receitas')} deste mês`;
    const lost =
        settled > 0
            ? `, com ${plural(settled, 'pagamento ou recebimento já marcado', 'pagamentos e recebimentos já marcados')}`
            : '';

    return `${removed}${lost}. Os cadastros não mudam: ajuste o que faltou e abra o mês de novo.`;
});

const undo = () =>
    router.delete(MonthController.destroy.url(props.month), {
        preserveScroll: true,
    });
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <Button variant="outline">
                <CalendarX />
                Desfazer abertura
            </Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle
                    >Desfazer a abertura de {{ title }}?</AlertDialogTitle
                >
                <AlertDialogDescription>{{
                    description
                }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancelar</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-negative text-white hover:bg-negative/90"
                    @click="undo"
                    >Desfazer abertura</AlertDialogAction
                >
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
