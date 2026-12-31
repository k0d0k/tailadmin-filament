<?php

namespace Modules\Kelas\Models;

use App\Models\Concerns\HasAuthor;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\Level\Models\Level; // Sesuaikan namespace model Level
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelas extends Model
{
    use HasUuids, HasSlug, HasAuthor;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'central';

    protected $table = 'kelas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'created_by',
        'updated_by',
        'level_id',
        'name',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'name' => 'array',
    ];

    /**
     * Attribute the slug is generated from.
     */
    protected string $slugFrom = 'name';

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'level_id');
    }
}
