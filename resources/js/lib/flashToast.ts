import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
}

/** Validation errors of a background save (no form on screen to show them under a field). */
export function showFirstError(errors: Record<string, string>): void {
    toast.error(Object.values(errors)[0] ?? 'Não foi possível salvar.');
}
