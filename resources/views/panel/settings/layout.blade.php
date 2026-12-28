@extends('layouts.tailadmin')

@section('title', __('ui.settings.title'))
@section('subtitle', __('ui.settings.subtitle'))

@section('content')
    <form method="POST" action="{{ route('panel.settings.layout.update') }}" data-appearance-form class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- Skin --}}
                <div class="ta-card">
                    <div class="ta-card-header">
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.settings.skin') }}</h2>
                    </div>
                    <div class="grid grid-cols-3 gap-3 p-5 sm:grid-cols-6">
                        @foreach ($skins as $key => $skin)
                            <label class="cursor-pointer">
                                <input type="radio" name="skin" value="{{ $key }}" class="peer sr-only"
                                       @checked($appearance['skin'] === $key)>
                                <span class="flex flex-col items-center gap-2 rounded-xl border border-gray-200 p-3 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:ring-2 peer-checked:ring-brand-500/30 dark:border-gray-700 dark:hover:bg-white/5">
                                    <span class="h-7 w-7 rounded-full ring-1 ring-black/5" style="background-color: {{ $skin['color'] }}"></span>
                                    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ $skin['label'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Mode + Sidebar + Content width --}}
                <div class="ta-card">
                    <div class="ta-card-header">
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.settings.layout') }}</h2>
                    </div>
                    <div class="space-y-6 p-5">
                        <div>
                            <label class="ta-label">{{ __('ui.settings.mode') }}</label>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach ($modes as $mode)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="mode" value="{{ $mode }}" class="peer sr-only"
                                               @checked($appearance['mode'] === $mode)>
                                        <span class="block rounded-xl border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-400">
                                            {{ __('ui.topbar.'.$mode) }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="ta-label">{{ __('ui.settings.sidebar') }}</label>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ($sidebarStyles as $key => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="sidebar" value="{{ $key }}" class="peer sr-only"
                                               @checked($appearance['sidebar'] === $key)>
                                        <span class="block rounded-xl border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-400">
                                            {{ $key === 'collapsed' ? __('ui.settings.sidebar_collapsed') : __('ui.settings.sidebar_expanded') }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="ta-label">{{ __('ui.settings.content_width') }}</label>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ($contentWidths as $key => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="content_width" value="{{ $key }}" class="peer sr-only"
                                               @checked($appearance['content_width'] === $key)>
                                        <span class="block rounded-xl border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-400">
                                            {{ $key === 'boxed' ? __('ui.settings.width_boxed') : __('ui.settings.width_fluid') }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Font --}}
                <div class="ta-card">
                    <div class="ta-card-header">
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.settings.typography') }}</h2>
                    </div>
                    <div class="space-y-6 p-5">
                        <div>
                            <label class="ta-label">{{ __('ui.settings.font') }}</label>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($fonts as $key => $font)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="font" value="{{ $key }}" class="peer sr-only"
                                               @checked($appearance['font'] === $key)>
                                        <span class="block rounded-xl border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-400"
                                              style="font-family: {{ $font['stack'] ?? 'inherit' }}">
                                            {{ $font['label'] ?? $key }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="ta-label">{{ __('ui.settings.font_size') }}</label>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($fontSizes as $key => $size)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="font_size" value="{{ $key }}" class="peer sr-only"
                                               @checked($appearance['font_size'] === $key)>
                                        <span class="block rounded-xl border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-400">
                                            {{ $size['label'] ?? $key }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Preview + save --}}
            <div class="space-y-6 lg:col-span-1">
                <div class="ta-card lg:sticky lg:top-24">
                    <div class="ta-card-header">
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.settings.preview') }}</h2>
                    </div>
                    <div class="space-y-4 p-5">
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <p class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.settings.preview_title') }}</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('ui.settings.preview_text') }}</p>
                            <div class="mt-3 flex items-center gap-2">
                                <span class="ta-badge-brand">Aktif</span>
                                <span class="ta-badge-muted">Draft</span>
                            </div>
                            <button type="button" class="ta-btn-primary mt-4 !py-2 !text-xs">{{ __('ui.settings.preview_button') }}</button>
                        </div>

                        <p class="text-xs text-gray-400">{{ __('ui.settings.preview_hint') }}</p>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <a href="{{ route('panel.dashboard') }}" class="ta-btn-ghost">{{ __('ui.actions.cancel') }}</a>
                            <button type="submit" class="ta-btn-primary">
                                <x-panel-icon name="check" class="h-4 w-4" />
                                {{ __('ui.actions.save') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-appearance-form] input[type="radio"]').forEach((input) => {
        input.addEventListener('change', () => {
            const apply = window.__TA_apply;

            if (!apply) {
                return;
            }

            switch (input.name) {
                case 'skin': apply.skin(input.value); break;
                case 'mode': apply.mode(input.value); break;
                case 'font': apply.font(input.value); break;
                case 'font_size': apply.fontSize(input.value); break;
                case 'content_width': apply.contentWidth(input.value); break;
                case 'sidebar': apply.sidebar(input.value === 'collapsed'); break;
            }
        });
    });
</script>
@endpush
