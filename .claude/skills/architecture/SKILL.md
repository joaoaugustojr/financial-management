---
name: architecture
description: Mandatory conventions for this Laravel + Inertia monolith — language, request flow (Route → Data → Action → Model → Inertia), multi-tenancy by account, money and month rules, database, tests and comments. Load before writing, editing, reviewing or planning anything under app/, routes/, database/, tests/ or resources/js/.
---

# Architecture

Background: `docs/decisions.md` (pt-BR). Progress: `docs/plan.md`. Read the decisions before designing anything new.

## 1. Language

- **Everything in code is English:** identifiers, files, folders, **routes and URLs** (`/months/2027-01`, not `/meses`), tables, columns, comments, test names, commit messages.
- **Only text the user sees is pt-BR:** labels, buttons, headings, flash and validation messages, `aria-label`s, page titles.
- `docs/` is written in pt-BR.

## 2. Request flow

```
Route → Controller → Data (spatie/laravel-data) → Action → Model(s) → Data → Inertia::render / redirect
```

- **Controller:** receives the request, resolves the Data object, calls **exactly one** Action, returns `Inertia::render('Domain/Page', [...])` (reads) or a redirect with a flash message (writes). No queries, no business rules, no manual validation.
- **Data (`app/Data/<Domain>/`):** every input and every page prop. Validation lives in constructor attributes. **Never pass an Eloquent model as an Inertia prop.** Wrap it in a Data object so only the chosen fields reach the browser.
- **Persistence with no rule stays in the controller:** saving a validated Data (`Model::create($data->toArray())`, `$model->update($data->toArray())`), deleting, toggling `active`, `setArchived()`. Writing an Action for these only adds a wrapper. Input Data use `#[MapName(SnakeCaseMapper::class)]` so `toArray()` matches the columns; data normalization (e.g. a card-only field) lives in the Data's `prepareForPipeline()`.
- **Model capabilities are traits in `app/Models/Concerns/`:** `BelongsToAccount` (tenant), `Archivable` (`archived_at`, `withoutArchived()`, `setArchived()`, one `PATCH …/archived` route), `HasClassification` (subcategory, person, payment source, with `ClassificationData`/`ClassificationRules`). Use them; don't re-declare those columns' logic.
- **Validation building blocks:** `TenantRule::exists()` / `uniqueName()`, `App\Rules\MoneyAmount`, field names in `lang/pt_BR/validation.php` → `attributes` (not per-Data `attributes()`).
- **New account = `CreateAccountAction`** (account, first user, default registry inside `CurrentAccount::runAs`). Seeders must keep model events on: the tenant trait depends on them.
- **Action (`app/Actions/<Domain>/`):** a use case **with a business rule**, one public `handle()`. An index page may combine its list Action with `ListFormOptionsAction` (the shared pickers). Receives Data and Models; returns Models, Data or Collections; never touches `Request` or returns a response. Use `DB::transaction()` whenever more than one row must change together. Names: `OpenMonthAction`, `ImportCardStatementAction`, `CategorizeTransactionsAction`. Avoid vague verbs (`Process…`, `Handle…`, `Save…`).
- **Model:** relationships, scopes, casts. No workflows.
- **Pure calculations** (installment position, projection, description normalization, CSV parsing) live in plain classes under `app/Support/<Domain>/` with no DB access, so they are unit-tested directly.
- Validation errors flow back to the Inertia form on their own (`ValidationException` → redirect with errors). Business failures throw a domain exception that becomes a validation-style error. Don't build error arrays by hand.
- Frontend URLs come from **Wayfinder** (shipped with the starter kit). Never hardcode a path in Vue.

## 3. Multi-tenancy (non-negotiable)

- **Every domain table has `account_id`** (`foreignId()->constrained()->cascadeOnDelete()`, indexed).
- **Every domain model uses the `BelongsToAccount` trait:** a global scope filters by the signed-in user's account, and `account_id` is filled on `creating`. Never set `account_id` by hand in an Action.
- **Route model binding goes through the scope,** so another account's id answers 404. Never call `withoutGlobalScope(s)` in a request path.
- **Validation rules that hit the DB must be scoped:** `exists` and `unique` always carry `->where('account_id', …)`. An unscoped `exists:subcategories,id` lets one tenant attach another tenant's row. This is the most likely tenancy leak.
- Unique indexes include `account_id` (`unique(['account_id', 'name'])`).
- **Every feature test includes a tenant-isolation case:** a user of account B gets 404 (read) or a validation error (reference) on account A's data.

## 4. Money, months and dates

- **Money is integer cents** in `bigInteger` columns ending in `_cents` (`expected_cents`, `amount_cents`). Never floats, never `decimal`.
- Input arrives the Brazilian way ("1.234,56"). It is parsed **once**, in a Data cast. Output is formatted **once**, in the frontend `formatMoney(cents)` util.
- **A month is a `date` column holding the first day** (`2027-01-01`), named after what it means (`payment_month`). In URLs it is `YYYY-MM`.
- The system month is the **payment month** (purchases in November → paid in December). Never mix it with the purchase date.
- Timezone `America/Sao_Paulo` (`config/app.php`). Due dates are plain dates.
- Installment position `k/n` is **computed** from the first month and the count, never stored as text.

## 5. Database

- Constraints live in the database: foreign keys, uniques, `check`s for amounts, statuses and ranges.
- Statuses and kinds are PHP backed enums cast on the model, with a matching DB `check`.
- Avoid N+1 (`with()`), use `exists()` for existence checks, and use aggregates in SQL for totals (`sum`, `groupBy`). Never sum in PHP collections over large sets.
- **Before the first production deploy, migrations and seeders are edited in place:** change the original `create_*` migration and the existing seeder instead of adding ALTER migrations or new seeders, then run `migrate:fresh --seed`. **From the first production deploy on** (production local with real data counts), every schema change is a new migration and every new data load is a new seeder; never edit one that already ran in production.
- Seeders and factories use **fictitious data only** (public repository).

## 6. Tests (Pest)

- **Feature test per feature** (`tests/Feature/<Domain>/<Feature>Test.php`): success, validation, guest redirected to login, tenant isolation, business-rule failures.
- **Unit tests** for every `app/Support` calculator, covering edge cases: last installment, year boundary, fewer than 3 months of history, third-party charges excluded, duplicate import.
- Fixture CSV files under `tests/Fixtures/` are fictitious.
- Run: `sail test` (alias for `vendor/bin/sail`). Every command runs inside the container through Sail: `sail artisan …`, `sail composer …`, `sail pnpm …`, `sail pint`. Frontend tooling never runs on the host (its native binaries need a newer glibc).

## 7. Clean code

- Names say intent: booleans read as questions (`isPaid`, `canReimburse`), methods are verbs.
- **Reuse before writing:** check `app/Support`, `app/Data`, `resources/js/components`, `resources/js/lib` and the shadcn components first.
- Early returns. No dead code, no "for later" abstractions, no config for values that never change.
- **Comments:** short (one or two lines) and only for the non-obvious *why*. **No comments in `.vue` files.** Type annotations (`@param`, `@return`) are not comments and stay.
- Pint formats PHP; ESLint + Prettier format the frontend. All checks pass before a stage is called done.

## 8. Repository hygiene

- Public repository: no secrets, no real personal or financial data (names, amounts, statements, boleto lines).
- Conventional Commits (`conventional-commit` skill). **Never commit:** leave changes uncommitted and propose the message.
- Record every new decision in `docs/decisions.md` (dated, never rewritten) and tick `docs/plan.md`.

## Related

Security: `security`. Screens and components: `ui`.
