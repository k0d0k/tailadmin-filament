<?php

namespace App\Http\Controllers\Panel\Auth;

use App\Http\Controllers\Controller;
use App\Models\Principal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LoginController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.login', [
            'principal' => $this->resolvePrincipal($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('Kredensial yang diberikan tidak cocok dengan data kami.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('panel.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Resolve the principal whose login branding should be shown for the host
     * being visited. Matches the full host first (e.g. sekolah-a.app.test) and
     * then the first subdomain label (e.g. sekolah-a on sekolah-a.tld) so local
     * and production hosts both work. Returns null when nothing matches.
     */
    protected function resolvePrincipal(Request $request): ?Principal
    {
        try {
            $host = Str::lower($request->getHost());

            if ($host === '') {
                return null;
            }

            $label = Str::before($host, '.');

            return Principal::query()->where('domain', $host)->first()
                ?? Principal::query()->where('domain', $label)->first();
        } catch (Throwable) {
            return null;
        }
    }
}
