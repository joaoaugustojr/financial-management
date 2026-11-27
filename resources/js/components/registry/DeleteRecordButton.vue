<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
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

const props = defineProps<{
    url: string;
    title: string;
    description: string;
}>();
const emit = defineEmits<{ deleted: [] }>();

const destroy = () =>
    router.delete(props.url, {
        preserveScroll: true,
        onSuccess: () => emit('deleted'),
    });
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <Button
                type="button"
                variant="ghost"
                class="text-negative hover:text-negative"
            >
                <Trash2 />
                Excluir
            </Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription>{{
                    description
                }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancelar</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-negative text-white hover:bg-negative/90"
                    @click="destroy"
                    >Excluir</AlertDialogAction
                >
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
