<?php

namespace Modules\Ruangan\Models;

use App\Models\Concerns\HasAuthor;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ruangan extends Model
{
    use HasUuids, HasSlug, HasAuthor;
    use HasTenant;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'tenant';

    protected $table = 'ruangans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'created_by',
        'updated_by',
        'tenant_id',
        'kelas_id',
        'level_id',
        'room_code',
        'room_name',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'room_name' => 'array',
    ];

    /**
     * Attribute the slug is generated from.
     */
    protected string $slugFrom = 'room_code';

    /**
     * Related record for the `kelas_id` column.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(\Modules\Kelas\Models\Kelas::class, 'kelas_id');
    }

    /**
     * Related record for the `level_id` column (stored on the central DB).
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(\Modules\Level\Models\Level::class, 'level_id');
    }
}
