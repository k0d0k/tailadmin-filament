<?php

namespace Modules\Kelas\Panel;

use App\Panel\PanelResource;
use App\Support\Panel\Html;
use Illuminate\Database\Eloquent\Builder;
use Modules\Kelas\Models\Kelas;
use Modules\Level\Models\Level; // Sesuaikan namespace model Level Anda

class KelasResource extends PanelResource
{
    /**
     * @return array<string, mixed>
     */
    public static function definition(): array
    {
        return [
            'model' => Kelas::class,
            'resource' => 'kelas',
            'title' => 'Kelas',
            'singular' => 'Kelas',
            'group' => 'Master Data',
            'icon' => 'gauge',
            'description' => '',
            'database' => 'central',
            // Eager load relasi 'level' agar query tabel lebih cepat
            'query' => fn (): Builder => Kelas::query()->with('level'),
            'columns' => [
                [
                    'data' => 'level_id',
                    'title' => ['id' => 'Jenjang', 'en' => 'Level', 'ar' => 'مستوى'],
                    'orderable' => true,
                    // Menampilkan nama level dari relasi (fallback ke level_id jika kosong)
                    'value' => fn ($r) => Html::text(Html::label($r->level?->name) ?: (string) $r->level_id),
                ],
                [
                    'data' => 'name',
                    'title' => ['id' => 'Kelas', 'en' => 'Class', 'ar' => 'فصل'],
                    'orderable' => true,
                    'value' => fn ($r) => Html::text(Html::label($r->name)),
                ],
            ],
            'search' => ['slug', 'level_id', 'name'],
            'filters' => [
                // Opsional: Filter dropdown berdasarkan Jenjang di halaman tabel
                [
                    'name' => 'level_id',
                    'label' => ['id' => 'Jenjang', 'en' => 'Level', 'ar' => 'مستوى'],
                    'type' => 'select',
                    'options' => fn () => self::levelOptions(),
                ],
            ],
            'fields' => [
                [
                    'name' => 'level_id',
                    'label' => ['id' => 'Jenjang', 'en' => 'Level', 'ar' => 'مستوى'],
                    'type' => 'select',
                    'options' => fn () => self::levelOptions(),
                    // Daftar kelas yang sudah ada per jenjang; ditampilkan saat
                    // jenjang dipilih pada form (lihat panel/form.blade.php).
                    'related' => fn () => self::kelasByLevel(),
                    'related_label' => ['id' => 'Kelas yang sudah ada', 'en' => 'Existing classes', 'ar' => 'الفصول الموجودة'],
                    'rules' => ['required', 'exists:levels,id'], // Sesuaikan nama tabel jika bukan 'levels'
                    'update_rules' => [],
                    'col' => 'half',
                    'help' => null,
                ],
                [
                    'name' => 'name',
                    'label' => ['id' => 'Kelas', 'en' => 'Class', 'ar' => 'فصل'],
                    'type' => 'text',
                    'translatable' => true,
                    'rules' => ['required', 'string', 'max:255'],
                    'update_rules' => [],
                    'col' => 'half',
                    'help' => null,
                ],
            ],
            'default_sort' => ['level_id', 'asc'],
        ];
    }

    /**
     * Level options keyed by id, resolved against the active locale.
     *
     * @return array<string, string>
     */
    protected static function levelOptions(): array
    {
        return Level::query()
            ->get()
            ->mapWithKeys(fn (Level $level) => [$level->id => Html::label($level->name)])
            ->all();
    }

    /**
     * Existing classes grouped by level id, so the form can list every class
     * that already belongs to the selected level.
     *
     * @return array<string, array<int, string>>
     */
    protected static function kelasByLevel(): array
    {
        return Kelas::query()
            ->get()
            ->groupBy('level_id')
            ->map(fn ($items) => $items->map(fn (Kelas $kelas) => Html::label($kelas->name))->all())
            ->all();
    }
}
