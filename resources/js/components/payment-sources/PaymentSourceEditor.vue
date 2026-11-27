<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Archive, Check, Plus } from '@lucide/vue';
import { computed, watch } from 'vue';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { paymentKinds } from '@/lib/paymentKinds';
import type { PaymentKind, PaymentSource } from '@/types/paymentSources';

const props = defineProps<{ source: PaymentSource | null }>();
const emit = defineEmits<{ archived: [] }>();

const form = useForm<{
    name: string;
    kind: PaymentKind;
    closing_day: string;
    due_day: string;
}>({ name: '', kind: 'credit_card', closing_day: '', due_day: '' });

const isEditing = computed(() => props.source !== null);
const isCard = computed(() => form.kind === 'credit_card');

watch(
    () => props.source,
    (source) => {
        form.clearErrors();
        form.defaults({
            name: source?.name ?? '',
            kind: source?.kind ?? 'credit_card',
            closing_day: source?.closingDay?.toString() ?? '',
            due_day: source?.dueDay?.toString() ?? '',
        });
        form.reset();
    },
    { immediate: true },
);

const submit = () => {
    if (props.source) {
        form.patch(PaymentSourceController.update.url(props.source.id), {
            preserveScroll: true,
        });

        return;
    }

    form.post(PaymentSourceController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const archive = () => {
    if (props.source) {
        router.patch(
            PaymentSourceController.archive.url(props.source.id),
            {},
            { preserveScroll: true, onSuccess: () => emit('archived') },
        );
    }
};
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{
                isEditing
                    ? 'Editar forma de pagamento'
                    : 'Nova forma de pagamento'
            }}</CardTitle>
            <CardDescription>{{
                isEditing
                    ? source?.name
                    : 'Cartões precisam dos dias de fechamento e vencimento.'
            }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="submit">
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2">
                    <Label for="source-name">Nome</Label>
                    <Input
                        id="source-name"
                        v-model="form.name"
                        maxlength="60"
                        placeholder="Ex.: Nubank"
                        :aria-invalid="!!form.errors.name"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="source-kind">Tipo</Label>
                    <Select v-model="form.kind">
                        <SelectTrigger id="source-kind" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="(kind, value) in paymentKinds"
                                :key="value"
                                :value="value"
                            >
                                <component :is="kind.icon" />
                                {{ kind.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.kind" />
                </div>
                <div v-if="isCard" class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="source-closing">Dia de fechamento</Label>
                        <Input
                            id="source-closing"
                            v-model="form.closing_day"
                            type="number"
                            min="1"
                            max="31"
                            inputmode="numeric"
                            :aria-invalid="!!form.errors.closing_day"
                        />
                        <InputError :message="form.errors.closing_day" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="source-due">Dia de vencimento</Label>
                        <Input
                            id="source-due"
                            v-model="form.due_day"
                            type="number"
                            min="1"
                            max="31"
                            inputmode="numeric"
                            :aria-invalid="!!form.errors.due_day"
                        />
                        <InputError :message="form.errors.due_day" />
                    </div>
                </div>
            </CardContent>
            <CardFooter class="mt-6 flex justify-between gap-2">
                <Button
                    v-if="isEditing"
                    type="button"
                    variant="ghost"
                    class="text-negative hover:text-negative"
                    @click="archive"
                >
                    <Archive />
                    Arquivar
                </Button>
                <span v-else></span>
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    <component :is="isEditing ? Check : Plus" v-else />
                    {{ isEditing ? 'Salvar' : 'Criar' }}
                </Button>
            </CardFooter>
        </form>
    </Card>
</template>
