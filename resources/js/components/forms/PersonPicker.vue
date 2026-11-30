<script setup lang="ts">
import { Check, User } from '@lucide/vue';
import { computed } from 'vue';
import CommandCreateItem from '@/components/forms/CommandCreateItem.vue';
import PickerButton from '@/components/forms/PickerButton.vue';
import {
    Command,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { PersonData } from '@/types/generated';

const props = defineProps<{
    people: PersonData[];
    personId: number | null;
    noneLabel: string;
    label: string;
    placeholder?: string;
}>();
const emit = defineEmits<{
    pick: [personId: number | null];
    create: [name: string];
}>();
const isOpen = defineModel<boolean>('open', { required: true });

const active = computed(() =>
    props.people.filter((person) => !person.archived),
);
const selected = computed(
    () => props.people.find((person) => person.id === props.personId) ?? null,
);

const pick = (personId: number | null) => {
    isOpen.value = false;
    emit('pick', personId);
};

const create = (name: string) => {
    isOpen.value = false;
    emit('create', name);
};
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <PickerButton
                role="combobox"
                :aria-expanded="isOpen"
                :aria-label="`${label}: ${selected?.name ?? noneLabel}`"
                :is-empty="!selected"
            >
                <span class="truncate">{{
                    selected?.name ?? placeholder ?? noneLabel
                }}</span>
            </PickerButton>
        </PopoverTrigger>
        <PopoverContent class="w-64 p-0" align="start">
            <Command>
                <CommandInput :placeholder="`${label}: buscar ou criar…`" />
                <CommandList>
                    <CommandGroup>
                        <CommandItem value="none" @select="pick(null)">
                            {{ noneLabel }}
                            <Check
                                v-if="personId === null"
                                class="ml-auto"
                                aria-hidden="true"
                            />
                        </CommandItem>
                        <CommandItem
                            v-for="person in active"
                            :key="person.id"
                            :value="person.id"
                            @select="pick(person.id)"
                        >
                            <User aria-hidden="true" />
                            {{ person.name }}
                            <Check
                                v-if="person.id === personId"
                                class="ml-auto"
                                aria-hidden="true"
                            />
                        </CommandItem>
                    </CommandGroup>
                    <CommandCreateItem
                        label="Criar pessoa"
                        :existing="people.map((person) => person.name)"
                        @create="create"
                    />
                </CommandList>
            </Command>
        </PopoverContent>
    </Popover>
</template>
