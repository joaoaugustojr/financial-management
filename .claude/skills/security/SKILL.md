---
name: security
description: Security requirements for this multi-tenant financial app — session auth, tenant isolation, authorization, file uploads, rate limiting and personal-data rules. Load whenever a change touches routes, auth, Fortify, policies, uploads, imports, validation rules that query the DB, or anything that returns financial data.
---

# Security

Financial data of several tenants lives in one database. A leak between accounts is the worst bug this app can have.

## Authentication

- Session auth through **Fortify** (starter kit). Every route sits behind `auth` except Fortify's own (login, password reset).
- **Public registration is off** until the sale flow exists. Users are created by a seeder or command from `.env`.
- Login is throttled (Fortify limiter, keyed by email + IP). Keep the test proving `429`.
- Login and password reset answer the same way whether the email exists or not.

## Tenant isolation

- The rules are in `architecture` §3: `BelongsToAccount` global scope, scoped `exists`/`unique`, isolation test in every feature.
- Background code with no signed-in user (commands, scheduled tasks) must set the account explicitly and say so in its name or signature. It never runs unscoped over all accounts by accident.
- Inertia props are Data objects. Never send a model, a whole relation or another account's ids to the browser.

## Authorization

- Today every user of an account may do everything in it, so the global scope is the boundary. When roles arrive, add **policies** and `Gate::authorize()` in controllers. Don't add them earlier.

## Uploads (card statements)

- Validate type and size in the Data object (`mimes:csv,txt`, max 2 MB). Parse in memory and **do not keep the file** after import.
- Treat every cell as untrusted text: no formula evaluation, no `eval`, no dynamic class names from file content.
- Rate-limit the import route per user.

## Personal and financial data

- Never log transaction descriptions, amounts or boleto lines. Log ids only.
- `APP_DEBUG=false` in production local. Stack traces leak data.
- No secrets or real data in the repository; `.env` and production files live outside it.
- CSRF protection stays on (Laravel default, Inertia sends the token).
