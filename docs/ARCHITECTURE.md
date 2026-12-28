# LBA Boilerplate — Hybrid Modular Monolith

## Current repository baseline

The existing repository already contains a Laravel application, a TailAdmin-style Blade panel at `/panel`, a Filament panel at `/admin`, Spatie Permission integration, Dynamic Menu, CRUD Generator, server-side DataTables, and tenant middleware. This foundation is additive: it keeps those existing routes and features.

## Presentation boundaries

- `/panel`: Blade + Tailwind + Alpine/Livewire custom operational pages.
- `/admin`: Filament resources, forms, tables, relation managers, and administration.
- Both panels use the same Laravel authentication, database, permission names, and policies.
- Do not duplicate a CRUD workflow across both panels without a clear user-facing reason.

## Module boundaries

Legacy modules remain supported under `Modules/<Name>` with the `Modules\\` namespace.

New first-party modules should be created under `app/Modules/<Name>` with the `App\\Modules\\` namespace. Laravel's existing `App\\` PSR-4 mapping already covers this path; no redundant Composer mapping is needed.

Recommended module layout:

```text
app/Modules/Inventory/
├── Database/Migrations/
├── Filament/Resources/
├── Http/Controllers/
├── Models/
├── Policies/
├── Providers/InventoryServiceProvider.php
├── Resources/views/
├── Routes/web.php
└── Services/
```

Each module service provider owns loading its routes, migrations, and namespaced views. Business rules belong in services/actions and policies, not in Blade templates or Filament page classes.

## Authorization rules

1. Menu visibility is presentation only; it is not access control.
2. Protect routes and Livewire actions with server-side authorization.
3. Use Laravel Policies for model/record access.
4. Use Spatie permissions for named abilities such as `inventory.view`, `inventory.create`, and `inventory.update`.
5. Enforce tenant scoping in queries and policies. Never trust a tenant ID supplied by the browser.
6. Keep super-admin bypass explicit and audited; do not use an unconditional `canAccessPanel() => true` in production.

## Upgrade policy

Do not edit files inside `vendor/`. Keep `composer.lock` and `package-lock.json` committed. Upgrade Laravel, Filament, Livewire, and Spatie in a dedicated dependency-upgrade change, run their official upgrade guides, regenerate lockfiles in a real PHP/Node environment, and run the full test suite before merging.
