<script setup lang="ts">
import { ref } from 'vue';
import LoanController from '@/actions/App/Http/Controllers/LoanController';
import DatePicker from '@/components/forms/DatePicker.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import PersonPicker from '@/components/forms/PersonPicker.vue';
import InputError from '@/components/InputError.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCreateOptions } from '@/composables/useCreateOptions';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { todayInput } from '@/lib/dates';
import { centsToInput } from '@/lib/money';
import type { LoanData, PersonData } from '@/types/generated';

const props = defineProps<{ loan: LoanData | null; people: PersonData[] }>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.loan,
    (loan) => ({
        debtor_id: loan?.personId ?? (null as number | null),
        description: loan?.description ?? 'Empréstimo',
        amount: loan ? centsToInput(loan.amountCents) : '',
        lent_on: loan?.lentOn ?? todayInput(),
        due_on: loan?.dueOn ?? '',
    }),
    {
        store: () => LoanController.store.url(),
        update: (id) => LoanController.update.url(id),
    },
    () => emit('done'),
);

const isPickingPerson = ref(false);
const { createPerson } = useCreateOptions();
</script>

<template>
    <EditorForm
        :title="loan ? 'Editar empréstimo' : 'Novo empréstimo'"
        description="Dinheiro que você emprestou. Sai do saldo realizado no mês do empréstimo e volta quando a pessoa paga."
        :record-id="loan?.id ?? null"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label>Pessoa</Label>
            <PersonPicker
                v-model:open="isPickingPerson"
                :people="people"
                :person-id="form.debtor_id"
                label="Pessoa"
                none-label="Ninguém"
                placeholder="Escolher…"
                @pick="form.debtor_id = $event"
                @create="createPerson($event, (id) => (form.debtor_id = id))"
            />
            <InputError :message="form.errors.debtor_id" />
        </div>
        <div class="grid content-start gap-2">
            <Label for="loan-description">Descrição</Label>
            <Input
                id="loan-description"
                v-model="form.description"
                maxlength="80"
                :aria-invalid="!!form.errors.description"
            />
            <InputError :message="form.errors.description" />
        </div>
        <div class="grid content-start gap-2">
            <Label for="loan-amount">Valor</Label>
            <MoneyInput
                id="loan-amount"
                v-model="form.amount"
                :invalid="!!form.errors.amount"
            />
            <InputError :message="form.errors.amount" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="loan-lent-on">Data</Label>
                <DatePicker
                    id="loan-lent-on"
                    v-model="form.lent_on"
                    :invalid="!!form.errors.lent_on"
                />
                <InputError :message="form.errors.lent_on" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="loan-due-on">Combinado para (opcional)</Label>
                <DatePicker
                    id="loan-due-on"
                    v-model="form.due_on"
                    :invalid="!!form.errors.due_on"
                    optional
                    placeholder="Sem data"
                />
                <InputError :message="form.errors.due_on" />
            </div>
        </div>

        <template #secondary="{ id }">
            <DeleteRecordButton
                :url="LoanController.destroy.url(id)"
                title="Excluir empréstimo?"
                description="O empréstimo sai de A receber. Os recebimentos da pessoa continuam e passam a abater as outras dívidas."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>
</template>
