<?php

namespace App\Support\Panel;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Small HTML helpers shared by the standalone TailAdmin panel. Only trusted,
 * hard coded markup is produced here; every dynamic value is escaped.
 */
class Html
{
    public static function badge(?string $text, string $variant = 'muted'): string
    {
        if (blank($text)) {
            return '<span class="text-gray-400">—</span>';
        }

        return sprintf('<span class="ta-badge-%s">%s</span>', $variant, e($text));
    }

    public static function status(bool $active): string
    {
        return $active
            ? self::badge('Aktif', 'success')
            : self::badge('Nonaktif', 'danger');
    }

    /**
     * @param  iterable<int, string>  $items
     */
    public static function badges(iterable $items, string $variant = 'brand'): string
    {
        $html = '';

        foreach ($items as $item) {
            $html .= self::badge((string) $item, $variant);
        }

        return $html === ''
            ? '<span class="text-gray-400">—</span>'
            : '<span class="inline-flex flex-wrap items-center gap-1">'.$html.'</span>';
    }

    public static function count(?int $value): string
    {
        return self::badge((string) (int) $value, 'muted');
    }

    public static function boolean(bool $value, string $true = 'Ya', string $false = 'Tidak'): string
    {
        return $value ? self::badge($true, 'success') : self::badge($false, 'muted');
    }

    public static function text(?string $value): string
    {
        return filled($value) ? e($value) : '<span class="text-gray-400">—</span>';
    }

    /**
     * Resolve a label that is either a plain string or a per-locale map
     * (['id' => ..., 'en' => ..., 'ar' => ...]) against the active locale.
     */
    public static function label(mixed $label): string
    {
        return self::value($label);
    }

    /**
     * Resolve a translatable value that is either a plain string or a
     * per-locale map (['id' => ..., 'en' => ..., 'ar' => ...]) against the
     * active locale, with a fallback chain (locale → id → en → first value).
     */
    public static function value(mixed $value): string
    {
        if (is_array($value)) {
            $locale = app()->getLocale();

            foreach ([$locale, 'id', 'en', 'ar'] as $candidate) {
                if (filled($value[$candidate] ?? null)) {
                    return (string) $value[$candidate];
                }
            }

            return (string) (reset($value) ?: '');
        }

        return (string) $value;
    }

    public static function truncate(?string $value, int $limit = 60): string
    {
        return filled($value) ? e(Str::limit($value, $limit)) : '<span class="text-gray-400">—</span>';
    }

    /**
     * Render a thumbnail for an image stored on the public disk.
     */
    public static function image(?string $path, ?string $alt = null): string
    {
        if (blank($path)) {
            return '<span class="text-gray-400">—</span>';
        }

        return sprintf(
            '<img src="%s" alt="%s" class="h-9 w-9 rounded-lg object-cover ring-1 ring-gray-200 dark:ring-gray-700">',
            e(Storage::disk('public')->url($path)),
            e((string) $alt),
        );
    }

    public static function date(mixed $value, string $format = 'd/m/Y'): string
    {
        if (blank($value)) {
            return '<span class="text-gray-400">—</span>';
        }

        $date = $value instanceof DateTimeInterface ? $value : Carbon::parse($value);

        return e($date->format($format));
    }
}
