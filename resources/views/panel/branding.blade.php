@extends('layouts.tailadmin')

@section('title', __('ui.branding.title'))
@section('subtitle', __('ui.branding.subtitle'))

@section('content')
    <div class="mx-auto max-w-2xl">
        @if (session('status'))
            <div class="mb-5 rounded-xl border border-success-500/20 bg-success-50 px-4 py-3 text-sm text-success-600 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-500">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('panel.branding.update') }}" enctype="multipart/form-data" class="ta-card">
            @csrf
            @method('PUT')

            <div class="ta-card-header">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.branding.heading') }}</h2>
                    <p class="text-xs text-gray-400">{{ $principal->name }}</p>
                </div>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <label for="domain" class="ta-label">{{ __('ui.branding.domain') }}</label>
                    <input type="text" id="domain" name="domain" value="{{ old('domain', $principal->domain) }}"
                           class="ta-input @error('domain') !border-error-500 @enderror"
                           placeholder="sekolah-a.app.test">
                    <p class="ta-help">{{ __('ui.branding.domain_hint') }}</p>
                    @error('domain')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="login_greeting" class="ta-label">{{ __('ui.branding.greeting') }}</label>
                    <input type="text" id="login_greeting" name="login_greeting" value="{{ old('login_greeting', $principal->login_greeting) }}"
                           class="ta-input @error('login_greeting') !border-error-500 @enderror">
                    <p class="ta-help">{{ __('ui.branding.greeting_hint') }}</p>
                    @error('login_greeting')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="login_footer" class="ta-label">{{ __('ui.branding.footer') }}</label>
                    <input type="text" id="login_footer" name="login_footer" value="{{ old('login_footer', $principal->login_footer) }}"
                           class="ta-input @error('login_footer') !border-error-500 @enderror">
                    <p class="ta-help">{{ __('ui.branding.footer_hint') }}</p>
                    @error('login_footer')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="login_logo" class="ta-label">{{ __('ui.branding.logo') }}</label>
                        @if ($principal->login_logo)
                            <div class="mb-2">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($principal->login_logo) }}"
                                     alt="{{ __('ui.branding.logo') }}"
                                     class="h-12 w-auto max-w-[12rem] rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-700 dark:bg-gray-800">
                            </div>
                        @endif
                        <input type="file" id="login_logo" name="login_logo" accept="image/*"
                               class="ta-input @error('login_logo') !border-error-500 @enderror">
                        @error('login_logo')
                            <p class="ta-help !text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="login_favicon" class="ta-label">{{ __('ui.branding.favicon') }}</label>
                        @if ($principal->login_favicon)
                            <div class="mb-2">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($principal->login_favicon) }}"
                                     alt="{{ __('ui.branding.favicon') }}"
                                     class="h-12 w-12 rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-700 dark:bg-gray-800">
                            </div>
                        @endif
                        <input type="file" id="login_favicon" name="login_favicon" accept="image/*,.ico"
                               class="ta-input @error('login_favicon') !border-error-500 @enderror">
                        @error('login_favicon')
                            <p class="ta-help !text-error-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                <button type="submit" class="ta-btn-primary">
                    <x-panel-icon name="check" class="h-4 w-4" />
                    {{ __('ui.branding.submit') }}
                </button>
            </div>
        </form>
    </div>
@endsection
