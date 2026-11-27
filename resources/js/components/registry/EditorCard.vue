<script setup lang="ts">
import { Check, Plus } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    title: string;
    description: string;
    isEditing: boolean;
    processing: boolean;
}>();
defineEmits<{ submit: [] }>();
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{ title }}</CardTitle>
            <CardDescription>{{ description }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="$emit('submit')">
            <CardContent class="flex flex-col gap-4">
                <slot />
            </CardContent>
            <CardFooter class="mt-6 flex justify-between gap-2">
                <slot v-if="isEditing" name="secondary" />
                <span v-else></span>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    <component :is="isEditing ? Check : Plus" v-else />
                    {{ isEditing ? 'Salvar' : 'Criar' }}
                </Button>
            </CardFooter>
        </form>
    </Card>
</template>
