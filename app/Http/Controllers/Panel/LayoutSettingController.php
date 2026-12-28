<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Lets the signed in user customise the panel appearance (skin, colour mode,
 * font, base font size, sidebar style and content width). The values are
 * stored on the user record and re-applied on every page load.
 */
class LayoutSettingController extends Controller
{
    public function edit(Request $request): View
    {
        return view('panel.settings.layout', [
            'user' => $request->user(),
            'appearance' => $request->user()->appearance(),
            'skins' => config('panel.skins', []),
            'modes' => config('panel.modes', ['light', 'dark', 'system']),
            'fonts' => config('panel.fonts', []),
            'fontSizes' => config('panel.font_sizes', []),
            'sidebarStyles' => config('panel.sidebar_styles', []),
            'contentWidths' => config('panel.content_widths', []),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'skin' => ['required', Rule::in(array_keys(config('panel.skins', [])))],
            'mode' => ['required', Rule::in(config('panel.modes', ['light', 'dark', 'system']))],
            'font' => ['required', Rule::in(array_keys(config('panel.fonts', [])))],
            'font_size' => ['required', Rule::in(array_keys(config('panel.font_sizes', [])))],
            'sidebar' => ['required', Rule::in(array_keys(config('panel.sidebar_styles', [])))],
            'content_width' => ['required', Rule::in(array_keys(config('panel.content_widths', [])))],
        ]);

        $request->user()->update($validated);

        return redirect()
            ->route('panel.settings.layout')
            ->with('status', __('ui.settings.updated'));
    }
}
