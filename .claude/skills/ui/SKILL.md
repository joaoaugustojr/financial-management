---
name: ui
description: Frontend standard for the Inertia + Vue 3 + shadcn-vue screens — mockups as source of truth, pages and components layout, forms with Inertia useForm, money and date formatting, status colors, keyboard-first interactions, theming and accessibility. Load whenever adding or changing anything under resources/js/ or resources/css/, or any Tailwind class.
---

# UI

## Source of truth

- **The approved mockups are the source of truth** (links in `docs/plan.md`). A screen is done only after it is compared with its mockup in a headless browser (agent-browser), on desktop (1440×900) and phone (390×844), in light and dark.
- UI text is **pt-BR**, written directly in the templates (one locale, no i18n library until a second one is needed).

## Layout

- `resources/js/pages/<domain>/<Page>.vue` (lowercase folder, as the starter kit does: `auth/`, `settings/`): one per `Inertia::render`. Pages compose; they don't hold big logic.
- `resources/js/components/ui/`: shadcn-vue, **our code**. Edit to match the mockups; never re-add with `--overwrite`. Add new ones with the shadcn-vue CLI **inside the container**: `vendor/bin/sail pnpm dlx shadcn-vue@latest add <name>` (the `shadcn-vue` skill shows `npx`; in this project always use the Sail + pnpm form). When a component depends on ones we already edited, pipe `yes n |` so the CLI keeps ours (it asks before overwriting `button`, etc.). Restart `sail pnpm run dev` after adding.
- `resources/js/components/<domain>/`: feature components. `resources/js/lib/`: pure helpers: `lib/money.ts` (`formatMoney`, `formatSignedMoney`, `centsToInput`), `lib/dates.ts` (every month and date format, `todayInput`, `currentMonthInput`, `formatPeriod`), `lib/plural.ts`.
- **Page prop types are generated**: `resources/js/types/generated.ts` comes from the PHP Data classes and enums (`vendor/bin/sail artisan typescript:transform`, run after changing a Data or enum; commit the result). Never hand-write a type that mirrors a Data.
- **Registry building blocks** (reuse, don't copy): `RegistryHeader` (tabs from `lib/registry.ts` → `registrySections`), `useRegistryEditor` (which record the dialog shows) + `EditorDialog` (modal) + `EditorForm` (create/edit shell inside it; the editor emits `done` on save/archive/delete and the page closes the dialog), `useRegistryForm` (editor form; reloads only when the selected id changes), `ClassificationFields` + `lib/classification.ts`, `ShowArchivedSwitch`, `ArchiveRecordButton`, `DeleteRecordButton` (with confirmation), `OptionSelect` (`none-label` for nullable choices), `MoneyInput`, `RegistryRow` (list row with the selected tint and dimmed state), `IconTile` (the neutral icon square). `EditorForm` hands the record id to its `#secondary` slot.

## Forms and navigation

- Forms use Inertia's `useForm`. **Validation is server-side only** (laravel-data rules); errors show under each field (`InputError`, `text-negative`) and **clear as soon as that field changes** (built into `useRegistryForm` / `InlineNameForm`). Don't duplicate server rules on the client.
- Fields in a multi-column row align to the top (`grid content-start gap-2` per field), so an error under one column doesn't stretch its neighbour.
- Submit buttons are disabled while `form.processing` and show a pending label ("Salvando…"). No success toasts for ordinary saves: the updated screen is the feedback. Show errors only.
- Destructive or sensitive actions confirm in a shadcn `AlertDialog`, never `window.confirm()`.
- Links and visits use Wayfinder routes. No hardcoded URLs.
- Partial reloads (`only: [...]`) when one widget changes, e.g. the balance after marking a bill paid.

## Money, dates, status

- Amounts arrive as **cents**. Show them only through `formatMoney(cents)` (`Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })`). Money inputs are `MoneyInput` (auto-formatted while typing).
- Months are shown as "jan/2027"; dates as `dd/mm`.
- **No native date/month/number inputs** (they render in the browser's language and ignore the theme): dates use `forms/DatePicker.vue`, months `forms/MonthPicker.vue` (both on `forms/CalendarPopover.vue`), whole numbers `forms/IntegerInput.vue` (digits only, `max-digits`). Every field takes `invalid` for its error state, money `forms/MoneyInput.vue` (bank-style mask: digits fill from the cents, "5000" → "50,00"). Every picker button uses `forms/PickerButton.vue`, which shares `selectTriggerClass` with the shadcn `SelectTrigger`.
- Status colors are **semantic tokens**: `--positive` (paid, received, money left), `--pending`, `--negative` (overdue, money short), each with a `-soft` background. `months/StatusBadge.vue` takes the tone, not a domain status. Each is defined in both `:root` and `.dark`. Color is never the only signal: pair it with a label or icon.
- Third-party amounts ("reembolsado por") are visually distinct wherever they sit next to my own.

## Keyboard-first (categorization and fast entry)

- Long pickers (subcategory, and later person/category in the import) are **Popover + Command** with search on top, groups by category and a check on the chosen item: see `forms/SubcategorySelect.vue`. Short fixed lists (payment kind, payment source, "para quem") may stay a plain `Select` (`OptionSelect`). "Criar 'X'" when nothing matches comes with the import screen.
- shadcn components import `cn` from `@/lib/utils`; if the CLI adds `import { cn } from "cn"` (and the `cn` package), switch it back.
- In the categorization list: arrow keys move between rows, Space selects, the picker applies to every selected row, then focus moves to the next uncategorized row.
- Every action reachable by mouse is reachable by keyboard; focus is always visible.

## Visual system (from the approved mockups)

- **One font: Geist** (Geist Mono only for `kbd`). Figures use weight 600, `tracking-tight`, `tabular-nums`. No serif display font.
- **Palette:** shadcn "stone" neutrals. `--primary` is near-black in light and near-white in dark. Category icon tiles are neutral (`bg-secondary text-foreground`); no gold or other accent hue. Light theme: warm grey background (`#F2F1EE`) under white cards. The status tokens (positive/negative, paid/pending/overdue, third-party) each have a light and a dark value.
- **The projected-balance hero** is a dark card in both themes, with a neutral border and no colored hairline.
- Rows never get a colored left border to show focus or selection: use a background tint and the control's own focus ring.
- **shadcn components at their default sizes:** Button `h-9` (`sm` `h-8`, icon `size-9`), controls `rounded-md` (8px), cards `rounded-xl` (14px) with `p-6`, Badge `rounded-md` `h-[22px]`. Spacing: **one gap token, 16px, between every card, column and section** (12px on phones); 24px padding inside cards. Don't invent sizes.

## Tailwind: standard classes only

- The mockups are written in plain CSS with pixel values. When implementing, **translate each value to the nearest standard Tailwind class** (`gap-4`, `p-6`, `rounded-xl`, `text-sm`, `size-9`), even when it differs by a pixel or two from the mockup.
- **No arbitrary values:** never `p-[16px]`, `text-[13px]`, `rounded-[7px]`, `h-[22px]`. If a value is not on the scale, round it to the nearest step.
- Colors only through the theme tokens (`bg-card`, `text-muted-foreground`, `border-border`, plus our status tokens registered in `@theme`). Never `bg-[#F2F1EE]`.
- Spacing reference: card gap `gap-4` (`gap-3` on phones), card padding `p-6`, page padding `px-8 pt-8 pb-20`.

## Styling and theme

- **`resources/css/app.css` belongs to the shadcn-vue CLI** (it rewrites it on `init`/`add`); never edit it by hand beyond the final `@import './brand.css';`. **All brand tokens live in `resources/css/brand.css`**: stone palette, Geist (self-hosted via `@fontsource-variable`), and the app tokens exposed as Tailwind colors: `positive`, `negative`, `pending` (+ `-soft`), `third-party`, `hero*`. Use them as `text-positive`, `bg-pending-soft`, etc.
- The app shell is `AppHeaderLayout` + `AppHeader` (top nav, `AppearanceTabs` Sistema/Claro/Escuro). Add a nav item to `navItems` in `AppHeader.vue` when its screen ships, never before.
- Tailwind utilities with **semantic tokens only** (`bg-background`, `text-muted-foreground`, `bg-primary`). No raw hex colors or palette classes in components.
- Light, dark and system through the starter kit's appearance setting. Every screen works in both.
- Icons from `@lucide/vue` (the package the starter kit ships), imported explicitly. Icon-only buttons get a pt-BR `aria-label`.
- **Every button carries an icon before its label** (Importar → upload, Nova/Adicionar → plus, Marcar como paga → check, Copiar → copy, Expandir/Recolher → chevrons). Nav items, section titles and summary cards carry icons too; decorative icons are `aria-hidden`.
- Category icons come from the category's stored icon name (curated Lucide list), shown in a tinted square.
- Tables of money align numbers right with `tabular-nums`.
- Charts use the shadcn-vue chart components and the same semantic tokens.

## Code

- `<script setup lang="ts">`, typed props, no `any`. Logic beyond a simple expression goes into a `computed` or a function.
- No comments in `.vue` files.
