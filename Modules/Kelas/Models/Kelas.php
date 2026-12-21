<?php

namespace Modules\Kelas\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use HasSlug;
    use HasTenant;

    /**
     * Database connection this module is bound to (central or tenant).
     */
    protected $connection = 'tenant';

    protected $table = 'kelas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'tenant_id',
        'kelas_name',
    ];

    /**
     * Attribute the slug is generated from.
     */
    protected string $slugFrom = 'kelas_name';
}
