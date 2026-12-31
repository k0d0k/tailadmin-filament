<?php

namespace App\Support\Panel;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Reads the live schema of a panel database connection and renders standalone
 * Laravel artifacts from it: a `Schema::create` migration (the table structure)
 * and a data seeder (the table rows). Powers the Tools page so an existing
 * table can be exported without leaving the panel.
 */
class SchemaExporter
{
    /**
     * Runtime connection that points at the active tenant database.
     */
    public const TENANT_CONNECTION = 'tenant';

    /**
     * Connections exposed on the Tools page: the application default (the
     * database configured in `.env`) first, then the runtime tenant connection.
     *
     * @return array<string, string>
     */
    public function connections(): array
    {
        $default = $this->defaultConnection();

        $connections = [$default => $this->connectionLabel($default)];

        if ($default !== self::TENANT_CONNECTION && array_key_exists(self::TENANT_CONNECTION, (array) config('database.connections', []))) {
            $connections[self::TENANT_CONNECTION] = 'Tenant';
        }

        return $connections;
    }

    /**
     * The connection configured in `.env` (`DB_CONNECTION`), falling back to
     * `central` when it is not registered.
     */
    public function defaultConnection(): string
    {
        $default = (string) config('database.default');

        return array_key_exists($default, (array) config('database.connections', [])) ? $default : 'central';
    }

    /**
     * Human readable label for a connection, suffixed with its database name.
     */
    protected function connectionLabel(string $connection): string
    {
        $database = config("database.connections.{$connection}.database");

        return filled($database)
            ? Str::headline($connection).' — '.$this->databaseLabel((string) $database)
            : Str::headline($connection);
    }

    /**
     * Database name for the labels. SQLite paths are reduced to the file name so
     * the filesystem layout is not leaked into the UI.
     */
    protected function databaseLabel(string $database): string
    {
        return strpbrk($database, '/\\') !== false ? basename($database) : $database;
    }

    /**
     * Table names of the given connection, alphabetically sorted.
     *
     * @return array<int, string>
     */
    public function tables(string $connection): array
    {
        return collect(Schema::connection($connection)->getTables())
            ->pluck('name')
            ->filter()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Render a `Schema::create` migration for the given table.
     */
    public function migration(string $connection, string $table): string
    {
        $columns = Schema::connection($connection)->getColumns($table);
        $indexes = Schema::connection($connection)->getIndexes($table);

        $primary = $this->primaryColumns($indexes);
        $singlePrimary = count($primary) === 1 ? $primary[0] : null;

        $definitions = [];

        foreach ($columns as $column) {
            $definitions[] = '            '.$this->columnDefinition($column, $singlePrimary).';';
        }

        foreach ($indexes as $index) {
            if (! empty($index['primary'])) {
                // A composite primary key is emitted as a dedicated statement;
                // a single column key is added inline on its column.
                if (count($index['columns'] ?? []) > 1) {
                    $definitions[] = '            $table->primary('.$this->columnList($index['columns'] ?? []).');';
                }

                continue;
            }

            $columns = $this->columnList($index['columns'] ?? []);

            if ($columns === '[]') {
                continue;
            }

            $name = filled($index['name'] ?? null) ? ', '.$this->phpString((string) $index['name']) : '';

            $definitions[] = '            $table->'.(! empty($index['unique']) ? 'unique' : 'index').'('.$columns.$name.');';
        }

        return $this->migrationTemplate($table, implode("\n", $definitions));
    }

    /**
     * Render a seeder that inserts every row of the given table.
     */
    public function seeder(string $connection, string $table): string
    {
        $records = DB::connection($connection)
            ->table($table)
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();

        $class = Str::studly(Str::singular($table)).'TableSeeder';
        $literal = $this->phpString($table);
        $accessor = $connection === $this->defaultConnection()
            ? 'DB::table('.$literal.')'
            : 'DB::connection('.$this->phpString($connection).')->table('.$literal.')';

        if ($records === []) {
            $body = "        // Tabel {$table} tidak memiliki data.";
        } else {
            $body = '';

            foreach (array_chunk($records, 500) as $chunk) {
                $rows = '';

                foreach ($chunk as $record) {
                    $rows .= '                '.$this->phpValue($record, 16).",\n";
                }

                $body .= "        {$accessor}->insert([\n{$rows}        ]);\n\n";
            }

            $body = rtrim($body);
        }

        return <<<PHP
<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class {$class} extends Seeder
{
    public function run(): void
    {
{$body}
    }
}
PHP;
    }

    /**
     * Column names of the primary index, or an empty list when there is none.
     *
     * @param  array<int, array<string, mixed>>  $indexes
     * @return array<int, string>
     */
    protected function primaryColumns(array $indexes): array
    {
        foreach ($indexes as $index) {
            if (! empty($index['primary'])) {
                return array_values(array_map('strval', (array) ($index['columns'] ?? [])));
            }
        }

        return [];
    }

    /**
     * Blueprint statement for a single column.
     *
     * @param  array<string, mixed>  $column
     */
    protected function columnDefinition(array $column, ?string $primary): string
    {
        $name = (string) $column['name'];
        $typeName = strtolower((string) ($column['type_name'] ?? ''));
        $fullType = strtolower((string) ($column['type'] ?? ''));
        $unsigned = str_contains($fullType, 'unsigned');

        // Auto-increment surrogate key.
        if (! empty($column['auto_increment'])) {
            return '$table->'.$this->incrementsMethod($typeName).'('.$this->phpString($name).')';
        }

        [$method, $arguments] = $this->typeDefinition($typeName, $fullType, $name);
        $definition = '$table->'.$method.'('.$arguments.')';

        $unsignedMethods = ['tinyInteger', 'smallInteger', 'mediumInteger', 'integer', 'bigInteger', 'decimal', 'float', 'double'];

        if ($unsigned && in_array($method, $unsignedMethods, true)) {
            $definition .= '->unsigned()';
        }

        $default = $column['default'] ?? null;

        if ($default !== null) {
            $definition .= '->'.$this->defaultModifier((string) $default);
        }

        if (! empty($column['nullable'])) {
            $definition .= '->nullable()';
        }

        if (filled($column['comment'] ?? null)) {
            $definition .= '->comment('.$this->phpString((string) $column['comment']).')';
        }

        if ($primary === $name) {
            $definition .= '->primary()';
        }

        return $definition;
    }

    /**
     * Blueprint method and argument string for a database type.
     *
     * @return array{0: string, 1: string}
     */
    protected function typeDefinition(string $typeName, string $fullType, string $name): array
    {
        $quoted = $this->phpString($name);
        $length = $this->length($fullType);
        $scale = $this->decimalArguments($fullType);

        // MySQL stores booleans as `tinyint(1)`.
        if ($typeName === 'tinyint' && $length === 1) {
            return ['boolean', $quoted];
        }

        return match ($typeName) {
            'tinyint' => ['tinyInteger', $quoted],
            'smallint' => ['smallInteger', $quoted],
            'mediumint' => ['mediumInteger', $quoted],
            'int', 'integer' => ['integer', $quoted],
            'bigint' => ['bigInteger', $quoted],
            'varchar' => ['string', $quoted.($length ? ", {$length}" : '')],
            'char' => ['char', $quoted.($length ? ", {$length}" : '')],
            'tinytext' => ['tinyText', $quoted],
            'text' => ['text', $quoted],
            'mediumtext' => ['mediumText', $quoted],
            'longtext' => ['longText', $quoted],
            'tinyblob', 'blob', 'mediumblob', 'longblob' => ['binary', $quoted],
            'json' => ['json', $quoted],
            'date' => ['date', $quoted],
            'datetime' => ['dateTime', $quoted],
            'timestamp' => ['timestamp', $quoted],
            'time' => ['time', $quoted],
            'year' => ['year', $quoted],
            'boolean', 'bool' => ['boolean', $quoted],
            'decimal', 'numeric' => ['decimal', $quoted.($scale ? ", {$scale}" : '')],
            'float' => ['float', $quoted],
            'double', 'real' => ['double', $quoted],
            'enum' => ['enum', $quoted.', '.$this->enumValues($fullType)],
            'set' => ['set', $quoted.', '.$this->enumValues($fullType)],
            default => ['string', $quoted],
        };
    }

    protected function incrementsMethod(string $typeName): string
    {
        return match ($typeName) {
            'tinyint' => 'tinyIncrements',
            'smallint' => 'smallIncrements',
            'mediumint' => 'mediumIncrements',
            'bigint' => 'bigIncrements',
            default => 'increments',
        };
    }

    /**
     * `default(...)` modifier for a raw column default value.
     */
    protected function defaultModifier(string $value): string
    {
        $value = trim($value);

        // Some drivers (e.g. SQLite) return the default as a quoted SQL literal.
        if (strlen($value) >= 2 && $value[0] === "'" && str_ends_with($value, "'")) {
            $value = str_replace("''", "'", substr($value, 1, -1));
        } elseif (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
            $value = substr($value, 1, -1);
        }

        $upper = strtoupper($value);

        if (str_starts_with($upper, 'CURRENT_TIMESTAMP')) {
            return 'useCurrent()';
        }

        if ($upper === 'NULL') {
            return 'default(null)';
        }

        if (is_numeric($value)) {
            return 'default('.$value.')';
        }

        return 'default('.$this->phpString($value).')';
    }

    /**
     * Length inside parentheses of a type definition, e.g. `varchar(255)`.
     */
    protected function length(string $fullType): ?int
    {
        return preg_match('/\((\d+)\)/', $fullType, $matches) ? (int) $matches[1] : null;
    }

    /**
     * Total & places of a decimal type, e.g. `decimal(10,2)`.
     */
    protected function decimalArguments(string $fullType): ?string
    {
        if (preg_match('/\((\d+)\s*,\s*(\d+)\)/', $fullType, $matches)) {
            return $matches[1].', '.$matches[2];
        }

        return preg_match('/\((\d+)\)/', $fullType, $matches) ? $matches[1] : null;
    }

    /**
     * PHP array literal of the allowed values of an `enum` / `set` type.
     */
    protected function enumValues(string $fullType): string
    {
        preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $fullType, $matches);

        $values = collect($matches[1] ?? [])
            ->map(fn (string $value): string => $this->phpString(stripslashes($value)))
            ->implode(', ');

        return '['.$values.']';
    }

    /**
     * @param  array<int, string>  $columns
     */
    protected function columnList(array $columns): string
    {
        $items = collect($columns)->map(fn ($column): string => $this->phpString((string) $column));

        return '['.$items->implode(', ').']';
    }

    /**
     * Render a nested PHP value literal (used by the seeder).
     */
    protected function phpValue(mixed $value, int $indent = 0): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return var_export($value, true);
        }

        if (is_array($value)) {
            $pad = str_repeat(' ', $indent);
            $inner = '';

            foreach ($value as $key => $item) {
                $inner .= $pad.'    '.var_export($key, true).' => '.$this->phpValue($item, $indent + 4).",\n";
            }

            return "[\n{$inner}{$pad}]";
        }

        return var_export((string) $value, true);
    }

    /**
     * Escape a value as a single quoted PHP string literal.
     */
    protected function phpString(string $value): string
    {
        return "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $value)."'";
    }

    protected function migrationTemplate(string $table, string $definitions): string
    {
        $literal = $this->phpString($table);

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create({$literal}, function (Blueprint \$table): void {
{$definitions}
        });
    }

    public function down(): void
    {
        Schema::dropIfExists({$literal});
    }
};
PHP;
    }
}
