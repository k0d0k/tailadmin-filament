@php
    use App\Models\Menu;
    use App\Support\Acl;
    use App\Support\Panel\PanelMenu;
    use App\Support\Panel\ResourceRegistry;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Facades\Storage;

    $user = auth()->user();

    // Brand shown in the sidebar header: the application name and logo are
    // sourced from the login settings (panel/branding) for the current locale.
    $loginSetting = \App\Models\Setting::current();
    $brandTranslation = $loginSetting->translation(app()->getLocale());
    $appName = $brandTranslation->app_name ?: __('ui.app.name');
    $appLogo = $loginSetting->logo ? Storage::disk('public')->url($loginSetting->logo) : null;
    $canGenerate = $user?->hasRole(Acl::SUPER_ADMIN_ROLE) || ($user?->checkPermissionTo('generate_crud') ?? false);
    $canBuildMenu = $user?->hasRole(Acl::SUPER_ADMIN_ROLE) || ($user?->checkPermissionTo('manage_menu') ?? false);
    $canReport = $user?->hasRole(Acl::SUPER_ADMIN_ROLE) || ($user?->checkPermissionTo('manage_report') ?? false);
    $canAudit = $user?->can('viewAny', App\Models\Audit::class) ?? false;
    $canBranding = $user?->isPrincipal() ?? false;

    // Prefer the DB driven menu. The resource registry is only a fallback for
    // setups where the `menus` table has not been seeded yet: an empty result
    // for a role without menu grants is intentional and must not be replaced.
    $sections = PanelMenu::sections($user);

    $menuTableEmpty = ! Schema::hasTable('menus') || ! Menu::query()->exists();

    if ($sections === [] && $menuTableEmpty) {
        foreach (ResourceRegistry::grouped() as $group => $items) {
            $visible = array_values(array_filter($items, fn ($item) => $user?->can('viewAny', $item['model'])));

            if ($visible === []) {
                continue;
            }

            $sections[$group] = array_map(function (array $item): array {
                $url = route('panel.index', $item['key']);

                return [
                    'title' => $item['title'],
                    'icon' => $item['icon'],
                    'url' => $url,
                    'active' => rtrim(request()->url(), '/') === rtrim($url, '/'),
                ];
            }, $visible);
        }
    }

    // Built-in "Sistem" links. They are merged into the database driven group
    // carrying the same label and any link whose URL is already rendered is
    // dropped, so the sidebar never shows the same menu (or its group) twice.
    $systemLinks = [];

    $systemLinks[] = [
        'title' => __('ui.settings.title'),
        'icon' => 'cog-6-tooth',
        'url' => route('panel.settings.layout'),
        'active' => request()->routeIs('panel.settings.layout'),
    ];

    if ($canBuildMenu) {
        $systemLinks[] = [
            'title' => __('ui.menu_builder.title'),
            'icon' => 'bars-3',
            'url' => route('panel.menu-builder'),
            'active' => request()->routeIs('panel.menu-builder'),
        ];
    }

    if ($canReport) {
        $systemLinks[] = [
            'title' => __('ui.report_builder.title'),
            'icon' => 'chart-bar',
            'url' => route('panel.report-builder'),
            'active' => request()->routeIs('panel.report-builder'),
        ];
    }

    if ($canAudit) {
        $systemLinks[] = [
            'title' => __('ui.audit.title'),
            'icon' => 'clock',
            'url' => route('panel.audit'),
            'active' => request()->routeIs('panel.audit'),
        ];
    }

    if ($canGenerate) {
        $systemLinks[] = [
            'title' => __('ui.sidebar.crud_generator'),
            'icon' => 'sparkles',
            'url' => route('panel.generator'),
            'active' => request()->routeIs('panel.generator'),
        ];

        $systemLinks[] = [
            'title' => __('ui.tools.title'),
            'icon' => 'computer-desktop',
            'url' => route('panel.tools'),
            'active' => request()->routeIs('panel.tools'),
        ];
    }

    if ($canBranding) {
        $systemLinks[] = [
            'title' => __('ui.branding.title'),
            'icon' => 'paint-brush',
            'url' => route('panel.branding'),
            'active' => request()->routeIs('panel.branding'),
        ];
    }

    $renderedUrls = [];

    foreach ($sections as $items) {
        foreach ($items as $item) {
            $renderedUrls[$item['url']] = true;
        }
    }

    $systemLinks = array_values(array_filter(
        $systemLinks,
        fn (array $link): bool => ! isset($renderedUrls[$link['url']]),
    ));

    if ($systemLinks !== []) {
        $systemLabel = __('ui.sidebar.system');
        $sections[$systemLabel] = array_merge($sections[$systemLabel] ?? [], $systemLinks);
    }

    $linkBase = 'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors';
    $linkIdle = 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white';
    $linkActive = 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400';
@endphp

<aside
    data-sidebar
    class="fixed inset-y-0 left-0 z-40 flex w-[290px] flex-col border-r border-gray-200 bg-white transition-transform duration-300 dark:border-gray-800 dark:bg-gray-900"
>
    <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-white/10 bg-brand-500 px-6 dark:bg-brand-600">
        @if ($appLogo)
            <img src="{{ $appLogo }}" alt="{{ $appName }}" class="h-9 w-auto max-w-[160px] shrink-0 object-contain">
        @else
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white shadow-sm">
                <x-panel-icon name="sparkles" class="h-5 w-5" />
            </span>
        @endif
        <div class="min-w-0 leading-tight">
            <div class="truncate text-base font-semibold text-white">{{ $appName }}</div>
        </div>
    </div>

    <div class="shrink-0 px-4 pt-5">
        <a href="{{ route('panel.dashboard') }}"
           class="{{ $linkBase }} {{ request()->routeIs('panel.dashboard') ? $linkActive : $linkIdle }}">
            <x-panel-icon name="gauge" class="h-5 w-5" />
            {{ __('ui.sidebar.dashboard') }}
        </a>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-5" data-sidebar-nav>
        @if (count($sections) > 1)
            <div>
                <label for="menu-group" class="ta-label !mb-1.5 !text-[11px] !tracking-wider uppercase">{{ __('ui.sidebar.group') }}</label>
                <select id="menu-group" data-menu-group class="ta-select !py-2.5">
                    <option value="">— {{ __('ui.actions.all') }} —</option>
                    @foreach (array_keys($sections) as $group)
                        @if ($group !== '')
                            <option value="{{ $group }}">{{ $group }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        @endif

        @foreach ($sections as $group => $items)
            <div class="space-y-1" data-menu-section="{{ $group }}">
                @if ($group !== '')
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">
                        {{ $group }}
                    </p>
                @endif

                @foreach ($items as $item)
                    <a href="{{ $item['url'] }}"
                       class="{{ $linkBase }} {{ $item['active'] ? $linkActive : $linkIdle }}">
                        <x-panel-icon :name="$item['icon']" class="h-5 w-5" />
                        {{ $item['title'] }}
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="border-t border-gray-100 p-4 dark:border-gray-800">
        <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('ui.sidebar.signed_in_as') }}</p>
            <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $user?->name }}</p>
            <p class="truncate text-xs text-gray-400">{{ $user?->email }}</p>
        </div>
    </div>
</aside>
