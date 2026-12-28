<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Principal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Per principal settings for the public login page: host (domain), logo,
 * favicon, greeting and footer. The edited principal is the one currently
 * selected in the topbar switcher (bound as `active_principal`).
 */
class BrandingController extends Controller
{
    protected const DISK = 'public';

    protected const DIRECTORY = 'uploads/branding';

    public function edit(): View
    {
        return view('panel.branding', [
            'principal' => $this->principal(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $principal = $this->principal();

        $data = $request->validate([
            'domain' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9.\-]+$/i',
                Rule::unique('principals', 'domain')->ignore($principal->getKey()),
            ],
            'login_greeting' => ['nullable', 'string', 'max:255'],
            'login_footer' => ['nullable', 'string', 'max:255'],
            'login_logo' => ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp,image/svg+xml', 'max:2048'],
            'login_favicon' => ['nullable', 'file', 'mimetypes:image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/gif,image/webp', 'max:1024'],
        ]);

        $principal->domain = $data['domain'] ?: null;
        $principal->login_greeting = $data['login_greeting'] ?: null;
        $principal->login_footer = $data['login_footer'] ?: null;

        if ($request->hasFile('login_logo')) {
            $principal->login_logo = $this->store($request->file('login_logo'), $principal->login_logo);
        }

        if ($request->hasFile('login_favicon')) {
            $principal->login_favicon = $this->store($request->file('login_favicon'), $principal->login_favicon);
        }

        $principal->save();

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

    /**
     * The principal currently selected in the topbar switcher, falling back to
     * the signed in user's own principal.
     */
    protected function principal(): Principal
    {
        $principal = app()->bound('active_principal') ? app('active_principal') : null;

        $principal ??= auth()->user()?->principal;

        if (! $principal instanceof Principal) {
            abort(403, __('ui.branding.no_principal'));
        }

        return $principal;
    }
}
