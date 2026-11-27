<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import InstallmentPlanController from '@/actions/App/Http/Controllers/InstallmentPlanController';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import RecurringBillController from '@/actions/App/Http/Controllers/RecurringBillController';
import RecurringIncomeController from '@/actions/App/Http/Controllers/RecurringIncomeController';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

defineProps<{ title: string; description: string }>();

const { isCurrentUrl } = useCurrentUrl();

const tabs = [
    { label: 'Categorias', href: CategoryController.index() },
    { label: 'Pessoas', href: PersonController.index() },
    { label: 'Formas de pagamento', href: PaymentSourceController.index() },
    { label: 'Recorrentes', href: RecurringBillController.index() },
    { label: 'Parcelamentos', href: InstallmentPlanController.index() },
    { label: 'Receitas', href: RecurringIncomeController.index() },
];
</script>

<template>
    <div class="flex flex-col gap-4 pb-2">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Cadastros
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ title }}
                </h1>
                <p class="mt-2 text-muted-foreground">{{ description }}</p>
            </div>
            <slot name="actions" />
        </div>

        <nav
            aria-label="Cadastros"
            class="flex max-w-full gap-0.5 self-start overflow-x-auto rounded-lg bg-muted p-0.5"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.label"
                :href="tab.href"
                :aria-current="isCurrentUrl(tab.href) ? 'page' : undefined"
                :class="[
                    'flex h-8 shrink-0 items-center rounded-md px-3 text-sm font-medium transition-colors',
                    isCurrentUrl(tab.href)
                        ? 'bg-card text-foreground shadow-sm'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
            >
                {{ tab.label }}
            </Link>
        </nav>
    </div>
</template>
