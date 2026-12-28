@extends('layouts.tailadmin')

@section('title', __('ui.branding.title'))
@section('subtitle', __('ui.branding.subtitle'))

@section('content')
    <div class="w-full">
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
                    <p class="text-xs text-gray-400">{{ __('ui.branding.subtitle') }}</p>
                </div>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <label for="app_name" class="ta-label">{{ __('ui.branding.app_name') }}</label>
                    <input type="text" id="app_name" name="app_name" value="{{ old('app_name', $setting->app_name) }}"
                           class="ta-input @error('app_name') !border-error-500 @enderror"
                           placeholder="{{ __('ui.app.name') }}">
                    <p class="ta-help">{{ __('ui.branding.app_name_hint') }}</p>
                    @error('app_name')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="greeting" class="ta-label">{{ __('ui.branding.greeting') }}</label>
                    <input type="text" id="greeting" name="greeting" value="{{ old('greeting', $setting->greeting) }}"
                           class="ta-input @error('greeting') !border-error-500 @enderror">
                    <p class="ta-help">{{ __('ui.branding.greeting_hint') }}</p>
                    @error('greeting')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="footer" class="ta-label">{{ __('ui.branding.footer') }}</label>
                    <input type="text" id="footer" name="footer" value="{{ old('footer', $setting->footer) }}"
                           class="ta-input @error('footer') !border-error-500 @enderror">
                    <p class="ta-help">{{ __('ui.branding.footer_hint') }}</p>
                    @error('footer')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    @foreach ([
                        'logo' => ['accept' => 'image/*', 'class' => 'h-12 w-auto max-w-[12rem] rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-700 dark:bg-gray-800'],
                        'favicon' => ['accept' => 'image/*,.ico', 'class' => 'h-12 w-12 rounded-lg border border-gray-200 bg-white object-contain p-1 dark:border-gray-700 dark:bg-gray-800'],
                        'background' => ['accept' => 'image/*', 'class' => 'h-16 w-full rounded-lg border border-gray-200 bg-white object-cover dark:border-gray-700 dark:bg-gray-800'],
                    ] as $field => $meta)
                        <div>
                            <label for="{{ $field }}" class="ta-label">{{ __('ui.branding.'.$field) }}</label>
                            @if ($setting->{$field})
                                <div class="mb-2">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($setting->{$field}) }}"
                                         alt="{{ __('ui.branding.'.$field) }}"
                                         class="{{ $meta['class'] }}">
                                </div>
                            @endif
                            <input type="file" id="{{ $field }}" name="{{ $field }}" accept="{{ $meta['accept'] }}"
                                   class="ta-input @error($field) !border-error-500 @enderror">
                            @error($field)
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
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
