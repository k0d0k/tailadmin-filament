<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Central (single row) application settings that drive the public login page:
 * application name, logo, favicon, greeting, footer and brand background.
 */
class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'app_name',
        'heading',
        'subheading',
        'logo',
        'favicon',
        'greeting',
        'sub_greeting',
        'footer',
        'background',
    ];

    /**
     * The current settings row, or an empty instance when nothing has been
     * saved yet (or the table does not exist) so callers never null check.
     */
    public static function current(): self
    {
        try {
            return static::query()->first() ?? new static;
        } catch (Throwable) {
            return new static;
        }
    }
}
