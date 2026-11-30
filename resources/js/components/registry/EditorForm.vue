<script setup lang="ts">
import { Check, Plus } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    title: string;
    description: string;
    recordId: number | null;
    processing: boolean;
}>();
defineEmits<{ submit: [] }>();
</script>

<template>
    <DialogHeader>
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription>{{ description }}</DialogDescription>
    </DialogHeader>
    <form class="flex flex-col gap-6" @submit.prevent="$emit('submit')">
        <div class="flex flex-col gap-4">
            <slot />
        </div>
        <DialogFooter class="flex-row justify-between gap-2 sm:justify-between">
            <slot v-if="recordId !== null" name="secondary" :id="recordId" />
            <span v-else></span>
            <Button type="submit" :disabled="processing">
                <Spinner v-if="processing" />
                <component :is="recordId !== null ? Check : Plus" v-else />
                {{ recordId !== null ? 'Salvar' : 'Criar' }}
            </Button>
        </DialogFooter>
    </form>
</template>
