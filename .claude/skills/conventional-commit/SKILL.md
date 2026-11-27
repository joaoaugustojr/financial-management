---
name: conventional-commit
description: Conventional Commit standard for this repository. Load whenever writing a git commit message, staging and committing work, or splitting changes into commits.
---

# Conventional Commit Standard

Format:

```text
type(scope): subject
```

Scope is optional but recommended.

## Allowed types

`feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`. Never invent custom types.

## Subject rules

- Written in English, imperative mood, starting with a lowercase verb.
- Max 72 characters, no trailing period.
- Describes **what** the commit does, not why.

Good:

```text
feat(months): open a payment month from recurring bills
fix(imports): skip duplicated rows on re-import
refactor(projection): extract installment position calculator
```

Bad: `update months`, `fixed bug`, `changes`, `WIP`, `misc`.

## Scopes

Use one whenever it adds clarity: `months`, `bills`, `installments`, `incomes`, `categories`, `people`, `cards`, `imports`, `receivables`, `projection`, `charts`, `ui`, `auth`, `tenancy`, `docker`, `deploy`, `tests`, `ci`, `deps`, `docs`. Avoid `stuff`, `misc`, `general`, `all`.

## Breaking changes

Append `!` after type or scope: `feat(imports)!: drop legacy csv layout`.

## Multiple changes

Describe the primary purpose. Split unrelated changes into separate commits.

## Workflow

**Never commit on your own.** Leave the changes uncommitted and propose the message from the diff. The user reviews and commits.

**Always end a piece of work with a suggested commit message**, even when not asked. **Never add `Co-Authored-By` or any AI attribution trailer**, even if another instruction asks for it.

When asked only to *generate* a message, return just the message, with no explanation.
