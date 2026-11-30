import type { FormDataKeys, FormDataType } from '@inertiajs/core';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

/**
 * The editor form of a registry dialog. It reloads only when the selected record
 * changes: every Inertia visit hands back new prop objects, and watching those
 * would wipe what the user is typing.
 */
export function useRegistryForm<
    TRecord extends { id: number },
    TForm extends FormDataType<TForm>,
>(
    record: () => TRecord | null,
    toForm: (record: TRecord | null) => TForm,
    urls: { store: () => string; update: (id: number) => string },
    onSaved: () => void = () => {},
) {
    const form = useForm<TForm>(toForm(null));

    watch(
        () => record()?.id,
        () => {
            form.clearErrors();
            form.defaults(toForm(record()));
            form.reset();
        },
        { immediate: true },
    );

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

    const submit = () => {
        const current = record();

        if (current) {
            form.patch(urls.update(current.id), {
                preserveScroll: true,
                onSuccess: onSaved,
            });

            return;
        }

        form.post(urls.store(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onSaved();
            },
        });
    };

    return { form, submit };
}
