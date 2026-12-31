<?php

namespace Modules\Level\Models;

use App\Models\Concerns\HasAuthor;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    use HasUuids, HasSlug, HasAuthor;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'central';

    protected $table = 'levels';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'created_by',
        'updated_by',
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
}
