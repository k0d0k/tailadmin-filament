<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Login page texts for a single locale (application name, heading, subheading,
 * greeting, sub greeting and footer).
 */
class SettingTranslation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'locale',
        'app_name',
        'heading',
        'subheading',
        'greeting',
        'sub_greeting',
        'footer',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }
}
