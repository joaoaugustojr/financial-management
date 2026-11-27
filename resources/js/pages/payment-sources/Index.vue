<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArchiveRestore, Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import PaymentSourceEditor from '@/components/payment-sources/PaymentSourceEditor.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import RegistrySplit from '@/components/registry/RegistrySplit.vue';
import ShowArchivedSwitch from '@/components/registry/ShowArchivedSwitch.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { paymentKinds } from '@/lib/paymentKinds';
import { setArchived } from '@/lib/registry';
import type { PaymentSourceData } from '@/types/generated';

const props = defineProps<{
    sources: PaymentSourceData[];
    showArchived: boolean;
}>();

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.sources.find((s) => s.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId);

const detail = (source: PaymentSourceData) =>
    source.kind === 'credit_card'
        ? `Fecha dia ${source.closingDay} · vence dia ${source.dueDay}`
        : paymentKinds[source.kind].label;
</script>

<template>
    <Head title="Formas de pagamento" />

    <RegistryHeader
        title="Formas de pagamento"
        description="Cartões, boleto, PIX, débito automático e dinheiro. Conta em débito automático é marcada como paga sozinha no vencimento."
    >
        <template #actions>
            <Button @click="openEditor(null)">
                <Plus />
                Nova forma de pagamento
            </Button>
        </template>
    </RegistryHeader>

    <RegistrySplit>
        <div class="flex justify-end">
            <ShowArchivedSwitch :show-archived="showArchived" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <Card
                v-for="source in sources"
                :key="source.id"
                :class="[
                    'gap-3 px-6',
                    source.id === editingId && 'ring-2 ring-ring',
                    source.archived && 'opacity-60',
                ]"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary"
                        >
                            <component
                                :is="paymentKinds[source.kind].icon"
                                class="size-4"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="truncate font-semibold">{{
                            source.name
                        }}</span>
                    </div>
                    <Badge v-if="source.archived" variant="outline"
                        >Arquivada</Badge
                    >
                    <Badge v-else variant="secondary">{{
                        paymentKinds[source.kind].label
                    }}</Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ detail(source) }}
                </p>
                <div>
                    <Button
                        v-if="source.archived"
                        variant="ghost"
                        size="sm"
                        @click="
                            setArchived(
                                PaymentSourceController.archived.url(source.id),
                                false,
                            )
                        "
                    >
                        <ArchiveRestore />
                        Restaurar
                    </Button>
                    <Button
                        v-else
                        variant="ghost"
                        size="sm"
                        :aria-label="`Editar ${source.name}`"
                        @click="openEditor(source.id)"
                    >
                        <Pencil />
                        Editar
                    </Button>
                </div>
            </Card>
        </div>

        <template #editor>
            <PaymentSourceEditor
                :source="editing"
                @archived="editingId = null"
            />
        </template>
    </RegistrySplit>
</template>
