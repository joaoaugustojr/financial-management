# Financial Management

Personal accounts-payable and monthly budget app, built to be sold later as a multi-tenant SaaS. Laravel 13 monolith with Inertia + Vue 3 + TypeScript + Tailwind 4 + shadcn-vue, PostgreSQL, running on Laravel Sail.

Read before designing anything:

- `docs/decisions.md`: product and architecture decisions (pt-BR). Newest entry wins.
- `docs/plan.md`: phases and progress (pt-BR).
- `docs/setup.md`: how the project was set up (pt-BR).
- Approved UI mockups: https://claude.ai/artifact/3C1eXqjrQfihsH3T6ni7f6

## Project skills

| Skill | Load when |
| --- | --- |
| `architecture` | anything under `app/`, `routes/`, `database/`, `tests/`, `resources/js/` |
| `security` | auth, routes, uploads/imports, DB-backed validation rules, financial data |
| `ui` | anything under `resources/js/` or `resources/css/`, any Tailwind class |
| `conventional-commit` | writing or suggesting a commit message |

The `shadcn-vue` skill (pinned in `skills-lock.json`, update with `npx skills update`) and the Boost skills (`laravel-best-practices`, `inertia-vue-development`, `wayfinder-development`, `fortify-development`, `tailwindcss-development`, `testing-best-practices`) give framework guidance. When they conflict with a project skill, the project skill wins.

## Non-negotiables

- Code, comments and commit messages in English; UI text in pt-BR; `docs/` in pt-BR.
- Multi-tenant: every domain table has `account_id`, every domain model uses `BelongsToAccount`, every DB validation rule is scoped by account, and every feature test includes a tenant-isolation case.
- Money is integer cents; a month is the first day of the month as a `date`.
- Tailwind standard classes only, no arbitrary values (`p-[16px]`).
- Never commit. Always finish a task by suggesting a Conventional Commit message, without a `Co-Authored-By` trailer.

## Commands

Everything runs in the container through Sail; frontend tooling cannot run on the host (glibc 2.31).

```bash
vendor/bin/sail up -d
vendor/bin/sail artisan migrate
vendor/bin/sail test
vendor/bin/sail pint
vendor/bin/sail pnpm run dev
vendor/bin/sail pnpm run check
vendor/bin/sail pnpm run types:check
```

@AGENTS.md
