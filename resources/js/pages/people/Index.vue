<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, Pencil, Plus } from '@lucide/vue';
import { ref } from 'vue';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import InlineNameForm from '@/components/InlineNameForm.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { getInitials } from '@/composables/useInitials';
import type { Person } from '@/types/people';

defineProps<{ people: Person[]; showArchived: boolean }>();

const isAdding = ref(false);
const renamingId = ref<number | null>(null);

const setArchived = (person: Person, archived: boolean) =>
    router.patch(
        (archived ? PersonController.archive : PersonController.restore).url(
            person.id,
        ),
        {},
        { preserveScroll: true },
    );

const toggleArchived = (value: boolean) =>
    router.get(PersonController.index.url(), value ? { archived: 1 } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
</script>

<template>
    <Head title="Pessoas" />

    <RegistryHeader
        title="Pessoas"
        description="Quem aparece em “para quem” (gasto seu, feito para alguém) e “reembolsado por” (alguém que usou seu cartão e te paga de volta)."
    >
        <template #actions>
            <Button @click="isAdding = true">
                <Plus />
                Nova pessoa
            </Button>
        </template>
    </RegistryHeader>

    <Card class="gap-0 py-0">
        <CardHeader
            class="flex flex-row items-center justify-between gap-4 py-5"
        >
            <div>
                <CardTitle>Pessoas</CardTitle>
                <CardDescription class="mt-1">
                    {{ people.length }}
                    {{ people.length === 1 ? 'pessoa' : 'pessoas' }}
                </CardDescription>
            </div>
            <div class="flex items-center gap-2">
                <Switch
                    id="show-archived"
                    :model-value="showArchived"
                    @update:model-value="toggleArchived"
                />
                <Label for="show-archived">Mostrar arquivadas</Label>
            </div>
        </CardHeader>

        <ul class="border-t border-border">
            <li v-if="isAdding" class="border-b border-border px-6 py-3">
                <InlineNameForm
                    :url="PersonController.store.url()"
                    method="post"
                    label="Nome da nova pessoa"
                    @done="isAdding = false"
                />
            </li>
            <li
                v-for="person in people"
                :key="person.id"
                :class="[
                    'flex items-center gap-3 border-b border-border px-6 py-3 last:border-b-0 hover:bg-muted',
                    person.archived && 'opacity-60',
                ]"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-secondary text-xs font-semibold"
                    aria-hidden="true"
                    >{{ getInitials(person.name) }}</span
                >
                <div v-if="renamingId === person.id" class="flex-1">
                    <InlineNameForm
                        :url="PersonController.update.url(person.id)"
                        method="patch"
                        :label="`Novo nome de ${person.name}`"
                        :initial-name="person.name"
                        @done="renamingId = null"
                    />
                </div>
                <template v-else>
                    <span class="flex flex-1 items-center gap-2 font-medium">
                        {{ person.name }}
                        <Badge v-if="person.archived" variant="outline"
                            >Arquivada</Badge
                        >
                    </span>
                    <Button
                        v-if="!person.archived"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Renomear ${person.name}`"
                        @click="renamingId = person.id"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="
                            person.archived
                                ? `Restaurar ${person.name}`
                                : `Arquivar ${person.name}`
                        "
                        :title="person.archived ? 'Restaurar' : 'Arquivar'"
                        @click="setArchived(person, !person.archived)"
                    >
                        <component
                            :is="person.archived ? ArchiveRestore : Archive"
                        />
                    </Button>
                </template>
            </li>
            <li
                v-if="people.length === 0 && !isAdding"
                class="px-6 py-10 text-center text-muted-foreground"
            >
                Ninguém cadastrado ainda.
            </li>
        </ul>
    </Card>
</template>
