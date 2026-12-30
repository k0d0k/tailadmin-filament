<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Central settings for the public login page: application name, logo, favicon,
 * greeting, footer and the brand panel background. Stored in the single row of
 * the central `settings` table.
 */
class BrandingController extends Controller
{
    protected const DISK = 'public';

    protected const DIRECTORY = 'uploads/branding';

    public function edit(): View
    {
        return view('panel.branding', [
            'setting' => Setting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = Setting::current();

        $data = $request->validate([
            'app_name' => ['nullable', 'string', 'max:255'],
            'heading' => ['nullable', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:255'],
            'greeting' => ['nullable', 'string', 'max:255'],
            'sub_greeting' => ['nullable', 'string', 'max:255'],
            'footer' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp,image/svg+xml', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimetypes:image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/gif,image/webp', 'max:1024'],
            'background' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp', 'max:4096'],
        ]);

        $setting->app_name = $data['app_name'] ?: null;
        $setting->heading = $data['heading'] ?: null;
        $setting->subheading = $data['subheading'] ?: null;
        $setting->greeting = $data['greeting'] ?: null;
        $setting->sub_greeting = $data['sub_greeting'] ?: null;
        $setting->footer = $data['footer'] ?: null;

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
