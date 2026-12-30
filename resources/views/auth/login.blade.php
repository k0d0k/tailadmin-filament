@php
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $dir = config("panel.locales.{$locale}.dir", 'ltr');
    $defaultSkin = config('panel.default_skin', 'indigo');
    $defaultMode = config('panel.default_mode', 'system');

    $translation = $setting->translation($locale);
    $appName = $translation->app_name ?: __('ui.app.name');
    $heading = $translation->heading ?: __('ui.login.heading');
    $subheading = $translation->subheading ?: __('ui.login.subtitle');
    $greeting = $translation->greeting ?: __('ui.login.tagline');
    $subGreeting = $translation->sub_greeting;
    $footer = $translation->footer;
    $favicon = $setting->favicon ? Storage::disk('public')->url($setting->favicon) : null;
    $logo = $setting->logo ? Storage::disk('public')->url($setting->logo) : null;
    $background = $setting->background ? Storage::disk('public')->url($setting->background) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}"
      data-skin="{{ $defaultSkin }}" data-mode="{{ $defaultMode }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('ui.login.title') }} &middot; {{ $appName }}</title>

    @if ($favicon)
        <link rel="icon" href="{{ $favicon }}">
    @endif

    <script>
        (function () {
            try {
                var mode = localStorage.getItem('tailadmin-mode') || @json($defaultMode);
                var skin = localStorage.getItem('tailadmin-skin') || @json($defaultSkin);
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                var dark = mode === 'dark' || (mode === 'system' && media.matches);
                if (dark) document.documentElement.classList.add('dark');
                document.documentElement.dataset.mode = mode;
                document.documentElement.dataset.skin = skin;
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-gray-50 dark:bg-gray-950">
    <div class="flex min-h-full items-center justify-center p-4 sm:p-6 lg:p-10">
        <div class="grid w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-xl shadow-gray-900/10 ring-1 ring-gray-200/70 lg:grid-cols-2 dark:bg-gray-900 dark:ring-gray-800">
            {{-- Brand panel --}}
            <div class="relative hidden flex-col justify-between overflow-hidden bg-gray-900 p-10 lg:flex xl:p-12">
                @if ($background)
                    <img src="{{ $background }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                @endif
                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-gray-900/95 via-gray-900/75 to-brand-700/60"></div>
                <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                    <div class="absolute -top-16 -end-10 h-64 w-64 rounded-full bg-brand-500/30 blur-3xl"></div>
                    <div class="absolute -bottom-20 -start-10 h-72 w-72 rounded-full bg-brand-400/20 blur-3xl"></div>
                </div>

                <div class="relative flex items-center gap-2.5">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="{{ $appName }}" class="h-9 w-auto max-w-[160px] object-contain">
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur">
                            <x-panel-icon name="sparkles" class="h-5 w-5" />
                        </span>
                    @endif
                    <span class="text-lg font-semibold text-white">{{ $appName }}</span>
                    
                </div>

                <div class="relative">
                    <p class="max-w-sm text-2xl font-semibold leading-snug text-white sm:text-3xl">{{ $greeting }}</p>
                    @if ($subGreeting)
                        <p class="mt-2 max-w-sm text-sm text-white">{{ $subGreeting }}</p>
                    @endif
                </div>

                <span aria-hidden="true" class="relative block h-px"></span>
            </div>

            {{-- Form panel --}}
            <div class="flex flex-col justify-center p-8 sm:p-12">
                <div class="mb-8 flex items-center justify-center gap-2.5 lg:hidden">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="{{ $appName }}" class="h-9 w-auto max-w-[160px] object-contain">
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white">
                            <x-panel-icon name="sparkles" class="h-5 w-5" />
                        </span>
                    @endif
                    <span class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $appName }}</span>
                </div>

                <h1 class="text-center text-2xl font-semibold tracking-tight text-gray-900 lg:text-left dark:text-white">{{ $heading }}</h1>
                <p class="mt-1.5 text-center text-sm text-gray-500 lg:text-left dark:text-gray-400">{{ $subheading }}</p>

                @if ($errors->any())
                    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-error-500/20 bg-error-50 px-4 py-3 text-sm text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500">
                        <x-panel-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="ta-label">{{ __('ui.login.email') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-gray-400">
                                <x-panel-icon name="envelope" class="h-5 w-5" />
                            </span>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                   class="ta-input !ps-10 @error('email') !border-error-500 @enderror"
                                   placeholder="nama@perusahaan.com">
                        </div>
                        @error('email')
                            <p class="ta-help !text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="ta-label">{{ __('ui.login.password') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-gray-400">
                                <x-panel-icon name="lock-closed" class="h-5 w-5" />
                            </span>
                            <input type="password" id="password" name="password" required autocomplete="current-password"
                                   class="ta-input !ps-10 !pe-11" placeholder="••••••••" data-password-input
                                   @error('password') aria-invalid="true" @enderror>
                            <button type="button" data-password-toggle aria-pressed="false"
                                    aria-label="{{ __('ui.login.show_password') }}"
                                    class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200">
                                <span data-password-icon="show"><x-panel-icon name="eye" class="h-5 w-5" /></span>
                                <span data-password-icon="hide" class="hidden"><x-panel-icon name="eye-slash" class="h-5 w-5" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="ta-help !text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                        <input type="checkbox" name="remember" value="1"
                               class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900">
                        <span class="text-sm text-gray-600 dark:text-gray-300">{{ __('ui.login.remember') }}</span>
                    </label>

                    <button type="submit" class="ta-btn-primary w-full !py-3 text-base">
                        {{ __('ui.login.submit') }}
                    </button>
                </form>

                @if ($footer)
                    <p class="mt-6 text-center text-xs text-gray-400">{{ $footer }}</p>
                @else
                    <p class="mt-6 text-center text-xs text-gray-400">
                        Demo: <span class="font-medium text-gray-500 dark:text-gray-400">admin@example.com</span> / <span class="font-medium text-gray-500 dark:text-gray-400">password</span>
                    </p>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var wrapper = button.parentElement;
                    var input = wrapper.querySelector('[data-password-input]');

                    if (!input) {
                        return;
                    }

                    var reveal = input.type === 'password';
                    input.type = reveal ? 'text' : 'password';

                    button.querySelector('[data-password-icon="show"]').classList.toggle('hidden', reveal);
                    button.querySelector('[data-password-icon="hide"]').classList.toggle('hidden', !reveal);
                    button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                    button.setAttribute('aria-label', reveal ? @json(__('ui.login.hide_password')) : @json(__('ui.login.show_password')));
                });
            });
        });
    </script>
</body>
</html>
