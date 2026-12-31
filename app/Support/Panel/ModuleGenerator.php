<?php

namespace App\Support\Panel;

use App\Models\CrudDefinition;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Acl;
use App\Support\CrudGenerator;
use App\Support\Tenancy\TenantDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Generates a self contained module under `Modules/<Model>` (the modular
 * monolith layout used by the reference application) and wires it into the
 * standalone TailAdmin panel.
 *
 * Output per module:
 *   Modules/<Model>/Models/<Model>.php
 *   Modules/<Model>/Providers/<Model>ServiceProvider.php  (loads central migrations)
 *   Modules/<Model>/Panel/<Model>Resource.php             (PanelResource definition)
 *   Modules/<Model>/Database/Migrations/...                (when database = central)
 *   Modules/<Model>/Database/Migrations/Tenant/...         (when database = tenant)
 *
 * The module is discovered automatically by the ResourceRegistry, gets its
 * RBAC permissions and a sidebar menu entry. File rendering and migration
 * helpers are shared with the Filament generator.
 */
class ModuleGenerator extends CrudGenerator
{
    /**
     * Databases a module can be generated against.
     *
     * @var array<string, string>
     */
    public const DATABASES = [
        'central' => 'Central',
        'tenant' => 'Tenant',
    ];

    /**
     * Field types offered by the panel generator, keyed by type id.
     *
     * @var array<string, string>
     */
    public const FIELD_TYPES = [
        'string' => 'Text (singkat)',
        'text' => 'Text (panjang)',
        'email' => 'Email',
        'integer' => 'Angka bulat',
        'decimal' => 'Angka desimal',
        'boolean' => 'Ya / Tidak',
        'date' => 'Tanggal',
        'datetime' => 'Tanggal & Waktu',
        'time' => 'Waktu',
        'select' => 'Dropdown (String)',
        'select_table' => 'Dropdown (Tabel)',
    ];

    /**
     * Catalog of resources a generated dropdown can relate to. Each entry
     * exposes the target model, its table, its key type and the columns that
     * can be used as the displayed option label. Shared by the generator form
     * (to render the pickers) and the generator itself (to resolve a field).
     *
     * @return array<string, array{label: string, model: string, table: string, key: string, fields: array<int, array{value: string, label: string}>}>
     */
    public static function relationCatalog(): array
    {
        static $catalog = null;

        if ($catalog !== null) {
            return $catalog;
        }

        $catalog = [];

        foreach (ResourceRegistry::all() as $key => $definition) {
            $model = $definition['model'] ?? null;

            if (! is_string($model) || ! class_exists($model)) {
                continue;
            }

            $instance = new $model();
            $fields = [];

            foreach ($definition['columns'] ?? [] as $column) {
                $data = $column['data'] ?? null;

                if (! is_string($data) || $data === '' || $data === 'actions' || str_contains($data, '.')) {
                    continue;
                }

                $fields[] = [
                    'value' => $data,
                    'label' => Html::label($column['title'] ?? $data),
                ];
            }

            $catalog[$key] = [
                'label' => Html::label($definition['title'] ?? $key),
                'model' => $model,
                'table' => $instance->getTable(),
                'key' => $instance->getIncrementing() ? 'int' : 'string',
                'fields' => $fields,
            ];
        }

        return $catalog;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function generate(array $data): array
    {
        $model = Str::studly((string) $data['model']);
        $resourceKey = Str::snake($model);
        $plural = Str::plural($resourceKey);
        $table = Str::snake(Str::pluralStudly($model));
        $label = filled($data['label'] ?? null) ? (string) $data['label'] : Str::headline(Str::pluralStudly($model));
        $group = filled($data['navigation_group'] ?? null) ? (string) $data['navigation_group'] : null;
        $description = (string) ($data['description'] ?? '');
        $icon = IconLibrary::normalize($data['icon'] ?? null) ?? 'table-cells';
        $connection = ($data['database'] ?? 'central') === 'tenant' ? 'tenant' : 'central';
        $isTenant = $connection === 'tenant';

        $fields = $this->normalizeFields($data['fields'] ?? []);

        if ($fields === []) {
            throw new RuntimeException('Definisikan minimal satu field untuk modul ini.');
        }

        if ($this->tableFields($fields) === []) {
            throw new RuntimeException('Pilih minimal satu field untuk tampil di tabel.');
        }

        if ($this->formFields($fields) === []) {
            throw new RuntimeException('Pilih minimal satu field untuk tampil di form.');
        }

        $relations = $this->relations($fields);
        $eager = $relations === []
            ? ''
            : '->with(['.collect($relations)->map(fn (array $relation): string => $this->quote($relation['name']))->implode(', ').'])';

        $modulePath = $this->moduleRoot()."/{$model}";

        if (File::isDirectory($modulePath)) {
            throw new RuntimeException("Modul [{$model}] sudah ada di Modules/. Gunakan nama lain.");
        }

        if (File::exists(app_path("Models/{$model}.php"))) {
            throw new RuntimeException("Model [App\\Models\\{$model}] sudah ada. Gunakan nama lain.");
        }

        $created = [];
        $sort = $this->tableFields($fields)[0]['name'];

        // 1. Migration — central lives in the module, tenant in its Tenant folder.
        $migrationName = date('Y_m_d_His')."_create_{$table}_table";
        $migrationPath = $isTenant
            ? "{$modulePath}/Database/Migrations/Tenant/{$migrationName}.php"
            : "{$modulePath}/Database/Migrations/{$migrationName}.php";

        $this->put($migrationPath, $this->render('migration', [
            'TABLE' => $table,
            'TENANT_COLUMN' => $isTenant
                ? "            \$table->unsignedBigInteger('tenant_id')->nullable()->index();\n"
                : '',
            'COLUMNS' => $this->migrationColumns($fields),
        ]));
        $created[] = $migrationPath;

        // 2. Model
        $fillable = $this->fillable($fields);

        if ($isTenant) {
            $fillable = "        'tenant_id',".($fillable !== '' ? "\n".$fillable : '');
        }

        $modelPath = "{$modulePath}/Models/{$model}.php";
        $this->put($modelPath, $this->render('model', [
            'MODEL' => $model,
            'CONNECTION' => $connection,
            'TABLE' => $table,
            'FILLABLE' => $fillable,
            'CASTS' => $this->casts($fields),
            'SLUG_SOURCE' => $this->slugSource($fields),
            'RELATION_IMPORTS' => $relations === [] ? '' : "\nuse Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;",
            'RELATION_METHODS' => $this->relationMethods($relations),
            'TENANT_IMPORT' => $isTenant ? "\nuse App\\Models\\Concerns\\HasTenant;" : '',
            'TENANT_TRAIT' => $isTenant ? "\n    use HasTenant;" : '',
        ]));
        $created[] = $modelPath;

        // 3. ServiceProvider (self contained module, modular native style)
        $providerPath = "{$modulePath}/Providers/{$model}ServiceProvider.php";
        $this->put($providerPath, $this->render('provider', [
            'MODEL' => $model,
            'NOTE' => $isTenant
                ? 'Migrasi modul ini berada di Database/Migrations/Tenant, dijalankan pada tenant aktif saat modul dibuat dan diulang saat provisi tenant.'
                : 'Migrasi pusat modul ini dimuat otomatis oleh provider.',
            'BOOT' => $isTenant
                ? "        //\n"
                : "        \$this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');\n",
        ]));
        $created[] = $providerPath;

        // 4. Panel resource definition (discovered by the ResourceRegistry)
        $panelPath = "{$modulePath}/Panel/{$model}Resource.php";
        $this->put($panelPath, $this->render('panel', [
            'MODEL' => $model,
            'RESOURCE_KEY' => $resourceKey,
            'DATABASE' => $connection,
            'TITLE' => addslashes($label),
            'SINGULAR' => addslashes(Str::headline($model)),
            'GROUP' => addslashes($group ?? 'Modul'),
            'ICON' => addslashes($icon),
            'DESCRIPTION' => addslashes($description),
            'EAGER' => $eager,
            'COLUMNS' => $this->panelColumns($fields),
            'SEARCH' => $this->searchList($fields),
            'FILTERS' => $this->panelFilters($fields),
            'FIELDS' => $this->panelFields($fields),
            'SORT_COLUMN' => $sort,
            'SORT_DIRECTION' => 'asc',
        ]));
        $created[] = $panelPath;

        // 5. Permissions + super admin
        $permissions = Acl::permissionsFor($resourceKey);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::where('name', Acl::SUPER_ADMIN_ROLE)
            ->first()
            ?->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 6. Sidebar menu entry
        $menu = $this->createMenu($label, $plural, $icon, $resourceKey, $group);

        // 7. Definition record
        CrudDefinition::updateOrCreate(
            ['resource_key' => $resourceKey],
            [
                'module' => $model,
                'model' => $model,
                'table_name' => $table,
                'database' => $connection,
                'label' => $label,
                'icon' => $icon,
                'group' => $group,
                'description' => $description !== '' ? $description : null,
                'fields' => $fields,
                'created_by' => auth()->id(),
            ],
        );

        // 8. Run the migration. Central modules migrate on the default
        //    connection; tenant modules migrate on the active tenant connection
        //    so their table exists right away (the migration also runs for
        //    every tenant during provisioning).
        if ($isTenant) {
            Artisan::call('migrate', [
                '--database' => TenantDatabase::CONNECTION,
                '--path' => 'Modules/'.$model.'/Database/Migrations/Tenant',
                '--force' => true,
            ]);
        } else {
            Artisan::call('migrate', [
                '--path' => 'Modules/'.$model.'/Database/Migrations',
                '--force' => true,
            ]);
        }

        return [
            'module' => $modulePath,
            'model' => "Modules\\{$model}\\Models\\{$model}",
            'database' => $connection,
            'key' => $plural,
            'title' => $label,
            'menu' => $menu,
            'permissions' => $permissions,
            'files' => $created,
            'url' => route('panel.index', $plural),
        ];
    }

    /**
     * Absolute path of the modules root directory.
     */
    protected function moduleRoot(): string
    {
        return rtrim((string) config('modules.path', base_path('Modules')), '/\\');
    }

    /**
     * Create the sidebar menu entry (and its optional group) for a module.
     */
    protected function createMenu(string $label, string $plural, string $icon, string $resourceKey, ?string $group): Menu
    {
        $parent = null;

        if ($group !== null) {
            $parent = Menu::firstOrCreate(
                ['key' => Str::slug($group, '_')],
                [
                    'type' => Menu::TYPE_GROUP,
                    'title' => ['id' => $group, 'en' => $group, 'ar' => $group],
                    'label' => $group,
                    'icon' => 'bars-3',
                    'is_active' => true,
                    'is_visible' => true,
                    'sort' => (int) Menu::whereNull('parent_id')->max('sort') + 1,
                ],
            );
        }

        return Menu::updateOrCreate(
            ['key' => $plural],
            [
                'parent_id' => $parent?->id,
                'type' => Menu::TYPE_LINK,
                'title' => ['id' => $label, 'en' => $label, 'ar' => $label],
                'label' => $label,
                'icon' => $icon,
                'resource' => $plural,
                'permission' => Acl::name('view_any', $resourceKey),
                'is_active' => true,
                'is_visible' => true,
                'sort' => (int) Menu::where('parent_id', $parent?->id)->max('sort') + 1,
            ],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeFields(array $fields): array
    {
        $reserved = ['id', 'slug', 'tenant_id', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_at'];
        $catalog = self::relationCatalog();

        return collect($fields)
            ->map(function (array $field) use ($catalog): array {
                $name = Str::snake(trim((string) ($field['name'] ?? '')));
                $type = (string) ($field['type'] ?? 'string');
                $type = array_key_exists($type, self::FIELD_TYPES) ? $type : 'string';

                $relation = $this->resolveRelation($name, $type, $field, $catalog);

                if ($name !== '' && $type === 'select_table' && $relation === null) {
                    throw new RuntimeException("Field [{$name}] bertipe Dropdown (Tabel) harus memilih tabel relasi dan field yang ditampilkan.");
                }

                return [
                    'name' => $name,
                    'label' => $this->normalizeLabel($field['label'] ?? null, $name),
                    'type' => $type,
                    'nullable' => (bool) ($field['nullable'] ?? false),
                    'default' => filled($field['default'] ?? null) ? (string) $field['default'] : null,
                    'options' => $relation !== null ? [] : $this->parseOptions($field['options'] ?? null),
                    'relation' => $relation,
                    'in_form' => (bool) ($field['in_form'] ?? true),
                    'in_table' => (bool) ($field['in_table'] ?? true),
                ];
            })
            ->reject(function (array $field) use ($reserved): bool {
                if ($field['name'] === '') {
                    return true;
                }

                if (! preg_match('/^[a-z][a-z0-9_]*$/', $field['name'])) {
                    throw new RuntimeException("Nama field [{$field['name']}] tidak valid. Gunakan huruf kecil dan underscore.");
                }

                return in_array($field['name'], $reserved, true);
            })
            ->values()
            ->all();
    }

    /**
     * Normalize a field label into a per-locale map (id/en/ar). A plain string
     * (legacy input) is replicated across every locale and any locale left
     * blank falls back to the headline of the column name.
     *
     * @return array<string, string>
     */
    protected function normalizeLabel(mixed $label, string $name): array
    {
        $fallback = Str::headline($name);

        if (is_string($label)) {
            $label = ['id' => $label, 'en' => $label, 'ar' => $label];
        }

        $label = is_array($label) ? $label : [];

        $normalized = [];

        foreach (['id', 'en', 'ar'] as $locale) {
            $normalized[$locale] = filled($label[$locale] ?? null)
                ? (string) $label[$locale]
                : $fallback;
        }

        return $normalized;
    }

    /**
     * Resolve a dropdown field into a relation definition when it references a
     * catalogued resource. Returns null for static dropdowns.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, array{label: string, model: string, table: string, key: string, fields: array<int, array{value: string, label: string}>}>  $catalog
     * @return array{name: string, model: string, table: string, key: string, display: string}|null
     */
    protected function resolveRelation(string $name, string $type, array $field, array $catalog): ?array
    {
        if ($type !== 'select_table' || $name === '') {
            return null;
        }

        $key = trim((string) ($field['relation'] ?? ''));

        if ($key === '' || ! isset($catalog[$key])) {
            return null;
        }

        $target = $catalog[$key];
        $values = collect($target['fields'])->pluck('value');
        $display = trim((string) ($field['display_field'] ?? ''));

        if ($display === '' || ! $values->contains($display)) {
            $display = (string) ($values->first() ?? 'id');
        }

        $relationName = Str::camel(Str::endsWith($name, '_id') ? Str::beforeLast($name, '_id') : $name);

        return [
            'name' => $relationName !== '' ? $relationName : 'relation',
            'model' => $target['model'],
            'table' => $target['table'],
            'key' => $target['key'],
            'display' => $display,
        ];
    }

    /**
     * Relation metadata for every relational field, used to eager load the
     * relation and to generate the belongsTo methods on the model.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array{name: string, model: string, column: string}>
     */
    protected function relations(array $fields): array
    {
        return collect($fields)
            ->filter(fn (array $field): bool => ! empty($field['relation']))
            ->map(fn (array $field): array => [
                'name' => $field['relation']['name'],
                'model' => $field['relation']['model'],
                'column' => $field['name'],
            ])
            ->values()
            ->all();
    }

    /**
     * belongsTo method bodies appended to the generated model.
     *
     * @param  array<int, array{name: string, model: string, column: string}>  $relations
     */
    protected function relationMethods(array $relations): string
    {
        return collect($relations)
            ->map(function (array $relation): string {
                $target = '\\'.ltrim($relation['model'], '\\');

                return "\n\n    /**\n     * Related record for the `{$relation['column']}` column.\n     */\n"
                    ."    public function {$relation['name']}(): BelongsTo\n    {\n"
                    ."        return \$this->belongsTo({$target}::class, '{$relation['column']}');\n    }";
            })
            ->implode('');
    }

    /**
     * PHP expression that builds the option map of a relational dropdown,
     * resolving the displayed column through the translatable value helper.
     *
     * @param  array{name: string, model: string, table: string, key: string, display: string}  $relation
     */
    protected function relationOptions(array $relation): string
    {
        $model = '\\'.ltrim($relation['model'], '\\');
        $display = $relation['display'];

        return "fn () => {$model}::query()->get()->mapWithKeys(fn (\$record) => [\$record->id => \\App\\Support\\Panel\\Html::value(\$record->{$display})])->all()";
    }

    /**
     * Render a per-locale label map as a PHP array literal for the generated
     * PanelResource definition, e.g. ['id' => '..', 'en' => '..', 'ar' => '..'].
     *
     * @param  array<string, mixed>  $label
     */
    protected function labelLiteral(array $label): string
    {
        $pairs = collect(['id', 'en', 'ar'])
            ->map(fn (string $locale): string => $this->quote($locale).' => '.$this->quote((string) ($label[$locale] ?? '')))
            ->implode(', ');

        return '['.$pairs.']';
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function tableFields(array $fields): array
    {
        return array_values(array_filter($fields, fn (array $field): bool => $field['in_table']));
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function formFields(array $fields): array
    {
        return array_values(array_filter($fields, fn (array $field): bool => $field['in_form']));
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function panelColumns(array $fields): string
    {
        return collect($this->tableFields($fields))
            ->map(function (array $field): string {
                $orderable = in_array($field['type'], ['text', 'boolean'], true) ? 'false' : 'true';

                return "                ['data' => '{$field['name']}', 'title' => ".$this->labelLiteral($field['label'])
                    .", 'orderable' => {$orderable}, 'value' => fn (\$r) => ".$this->columnValue($field).'],';
            })
            ->implode("\n");
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function columnValue(array $field): string
    {
        $name = $field['name'];

        if (! empty($field['relation'])) {
            $relation = $field['relation']['name'];
            $display = $field['relation']['display'];

            return "Html::text(Html::value(\$r->{$relation}?->{$display}) ?: (string) \$r->{$name})";
        }

        return match ($field['type']) {
            'boolean' => "Html::boolean((bool) \$r->{$name})",
            'select' => "Html::badge(\$r->{$name})",
            'text' => "Html::truncate(\$r->{$name}, 60)",
            'date' => "Html::date(\$r->{$name})",
            'datetime' => "Html::date(\$r->{$name}, 'd/m/Y H:i')",
            'time' => "Html::date(\$r->{$name}, 'H:i')",
            default => "Html::text((string) \$r->{$name})",
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function searchList(array $fields): string
    {
        $terms = collect($fields)
            ->filter(fn (array $field): bool => in_array($field['type'], ['string', 'text', 'email'], true))
            ->map(fn (array $field): string => $this->quote($field['name']))
            ->prepend($this->quote('slug'));

        return $terms->implode(', ');
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function panelFilters(array $fields): string
    {
        return collect($fields)
            ->map(function (array $field): ?string {
                $options = match (true) {
                    $field['type'] === 'boolean' => "['1' => 'Ya', '0' => 'Tidak']",
                    ! empty($field['relation']) => $this->relationOptions($field['relation']),
                    $field['type'] === 'select' && $field['options'] !== [] => $this->phpArray($field['options']),
                    default => null,
                };

                if ($options === null) {
                    return null;
                }

                return "                ['name' => '{$field['name']}', 'label' => ".$this->labelLiteral($field['label'])
                    .", 'type' => 'select', 'options' => {$options}],";
            })
            ->filter()
            ->implode("\n");
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    protected function panelFields(array $fields): string
    {
        return collect($this->formFields($fields))
            ->map(function (array $field): string {
                $type = $this->panelFieldType($field['type']);
                $options = '';

                if ($type === 'select' && ! empty($field['relation'])) {
                    $options = ", 'options' => ".$this->relationOptions($field['relation']);
                } elseif ($type === 'select' && $field['options'] !== []) {
                    $options = ", 'options' => ".$this->phpArray($field['options']);
                }

                $rules = collect($this->fieldRules($field))
                    ->map(fn (string $rule): string => $this->quote($rule))
                    ->implode(', ');

                return "                ['name' => '{$field['name']}', 'label' => ".$this->labelLiteral($field['label'])
                    .", 'type' => '{$type}'{$options}, 'rules' => [{$rules}], 'update_rules' => [], 'col' => '"
                    .($type === 'textarea' ? 'full' : 'half')."', 'help' => null],";
            })
            ->implode("\n");
    }

    /**
     * Field type used by the panel form renderer.
     */
    protected function panelFieldType(string $type): string
    {
        return match ($type) {
            'string' => 'text',
            'text' => 'textarea',
            'integer', 'decimal' => 'number',
            'boolean' => 'toggle',
            'datetime' => 'datetime-local',
            'select_table' => 'select',
            default => $type,
        };
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>
     */
    protected function fieldRules(array $field): array
    {
        $rules = [];

        if ($field['type'] !== 'boolean') {
            $rules[] = $field['nullable'] ? 'nullable' : 'required';
        }

        $rules[] = match ($field['type']) {
            'email' => 'email',
            'integer' => 'integer',
            'decimal' => 'numeric',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'time' => 'date_format:H:i',
            'select' => 'string',
            default => 'string',
        };

        if (in_array($field['type'], ['string', 'email', 'select', 'select_table'], true)) {
            $rules[] = 'max:255';
        }

        if ($field['type'] === 'select' && $field['options'] !== []) {
            $rules[] = 'in:'.implode(',', array_keys($field['options']));
        }

        return $rules;
    }

    /**
     * Turn a comma/newline separated option list into a value => label map.
     *
     * @return array<string, string>
     */
    protected function parseOptions(?string $options): array
    {
        return collect(preg_split('/[\n,]+/', (string) $options) ?: [])
            ->map(fn (string $option): string => trim($option))
            ->filter()
            ->mapWithKeys(fn (string $option): array => [Str::slug($option, '_') => Str::headline($option)])
            ->all();
    }

    /**
     * @param  array<string, string>  $map
     */
    protected function phpArray(array $map): string
    {
        $pairs = collect($map)
            ->map(fn (string $label, string $value): string => $this->quote($value).' => '.$this->quote($label))
            ->implode(', ');

        return '['.$pairs.']';
    }

    protected function quote(string $value): string
    {
        return "'".addslashes($value)."'";
    }

    /**
     * Render a module stub from `stubs/module`.
     *
     * @param  array<string, string>  $replacements
     */
    protected function render(string $stub, array $replacements): string
    {
        $contents = File::get(base_path("stubs/module/{$stub}.stub"));

        foreach ($replacements as $key => $value) {
            $contents = str_replace("%{$key}%", $value, $contents);
        }

        return $contents;
    }
}
