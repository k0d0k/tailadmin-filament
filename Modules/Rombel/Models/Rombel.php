<?php

namespace Modules\Rombel\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Rombel extends Model
{
    use HasSlug;
    use HasTenant;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'tenant';

    protected $table = 'rombels';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'tenant_id',
        'name',
    ];

    /**
     * Attribute the slug is generated from.
     */
    protected string $slugFrom = 'name';
}
