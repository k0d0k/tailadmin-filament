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
                    <p class="ta-label">{{ __('ui.branding.texts') }}</p>
                    <div class="flex flex-wrap gap-2" role="tablist">
                        @foreach ($locales as $code => $meta)
                            <button type="button" role="tab" data-locale-tab="{{ $code }}"
                                    data-active="{{ $loop->first ? 'true' : 'false' }}"
                                    class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-200 data-[active=true]:bg-brand-500 data-[active=true]:text-white dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                                {{ $meta['native'] ?? strtoupper($code) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach ($locales as $code => $meta)
                    @php($translation = $translations->get($code))
                    <div data-locale-panel="{{ $code }}" class="{{ $loop->first ? 'space-y-5' : 'hidden space-y-5' }}">
                        <div>
                            <label for="{{ $code }}-app_name" class="ta-label">{{ __('ui.branding.app_name') }}</label>
                            <input type="text" id="{{ $code }}-app_name" name="translations[{{ $code }}][app_name]"
                                   value="{{ old("translations.{$code}.app_name", $translation?->app_name) }}"
                                   class="ta-input @error("translations.{$code}.app_name") !border-error-500 @enderror"
                                   placeholder="{{ __('ui.app.name') }}">
                            <p class="ta-help">{{ __('ui.branding.app_name_hint') }}</p>
                            @error("translations.{$code}.app_name")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $code }}-heading" class="ta-label">{{ __('ui.branding.login_heading') }}</label>
                            <input type="text" id="{{ $code }}-heading" name="translations[{{ $code }}][heading]"
                                   value="{{ old("translations.{$code}.heading", $translation?->heading) }}"
                                   class="ta-input @error("translations.{$code}.heading") !border-error-500 @enderror">
                            <p class="ta-help">{{ __('ui.branding.login_heading_hint') }}</p>
                            @error("translations.{$code}.heading")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $code }}-subheading" class="ta-label">{{ __('ui.branding.login_subheading') }}</label>
                            <input type="text" id="{{ $code }}-subheading" name="translations[{{ $code }}][subheading]"
                                   value="{{ old("translations.{$code}.subheading", $translation?->subheading) }}"
                                   class="ta-input @error("translations.{$code}.subheading") !border-error-500 @enderror">
                            <p class="ta-help">{{ __('ui.branding.login_subheading_hint') }}</p>
                            @error("translations.{$code}.subheading")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $code }}-greeting" class="ta-label">{{ __('ui.branding.greeting') }}</label>
                            <input type="text" id="{{ $code }}-greeting" name="translations[{{ $code }}][greeting]"
                                   value="{{ old("translations.{$code}.greeting", $translation?->greeting) }}"
                                   class="ta-input @error("translations.{$code}.greeting") !border-error-500 @enderror">
                            <p class="ta-help">{{ __('ui.branding.greeting_hint') }}</p>
                            @error("translations.{$code}.greeting")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $code }}-sub_greeting" class="ta-label">{{ __('ui.branding.sub_greeting') }}</label>
                            <input type="text" id="{{ $code }}-sub_greeting" name="translations[{{ $code }}][sub_greeting]"
                                   value="{{ old("translations.{$code}.sub_greeting", $translation?->sub_greeting) }}"
                                   class="ta-input @error("translations.{$code}.sub_greeting") !border-error-500 @enderror">
                            <p class="ta-help">{{ __('ui.branding.sub_greeting_hint') }}</p>
                            @error("translations.{$code}.sub_greeting")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="{{ $code }}-footer" class="ta-label">{{ __('ui.branding.footer') }}</label>
                            <input type="text" id="{{ $code }}-footer" name="translations[{{ $code }}][footer]"
                                   value="{{ old("translations.{$code}.footer", $translation?->footer) }}"
                                   class="ta-input @error("translations.{$code}.footer") !border-error-500 @enderror">
                            <p class="ta-help">{{ __('ui.branding.footer_hint') }}</p>
                            @error("translations.{$code}.footer")
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endforeach

                <div class="border-t border-gray-100 pt-5 dark:border-gray-800">
                    <p class="ta-label">{{ __('ui.branding.images') }}</p>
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

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var tabs = document.querySelectorAll('[data-locale-tab]');
            var panels = document.querySelectorAll('[data-locale-panel]');

            function activate(locale) {
                tabs.forEach(function (tab) {
                    tab.dataset.active = tab.dataset.localeTab === locale ? 'true' : 'false';
                });

                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.localePanel !== locale);
                });
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    activate(tab.dataset.localeTab);
                });
            });
        });
    </script>
@endpush
