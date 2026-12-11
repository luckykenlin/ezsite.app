---
paths:
  - 'app/Actions/**'
---

# Actions

## Generate with make:action, then drop the suffix it adds
Create an Action with `php artisan make:action "{name}" --no-interaction`. The generator (nunomaduro/essentials) writes `{name}Action.php`; rename the file and the class, because an Action is named for what it does with no suffix (`CreateTenant`, not `CreateTenantAction`), and the arch test fails on the suffix. A Filament modal builder under a resource's `Actions/` directory keeps its `Action` suffix on purpose. Inject dependencies through the constructor as private promoted properties, and omit the constructor when there are none.

## Wrap a multi-model write in DB::transaction()
When `handle()` writes more than one model, wrap the writes in `DB::transaction()` inside the Action, so every caller (a job, a command, a controller, an MCP tool) gets the same atomicity.

## Re-runnable writes use updateOrCreate, not find-then-save
Write singleton and provisioning rows with `updateOrCreate`/`firstOrCreate` keyed on their natural unique columns, so the Action is safe to re-run. Do not fetch a model, mutate it, then call `->save()`.
