<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Fills a blank `code` column with a sequential, prefixed identifier such as
 * PRN-0001 (principals) or TNT-0001 (tenants). The prefix comes from the
 * model's `codePrefix()`; the running number is the highest existing number
 * with the same prefix, incremented by one.
 */
trait GeneratesCode
{
    public static function bootGeneratesCode(): void
    {
        static::saving(function (Model $model): void {
            if (blank($model->getAttribute('code'))) {
                $model->setAttribute('code', $model->nextCode());
            }
        });
    }

    protected function codePrefix(): string
    {
        return 'REC-';
    }

    protected function nextCode(): string
    {
        $prefix = $this->codePrefix();

        $latest = static::query()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->map(fn ($code) => (int) preg_replace('/\D+/', '', (string) $code))
            ->max();

        return $prefix.str_pad((string) (((int) $latest) + 1), 4, '0', STR_PAD_LEFT);
    }
}
