<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Fills the `created_by` / `updated_by` columns with the currently
 * authenticated user, so modules produced by the CRUD generator always record
 * who created a record and who last changed it.
 */
trait HasAuthor
{
    public static function bootHasAuthor(): void
    {
        static::creating(function (Model $model): void {
            if (! Auth::check()) {
                return;
            }

            $model->created_by ??= Auth::id();
            $model->updated_by ??= Auth::id();
        });

        static::updating(function (Model $model): void {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }
}
