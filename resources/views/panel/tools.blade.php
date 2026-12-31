@extends('layouts.tailadmin')

@section('title', __('ui.tools.title'))
@section('subtitle', __('ui.tools.subtitle'))

@section('content')
    @php($hasTables = count($tables) > 0)

    <form method="GET" action="{{ route('panel.tools') }}" class="mx-auto max-w-3xl">
        <div class="ta-card">
            <div class="ta-card-header">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.tools.title') }}</h2>
                    <p class="text-xs text-gray-400">{{ __('ui.tools.hint') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="tools-connection" class="ta-label">{{ __('ui.tools.connection') }}</label>
                    <select id="tools-connection" name="connection" class="ta-select" onchange="this.form.submit()">
                        @foreach ($connections as $value => $label)
                            <option value="{{ $value }}" @selected($connection === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tools-table" class="ta-label">{{ __('ui.tools.table') }}</label>
                    <select id="tools-table" name="table" class="ta-select" @disabled(! $hasTables)>
                        @foreach ($tables as $name)
                            <option value="{{ $name }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @unless ($hasTables)
                        <p class="ta-help !text-warning-500">{{ __('ui.tools.no_tables') }}</p>
                    @endunless
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                <button type="submit" formaction="{{ route('panel.tools.export', ['type' => 'migration']) }}" class="ta-btn-ghost !py-2 !text-xs" @disabled(! $hasTables)>
                    <x-panel-icon name="table-cells" class="h-4 w-4" />
                    {{ __('ui.tools.export_migration') }}
                </button>
                <button type="submit" formaction="{{ route('panel.tools.export', ['type' => 'seeder']) }}" class="ta-btn-primary !py-2 !text-xs" @disabled(! $hasTables)>
                    <x-panel-icon name="arrow-down-tray" class="h-4 w-4" />
                    {{ __('ui.tools.export_seeder') }}
                </button>
            </div>
        </div>

        <p class="mt-3 flex items-center gap-2 text-xs text-gray-400">
            <x-panel-icon name="exclamation-triangle" class="h-4 w-4 shrink-0" />
            {{ __('ui.tools.warning') }}
        </p>
    </form>
@endsection
