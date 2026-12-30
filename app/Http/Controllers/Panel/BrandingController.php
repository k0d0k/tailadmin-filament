<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Central settings for the public login page. The texts are stored per locale
 * in `setting_translations` (id/en/ar) while the logo, favicon and background
 * are shared on the single `settings` row.
 */
class BrandingController extends Controller
{
    protected const DISK = 'public';

    protected const DIRECTORY = 'uploads/branding';

    /**
     * @var list<string>
     */
    protected const FIELDS = ['app_name', 'heading', 'subheading', 'greeting', 'sub_greeting', 'footer'];

    public function edit(): View
    {
        $setting = Setting::current();

        return view('panel.branding', [
            'setting' => $setting,
            'locales' => config('panel.locales', []),
            'translations' => $setting->translations->keyBy('locale'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $locales = array_keys(config('panel.locales', []));

        $rules = [
            'translations' => ['array'],
            'logo' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp,image/svg+xml', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimetypes:image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/gif,image/webp', 'max:1024'],
            'background' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp', 'max:4096'],
        ];

        foreach ($locales as $locale) {
            foreach (self::FIELDS as $field) {
                $rules["translations.{$locale}.{$field}"] = ['nullable', 'string', 'max:255'];
            }
        }

        $request->validate($rules);

        $setting = Setting::current();
        $setting->save();

        foreach ($locales as $locale) {
            $values = $request->input("translations.{$locale}", []);

            $setting->translations()->updateOrCreate(
                ['locale' => $locale],
                collect(self::FIELDS)
                    ->mapWithKeys(fn (string $field) => [$field => ($values[$field] ?? null) ?: null])
                    ->all(),
            );
        }

        foreach (['logo', 'favicon', 'background'] as $field) {
            if ($request->hasFile($field)) {
                $setting->{$field} = $this->store($request->file($field), $setting->{$field});
            }
        }

        $setting->save();

        return back()->with('status', __('ui.branding.updated'));
    }

    /**
     * Store an uploaded file on the public disk and remove the previous one.
     */
    protected function store($file, ?string $previous): string
    {
        if ($previous) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return $file->store(self::DIRECTORY, self::DISK);
    }
}
