@php
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $dir = config("panel.locales.{$locale}.dir", 'ltr');
    $skins = config('panel.skins', []);
    $locales = config('panel.locales', []);
    $defaultSkin = config('panel.default_skin', 'indigo');
    $defaultMode = config('panel.default_mode', 'system');
    $modes = config('panel.modes', ['light', 'dark', 'system']);

    // Per user appearance preferences (falling back to the panel defaults).
    $appearance = auth()->user()?->appearance() ?? [];
    $skin = $appearance['skin'] ?? $defaultSkin;
    $mode = $appearance['mode'] ?? $defaultMode;
    $font = $appearance['font'] ?? config('panel.default_font', 'inter');
    $fontSize = $appearance['font_size'] ?? config('panel.default_font_size', 'lg');
    $sidebar = $appearance['sidebar'] ?? config('panel.default_sidebar', 'expanded');
    $contentWidth = $appearance['content_width'] ?? config('panel.default_content_width', 'fluid');

    $fonts = config('panel.fonts', []);
    $fontStacks = collect($fonts)->map(fn ($item) => $item['stack'] ?? '')->all();
    $fontSizeValues = collect(config('panel.font_sizes', []))->map(fn ($item) => $item['value'] ?? '')->all();

    $brandPrincipal = app()->bound('active_principal') ? app('active_principal') : null;
    $brandName = $brandPrincipal?->name ?: config('app.name', 'TailAdmin');
    $loginSetting = \App\Models\Setting::current();
    $favicon = $loginSetting->favicon ? Storage::disk('public')->url($loginSetting->favicon) : null;

    // Load only the selected font (plus Arabic for RTL) from Google Fonts.
    $googleFamilies = [];
    if (filled($fonts[$font]['google'] ?? null)) {
        $googleFamilies[] = $fonts[$font]['google'];
    }
    if ($dir === 'rtl') {
        $googleFamilies[] = 'Noto+Sans+Arabic:wght@400;500;600;700';
    }
    $googleFontsUrl = $googleFamilies !== []
        ? 'https://fonts.googleapis.com/css2?'.collect($googleFamilies)->map(fn ($family) => 'family='.$family)->implode('&').'&display=swap'
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}"
      data-skin="{{ $skin }}" data-mode="{{ $mode }}"
      data-font="{{ $font }}" data-font-size="{{ $fontSize }}"
      data-content-width="{{ $contentWidth }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('ui.dashboard.title')) &middot; {{ $brandName }}</title>

    @if ($favicon)
        <link rel="icon" href="{{ $favicon }}">
    @endif

    <script>
        (function () {
            try {
                var root = document.documentElement;
                var mode = localStorage.getItem('tailadmin-mode') || @json($mode);
                var skin = localStorage.getItem('tailadmin-skin') || @json($skin);
                var font = localStorage.getItem('tailadmin-font') || @json($font);
                var fontSize = localStorage.getItem('tailadmin-font-size') || @json($fontSize);
                var contentWidth = localStorage.getItem('tailadmin-content-width') || @json($contentWidth);
                var sidebar = localStorage.getItem('tailadmin-sidebar') || @json($sidebar);
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                var dark = mode === 'dark' || (mode === 'system' && media.matches);

                if (dark) root.classList.add('dark');
                root.dataset.mode = mode;
                root.dataset.skin = skin;
                root.dataset.font = font;
                root.dataset.fontSize = fontSize;
                root.dataset.contentWidth = contentWidth;

                var fontStacks = @json($fontStacks);
                var fontSizes = @json($fontSizeValues);
                if (fontStacks[font]) root.style.setProperty('--app-font-sans', fontStacks[font]);
                if (fontSizes[fontSize]) root.style.setProperty('--app-font-size', fontSizes[fontSize]);

                if (sidebar === 'collapsed') {
                    root.setAttribute('data-sidebar-collapsed', '');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if ($googleFontsUrl)
        <link href="{{ $googleFontsUrl }}" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $modeLabels = [];
    foreach ($modes as $modeKey) {
        $modeLabels[$modeKey] = __('ui.topbar.'.$modeKey);
    }

    $configFonts = collect($fonts)
        ->map(fn ($item) => ['label' => $item['label'] ?? '', 'stack' => $item['stack'] ?? '', 'google' => $item['google'] ?? null])
        ->all();
@endphp
<body class="h-full">
    <script>
        window.__TA__ = {
            defaultMode: @json($defaultMode),
            defaultSkin: @json($defaultSkin),
            defaultFont: @json(config('panel.default_font', 'inter')),
            defaultFontSize: @json(config('panel.default_font_size', 'lg')),
            defaultContentWidth: @json(config('panel.default_content_width', 'fluid')),
            modes: @json($modeLabels),
            fonts: @json($configFonts),
            fontSizes: @json($fontSizeValues),
            datatable: {
                placeholder: @json(__('ui.datatable.placeholder')),
                number: @json(__('ui.datatable.number')),
                lengthMenu: @json(__('ui.datatable.length_menu')),
                info: @json(__('ui.datatable.info')),
                infoEmpty: @json(__('ui.datatable.info_empty')),
                infoFiltered: @json(__('ui.datatable.info_filtered')),
                zeroRecords: @json(__('ui.datatable.zero_records')),
                emptyTable: @json(__('ui.datatable.empty_table')),
                processing: @json(__('ui.datatable.processing')),
            },
            labels: {
                showMenu: @json(__('ui.topbar.show_menu')),
                hideMenu: @json(__('ui.topbar.hide_menu')),
                confirmTitle: @json(__('ui.index.confirm_title')),
                confirmDelete: @json(__('ui.index.confirm_delete')),
                confirmYes: @json(__('ui.index.confirm_delete_yes')),
                deleted: @json(__('ui.index.deleted')),
                cancel: @json(__('ui.actions.cancel')),
            },
        };
    </script>

    <div class="min-h-full">
        @include('panel.partials.sidebar')

        <div class="fixed inset-0 z-30 hidden bg-gray-900/50 lg:hidden" data-sidebar-backdrop></div>

        <div class="lg:pl-[290px]" data-sidebar-content>
            @include('panel.partials.topbar')

            <main data-content class="mx-auto w-full px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-5 flex items-center gap-2 rounded-xl border border-success-500/20 bg-success-50 px-4 py-3 text-sm font-medium text-success-600 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
                        <span class="h-2 w-2 rounded-full bg-success-500"></span>
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div id="ta-toasts" class="fixed right-4 bottom-4 z-[100] flex flex-col gap-2"></div>

    @include('panel.partials.lightbox')

    @stack('scripts')
</body>
</html>
