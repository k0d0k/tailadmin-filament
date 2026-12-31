<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\Acl;
use App\Support\Panel\SchemaExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

/**
 * Developer utilities page. Currently it can reverse engineer an existing
 * table into a `Schema::create` migration and a data seeder, downloaded as
 * standalone files that can be dropped into the project.
 */
class ToolsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeTools();

        $exporter = app(SchemaExporter::class);
        $connections = SchemaExporter::CONNECTIONS;
        $connection = $this->resolveConnection($request);

        $tables = [];

        foreach (array_keys($connections) as $key) {
            $tables[$key] = $this->availableTables($exporter, $key);
        }

        return view('panel.tools', [
            'connections' => $connections,
            'connection' => $connection,
            'tables' => $tables,
        ]);
    }

    public function download(Request $request, string $type): Response
    {
        $this->authorizeTools();

        abort_unless(in_array($type, ['migration', 'seeder'], true), 404);

        $data = $request->validate([
            'connection' => ['required', 'string', 'in:'.implode(',', array_keys(SchemaExporter::CONNECTIONS))],
            'table' => ['required', 'string', 'max:255'],
        ]);

        $exporter = app(SchemaExporter::class);
        $connection = $data['connection'];
        $table = $data['table'];

        abort_unless(in_array($table, $this->availableTables($exporter, $connection), true), 404);

        if ($type === 'migration') {
            $content = $exporter->migration($connection, $table);
            $filename = now()->format('Y_m_d_His').'_create_'.$table.'_table.php';
        } else {
            $content = $exporter->seeder($connection, $table);
            $filename = Str::studly(Str::singular($table)).'TableSeeder.php';
        }

        return response($content, 200, [
            'Content-Type' => 'text/x-php; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Tables of a connection, or an empty list when it cannot be inspected
     * (e.g. a tenant connection that has not been provisioned yet).
     *
     * @return array<int, string>
     */
    protected function availableTables(SchemaExporter $exporter, string $connection): array
    {
        try {
            return $exporter->tables($connection);
        } catch (Throwable) {
            return [];
        }
    }

    protected function resolveConnection(Request $request): string
    {
        $connection = (string) $request->input('connection', 'central');

        return array_key_exists($connection, SchemaExporter::CONNECTIONS) ? $connection : 'central';
    }

    protected function authorizeTools(): void
    {
        $user = auth()->user();

        abort_unless(
            $user && ($user->hasRole(Acl::SUPER_ADMIN_ROLE) || $user->checkPermissionTo('generate_crud')),
            403,
        );
    }
}
