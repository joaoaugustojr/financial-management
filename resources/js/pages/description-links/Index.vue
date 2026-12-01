<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DescriptionLinkRow from '@/components/description-links/DescriptionLinkRow.vue';
import SearchInput from '@/components/forms/SearchInput.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { plural } from '@/lib/plural';
import { normalizeSearch } from '@/lib/search';
import type {
    CategoryData,
    DescriptionLinkData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    links: DescriptionLinkData[];
    categories: CategoryData[];
    people: PersonData[];
}>();

const search = ref('');
const visible = computed(() => {
    const term = normalizeSearch(search.value);

    return term
        ? props.links.filter((link) => link.description.includes(term))
        : props.links;
});
</script>

<template>
    <Head title="Vínculos" />

    <RegistryHeader
        title="Vínculos"
        description="Como cada descrição do cartão chega categorizada na importação. São criados ao categorizar; corrigir ou remover aqui vale para as próximas importações."
    />

    <Card class="gap-0 py-0">
        <CardHeader
            class="flex flex-row flex-wrap items-center justify-between gap-4 py-5"
        >
            <div>
                <CardTitle>Vínculos</CardTitle>
                <CardDescription class="mt-1">
                    {{ plural(visible.length, 'vínculo', 'vínculos') }}
                </CardDescription>
            </div>
            <SearchInput v-model="search" label="Buscar descrição" />
        </CardHeader>

        <ul class="border-t border-border">
            <DescriptionLinkRow
                v-for="link in visible"
                :key="link.id"
                :link="link"
                :categories="categories"
                :people="people"
            />
            <li
                v-if="visible.length === 0"
                class="px-6 py-8 text-center text-sm text-muted-foreground"
            >
                {{
                    links.length === 0
                        ? 'Nenhum vínculo ainda. Eles nascem ao categorizar lançamentos na importação.'
                        : 'Nenhum vínculo com essa descrição.'
                }}
            </li>
        </ul>
    </Card>
</template>
