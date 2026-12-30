<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

/**
 * Central (single row) media settings for the public login page: logo, favicon
 * and the brand panel background. The per locale texts live in the related
 * {@see SettingTranslation} rows.
 */
class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'logo',
        'favicon',
        'background',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(SettingTranslation::class);
    }

    /**
     * The texts for the given locale, falling back to the application fallback
     * locale and finally to an empty translation so callers never null check.
     */
    public function translation(?string $locale = null): SettingTranslation
    {
        $locale ??= config('app.locale');
        $fallback = config('app.fallback_locale');

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', $fallback)
            ?? new SettingTranslation;
    }

    /**
     * The current settings row, or an empty instance when nothing has been
     * saved yet (or the table does not exist) so callers never null check.
     */
    public static function current(): self
    {
        try {
            return static::query()->with('translations')->first() ?? new static;
        } catch (Throwable) {
            return new static;
        }
    }
}
