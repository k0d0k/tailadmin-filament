<?php

namespace Modules\Rombel\Models;

use App\Models\Concerns\HasAuthor;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rombel extends Model
{
    use HasUuids, HasSlug, HasAuthor;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'central';

    protected $table = 'rombels';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'created_by',
        'updated_by',
        'kelas_id',
        'name',
    ];

    /**
     * Attribute the slug is generated from.
     */
    protected string $slugFrom = 'name';

    /**
     * Related record for the `kelas_id` column.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(\Modules\Kelas\Models\Kelas::class, 'kelas_id');
    }
}
