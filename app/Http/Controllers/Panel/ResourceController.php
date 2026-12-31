<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\Panel\Html;
use App\Support\Panel\IconLibrary;
use App\Support\Panel\ResourceRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

/**
 * Generic CRUD controller that drives every module from the ResourceRegistry.
 * A single instance serves the six resources; the resource key comes from the
 * route and is validated against the registry on every request.
 */
class ResourceController extends Controller
{
    /* ---------------------------------------------------------------------
     | Listing
     | ------------------------------------------------------------------- */

    public function index(Request $request, string $resource): View|JsonResponse
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('viewAny', $definition['model']);

        if ($request->ajax() || $request->has('draw')) {
            return $this->dataTable($resource, $definition, $request);
        }

        return view('panel.index', $this->viewData($resource, $definition) + [
            'columns' => $this->tableColumns($definition),
            'filters' => $this->resolveFilters($definition),
        ]);
    }

    protected function dataTable(string $resource, array $definition, Request $request): JsonResponse
    {
        $query = $this->query($definition, $request);

        $table = DataTables::eloquent($query);

        $nativeColumns = $this->nativeColumns($definition['model']);
        $raw = [];

        foreach ($definition['columns'] as $column) {
            $name = $column['data'];

            if (! isset($column['value'])) {
                continue;
            }

            $value = $column['value'];

            if (! str_contains($name, '.') && in_array($name, $nativeColumns, true)) {
                $table->editColumn($name, fn (Model $row) => $value($row));
            } else {
                $table->addColumn($name, fn (Model $row) => $value($row));
            }

            $raw[] = $name;
        }

        $table->addColumn('actions', fn (Model $row) => view('panel.partials.row-actions', [
            'resource' => $resource,
            'permission' => $definition['resource'],
            'slug' => $row->slug,
        ])->render());

        $raw[] = 'actions';

        if (filled($search = $this->searchTerm($request)) && filled($definition['search'] ?? [])) {
            $table->filter(function ($builder) use ($definition, $search) {
                $builder->where(function ($inner) use ($definition, $search) {
                    foreach ($definition['search'] as $column) {
                        $inner->orWhere($column, 'like', "%{$search}%");
                    }
                });
            });
        }

        return $table->rawColumns($raw)->toJson();
    }

    /* ---------------------------------------------------------------------
     | Create / store
     | ------------------------------------------------------------------- */

    public function create(string $resource): View
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('create', $definition['model']);

        return view('panel.form', $this->viewData($resource, $definition) + [
            'record' => null,
            'fields' => $this->resolveFields($definition, null),
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('create', $definition['model']);

        $data = $request->validate($this->rules($definition));

        $model = $definition['model']::create($this->payload($definition, $request, $data));
        $this->syncRelations($definition, $model, $data);

        return redirect()
            ->route('panel.index', $resource)
            ->with('status', $definition['singular'].' berhasil dibuat.');
    }

    /* ---------------------------------------------------------------------
     | Edit / update
     | ------------------------------------------------------------------- */

    public function edit(string $resource, string $slug): View
    {
        $definition = ResourceRegistry::find($resource);
        $record = $this->findRecord($definition, $slug);

        Gate::authorize('update', $record);

        return view('panel.form', $this->viewData($resource, $definition) + [
            'record' => $record,
            'fields' => $this->resolveFields($definition + ['record' => $record], $record),
        ]);
    }

    public function update(Request $request, string $resource, string $slug): RedirectResponse
    {
        $definition = ResourceRegistry::find($resource);
        $record = $this->findRecord($definition, $slug);

        Gate::authorize('update', $record);

        $data = $request->validate($this->rules($definition, $record));

        $record->update($this->payload($definition, $request, $data, $record));
        $this->syncRelations($definition, $record, $data);

        return redirect()
            ->route('panel.index', $resource)
            ->with('status', $definition['singular'].' berhasil diperbarui.');
    }

    /* ---------------------------------------------------------------------
     | Delete
     | ------------------------------------------------------------------- */

    public function destroy(string $resource, string $slug): JsonResponse|RedirectResponse
    {
        $definition = ResourceRegistry::find($resource);
        $record = $this->findRecord($definition, $slug);

        Gate::authorize('delete', $record);

        $record->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => $definition['singular'].' berhasil dihapus.']);
        }

        return redirect()
            ->route('panel.index', $resource)
            ->with('status', $definition['singular'].' berhasil dihapus.');
    }

    /* ---------------------------------------------------------------------
     | Export
     | ------------------------------------------------------------------- */

    public function export(Request $request, string $resource, string $format)
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('viewAny', $definition['model']);

        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $rows = $this->query($definition, $request)->get();
        $headers = array_map(fn ($column) => Html::label($column['title']), $definition['columns']);

        $records = [$headers];

        foreach ($rows as $row) {
            $records[] = array_map(fn ($column) => $this->exportValue($column, $row), $definition['columns']);
        }

        $filename = Str::slug(Html::label($definition['title'])).'-'.now()->format('Ymd-His').'.'.$format;

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($records) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($records as $record) {
                    fputcsv($out, $record);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($records) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            foreach ($records as $record) {
                $writer->addRow(Row::fromValues($record));
            }
            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* ---------------------------------------------------------------------
     | Import
     | ------------------------------------------------------------------- */

    public function import(Request $request, string $resource): JsonResponse|RedirectResponse
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('create', $definition['model']);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        [$headers, $rows] = $this->readCsv($request->file('file')->getRealPath());
        $map = $this->importColumnMap($definition, $headers);

        $translatable = [];

        foreach ($definition['fields'] as $field) {
            if ($field['translatable'] ?? false) {
                $translatable[$field['name']] = true;
            }
        }

        $defaultLocale = config('panel.default_locale');

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $line = 1;

        foreach ($rows as $row) {
            $line++;

            $attributes = [];
            $empty = true;

            foreach ($map as $index => $column) {
                $value = isset($row[$index]) ? trim((string) $row[$index]) : '';

                if ($value === '') {
                    $attributes[$column] = null;
                } elseif (isset($translatable[$column])) {
                    // Translatable columns only receive one language on import.
                    $attributes[$column] = [$defaultLocale => $value];
                } else {
                    $attributes[$column] = $value;
                }

                if ($value !== '') {
                    $empty = false;
                }
            }

            if ($empty) {
                $skipped++;

                continue;
            }

            // Blank credentials must not overwrite the model defaults: skip the
            // password so the column keeps its value and let HasSlug build one.
            foreach (['password', 'slug'] as $optional) {
                if (array_key_exists($optional, $attributes) && blank($attributes[$optional])) {
                    unset($attributes[$optional]);
                }
            }

            try {
                $definition['model']::create($attributes);
                $imported++;
            } catch (Throwable $exception) {
                $skipped++;
                $errors[] = ['row' => $line, 'message' => $exception->getMessage()];
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'imported' => $imported,
                'skipped' => $skipped,
                'errors' => $errors,
            ]);
        }

        return redirect()
            ->route('panel.index', $resource)
            ->with('status', __('ui.import.success', ['count' => $imported]));
    }

    /**
     * Stream the header row of importable columns so users can fill it in.
     */
    public function importTemplate(string $resource)
    {
        $definition = ResourceRegistry::find($resource);

        Gate::authorize('viewAny', $definition['model']);

        $columns = $this->importableColumns($definition);
        $filename = Str::slug(Html::label($definition['title'])).'-import-template.csv';

        return response()->streamDownload(function () use ($columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $columns);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------- */

    /**
     * Read a CSV file into a header row plus data rows, sniffing the delimiter
     * (`;` or `,`) and stripping a UTF-8 BOM from the header.
     *
     * @return array{0: array<int, string>, 1: array<int, array<int, string|null>>}
     */
    protected function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [[], []];
        }

        $firstLine = fgets($handle);
        $delimiter = $firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        rewind($handle);

        $headers = fgetcsv($handle, null, $delimiter, '"', '\\') ?: [];

        if (isset($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        }

        $rows = [];

        while (($row = fgetcsv($handle, null, $delimiter, '"', '\\')) !== false) {
            if ($row === [null]) {
                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return [$headers, $rows];
    }

    /**
     * Map CSV header positions to importable model columns, ignoring any
     * unknown/extra header the user may have left in the file.
     *
     * @param  array<int, string>  $headers
     * @return array<int, string>
     */
    protected function importColumnMap(array $definition, array $headers): array
    {
        $importable = $this->importableColumns($definition);
        $lookup = array_combine(array_map('strtolower', $importable), $importable);

        $map = [];

        foreach ($headers as $index => $header) {
            $column = $lookup[strtolower(trim((string) $header))] ?? null;

            if ($column !== null) {
                $map[$index] = $column;
            }
        }

        return $map;
    }

    /**
     * Columns that may be imported: they must exist on the model table, be mass
     * assignable and be declared as a panel field (the slug is always allowed).
     *
     * @return array<int, string>
     */
    protected function importableColumns(array $definition): array
    {
        $modelClass = $definition['model'];
        $model = new $modelClass();

        $native = array_map('strtolower', $this->nativeColumns($modelClass));
        $fillable = array_map('strtolower', $model->getFillable());

        $names = array_map(
            fn ($field) => $field['name'],
            array_filter($definition['fields'], fn ($field) => ($field['type'] ?? null) !== 'image'),
        );
        $names[] = 'slug';

        $columns = [];

        foreach ($names as $name) {
            $lower = strtolower($name);

            if (! in_array($lower, $native, true)) {
                continue;
            }

            if ($fillable !== [] && ! in_array($lower, $fillable, true)) {
                continue;
            }

            $columns[] = $name;
        }

        return array_values(array_unique($columns));
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(string $resource, array $definition): array
    {
        return [
            'resourceKey' => $resource,
            'resource' => $definition['resource'],
            'definition' => $definition,
            'title' => Html::label($definition['title']),
            'singular' => Html::label($definition['singular']),
            'locales' => config('panel.locales', []),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function tableColumns(array $definition): array
    {
        $columns = array_map(fn ($column) => [
            'data' => $column['data'],
            'title' => Html::label($column['title']),
            'orderable' => $column['orderable'] ?? false,
            'className' => $column['className'] ?? '',
        ], $definition['columns']);

        $columns[] = ['data' => 'actions', 'title' => '', 'orderable' => false, 'className' => 'text-right'];

        return $columns;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function resolveFilters(array $definition): array
    {
        return array_map(function ($filter) use ($definition) {
            $filter['label'] = Html::label($filter['label'] ?? '');
            $filter['options'] = is_callable($filter['options']) ? $filter['options']() : $filter['options'];

            if (isset($filter['option_parents']) && is_callable($filter['option_parents'])) {
                $filter['option_parents'] = ($filter['option_parents'])($definition);
            }

            return $filter;
        }, $definition['filters'] ?? []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function resolveFields(array $definition, ?Model $record): array
    {
        return array_map(function ($field) use ($definition, $record) {
            $field['label'] = Html::label($field['label'] ?? '');

            if (isset($field['options']) && is_callable($field['options'])) {
                $field['options'] = ($field['options'])($definition);
            }

            if (isset($field['related']) && is_callable($field['related'])) {
                $field['related'] = ($field['related'])($definition);
            }

            if (isset($field['option_parents']) && is_callable($field['option_parents'])) {
                $field['option_parents'] = ($field['option_parents'])($definition);
            }

            if (isset($field['related_label'])) {
                $field['related_label'] = Html::label($field['related_label']);
            }

            if (isset($field['help']) && is_callable($field['help'])) {
                $field['help'] = ($field['help'])($definition);
            }

            $value = $record ? data_get($record, $field['name']) : old($field['name']);

            if ($field['translatable'] ?? false) {
                $field['value'] = is_array($value) ? $value : [];
                $field['required'] = in_array('required', $field['rules'] ?? [], true);

                return $field;
            }

            if ($field['type'] === 'multiselect') {
                $value = collect($value ?? [])->map(fn ($item) => is_object($item) ? $item->getAttribute('name') : $item)->all();
            }

            if ($field['type'] === 'icon') {
                $value = IconLibrary::normalize($value);
            }

            if (in_array($field['type'], ['date', 'time', 'datetime-local'], true) && filled($value)) {
                $value = Carbon::parse($value)->format(match ($field['type']) {
                    'date' => 'Y-m-d',
                    'time' => 'H:i',
                    default => 'Y-m-d\TH:i',
                });
            }

            $field['value'] = $value;
            $field['required'] = in_array('required', $field['rules'] ?? [], true);

            return $field;
        }, $definition['fields']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(array $definition, ?Model $record = null): array
    {
        $rules = [];

        foreach ($definition['fields'] as $field) {
            $fieldRules = $field['rules'] ?? [];

            if ($record && ! empty($field['update_rules'])) {
                $fieldRules = $field['update_rules'];
            }

            $fieldRules = array_map(
                fn ($rule) => is_string($rule) ? str_replace('{id}', (string) $record?->getKey(), $rule) : $rule,
                $fieldRules,
            );

            // Translatable fields validate per locale; only the default locale
            // is required, the remaining languages stay optional.
            if ($field['translatable'] ?? false) {
                $default = config('panel.default_locale');
                $rules[$field['name']] = ['array'];

                foreach (array_keys(config('panel.locales', [])) as $locale) {
                    $rules["{$field['name']}.{$locale}"] = $locale === $default
                        ? $fieldRules
                        : array_values(array_filter($fieldRules, fn ($rule) => $rule !== 'required'));
                }

                continue;
            }

            $rules[$field['name']] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Build the validated payload, applying toggle defaults and dropping the
     * password field when it is left empty on update.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function payload(array $definition, Request $request, array $data, ?Model $record = null): array
    {
        foreach ($definition['fields'] as $field) {
            $name = $field['name'];

            if ($field['type'] === 'toggle') {
                $data[$name] = $request->boolean($name);
            }

            if ($field['type'] === 'password' && blank($data[$name] ?? null)) {
                unset($data[$name]);
            }

            if ($field['type'] === 'multiselect') {
                unset($data[$name]);
            }

            if ($field['type'] === 'image') {
                if ($request->hasFile($name)) {
                    $path = $request->file($name)->store('uploads/'.$definition['resource'], 'public');

                    if ($record && filled($previous = $record->getAttribute($name))) {
                        Storage::disk('public')->delete($previous);
                    }

                    $data[$name] = $path;
                } else {
                    // No new upload: keep the stored image (or the empty value on create).
                    unset($data[$name]);
                }
            }
        }

        return $data;
    }

    protected function syncRelations(array $definition, Model $model, array $data): void
    {
        foreach ($definition['fields'] as $field) {
            if ($field['type'] !== 'multiselect' || empty($field['relation'])) {
                continue;
            }

            $values = $data[$field['name']] ?? [];
            $relation = $field['relation'];

            // Spatie's helpers translate role/permission names into the related
            // records; a plain sync() would treat the names as primary keys.
            if ($relation === 'roles' && method_exists($model, 'syncRoles')) {
                $model->syncRoles($values);

                continue;
            }

            if ($relation === 'permissions' && method_exists($model, 'syncPermissions')) {
                $model->syncPermissions($values);

                continue;
            }

            if (method_exists($model, $relation)) {
                $model->{$relation}()->sync($values);
            }
        }
    }

    protected function query(array $definition, Request $request): Builder
    {
        $query = ($definition['query'])();

        foreach ((array) $request->input('filters', []) as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (isset($definition['filter_apply'][$name])) {
                ($definition['filter_apply'][$name])($query, $value);

                continue;
            }

            $query->where($name, $value);
        }

        if (filled($search = $this->searchTerm($request)) && filled($definition['search'] ?? [])) {
            $query->where(function (Builder $inner) use ($definition, $search) {
                foreach ($definition['search'] as $column) {
                    $inner->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        return $query;
    }

    protected function searchTerm(Request $request): ?string
    {
        $search = $request->input('search');

        if (is_array($search)) {
            $search = $search['value'] ?? null;
        }

        return filled($search) ? (string) $search : null;
    }

    protected function findRecord(array $definition, string $slug): Model
    {
        return $definition['model']::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @return array<int, string>
     */
    protected function nativeColumns(string $modelClass): array
    {
        static $cache = [];

        if (! isset($cache[$modelClass])) {
            $model = new $modelClass();

            $cache[$modelClass] = $model->getConnection()
                ->getSchemaBuilder()
                ->getColumnListing($model->getTable());
        }

        return $cache[$modelClass];
    }

    protected function exportValue(array $column, Model $row): string
    {
        if (isset($column['value'])) {
            $value = ($column['value'])($row);
        } else {
            $value = data_get($row, $column['data']);
        }

        $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
