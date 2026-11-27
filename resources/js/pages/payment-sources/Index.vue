<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArchiveRestore, Pencil, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import PaymentSourceEditor from '@/components/payment-sources/PaymentSourceEditor.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { paymentKinds } from '@/lib/paymentKinds';
import type { PaymentSource } from '@/types/paymentSources';

const props = defineProps<{
    sources: PaymentSource[];
    showArchived: boolean;
}>();

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.sources.find((s) => s.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId, 'source-editor');

const detail = (source: PaymentSource) =>
    source.kind === 'credit_card'
        ? `Fecha dia ${source.closingDay} · vence dia ${source.dueDay}`
        : paymentKinds[source.kind].label;

const restore = (source: PaymentSource) =>
    router.patch(
        PaymentSourceController.restore.url(source.id),
        {},
        { preserveScroll: true },
    );

const toggleArchived = (value: boolean) =>
    router.get(
        PaymentSourceController.index.url(),
        value ? { archived: 1 } : {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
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

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <div class="flex min-w-0 flex-col gap-4 lg:flex-1">
            <div class="flex items-center justify-end gap-2">
                <Switch
                    id="show-archived"
                    :model-value="showArchived"
                    @update:model-value="toggleArchived"
                />
                <Label for="show-archived">Mostrar arquivadas</Label>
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
                            @click="restore(source)"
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
        </div>

        <aside
            id="source-editor"
            class="scroll-mt-20 lg:sticky lg:top-24 lg:w-96"
        >
            <PaymentSourceEditor
                :source="editing"
                @archived="editingId = null"
            />
        </aside>
    </div>
</template>
