import type { FormDataKeys, FormDataType } from '@inertiajs/core';
import type { InertiaForm } from '@inertiajs/vue3';
import { watch } from 'vue';

export function useClearErrorsOnChange<TForm extends FormDataType<TForm>>(
    form: InertiaForm<TForm>,
) {
    watch(
        () => ({ ...form.data() }),
        (now, before) => {
            const changed = Object.keys(now).filter(
                (key) => now[key as keyof TForm] !== before[key as keyof TForm],
            ) as FormDataKeys<TForm>[];

            if (changed.length > 0) {
                form.clearErrors(...changed);
            }
        },
    );
}
