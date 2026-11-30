<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChartColumn,
    Menu,
    SlidersHorizontal,
    TrendingUp,
    Upload,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import ChartsController from '@/actions/App/Http/Controllers/ChartsController';
import MonthController from '@/actions/App/Http/Controllers/MonthController';
import ProjectionController from '@/actions/App/Http/Controllers/ProjectionController';
import ReceivablesController from '@/actions/App/Http/Controllers/ReceivablesController';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/lib/initials';
import { isRegistryUrl, registrySections } from '@/lib/registry';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const auth = computed(() => page.props.auth);
const { currentUrl, isCurrentUrl } = useCurrentUrl();

const navItems: (NavItem & { matches?: (path: string) => boolean })[] = [
    {
        title: 'Mês',
        href: dashboard(),
        icon: CalendarDays,
        matches: (path) =>
            path.startsWith(MonthController.show.definition.url.split('{')[0]),
    },
    {
        title: 'Importar',
        href: CardStatementController.create(),
        icon: Upload,
    },
    {
        title: 'Projeção',
        href: ProjectionController.index(),
        icon: TrendingUp,
    },
    {
        title: 'Gráficos',
        href: ChartsController.index(),
        icon: ChartColumn,
    },
    {
        title: 'A receber',
        href: ReceivablesController.index(),
        icon: Users,
    },
    {
        title: 'Cadastros',
        href: registrySections[0].href,
        icon: SlidersHorizontal,
        matches: isRegistryUrl,
    },
];

const isActive = (item: (typeof navItems)[number]) =>
    isCurrentUrl(item.href) || (item.matches?.(currentUrl.value) ?? false);

const linkClass = (item: (typeof navItems)[number]) => [
    'flex h-9 items-center gap-2 rounded-lg px-3 text-sm font-medium transition-colors',
    isActive(item)
        ? 'bg-secondary text-foreground ring-1 ring-border'
        : 'text-muted-foreground hover:bg-accent hover:text-foreground',
];
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-border bg-background/85 backdrop-blur-md"
    >
        <div
            class="mx-auto flex min-h-16 max-w-7xl items-center gap-6 px-4 py-3 md:px-8"
        >
            <Sheet>
                <SheetTrigger :as-child="true">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="lg:hidden"
                        aria-label="Abrir menu"
                    >
                        <Menu class="size-5" />
                    </Button>
                </SheetTrigger>
                <SheetContent side="left" class="w-72 p-6">
                    <SheetHeader class="p-0">
                        <SheetTitle class="sr-only">Menu</SheetTitle>
                        <div class="flex items-center">
                            <AppLogo />
                        </div>
                    </SheetHeader>
                    <nav
                        class="mt-6 flex flex-col gap-1"
                        aria-label="Principal"
                    >
                        <Link
                            v-for="item in navItems"
                            :key="item.title"
                            :href="item.href"
                            :class="linkClass(item)"
                        >
                            <component
                                :is="item.icon"
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{ item.title }}
                        </Link>
                    </nav>
                    <div class="mt-6">
                        <AppearanceTabs />
                    </div>
                </SheetContent>
            </Sheet>

            <Link :href="dashboard()" class="flex items-center">
                <AppLogo />
            </Link>

            <nav
                class="hidden flex-1 items-center gap-0.5 lg:flex"
                aria-label="Principal"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    :class="linkClass(item)"
                    :aria-current="isActive(item) ? 'page' : undefined"
                >
                    <component
                        :is="item.icon"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ item.title }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-3">
                <div class="hidden md:block">
                    <AppearanceTabs />
                </div>

                <DropdownMenu>
                    <DropdownMenuTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            size="icon"
                            class="rounded-full"
                            aria-label="Menu do usuário"
                        >
                            <Avatar class="size-8">
                                <AvatarFallback
                                    class="bg-secondary text-xs font-semibold text-foreground"
                                >
                                    {{ getInitials(auth.user.name) }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <UserMenuContent :user="auth.user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>
