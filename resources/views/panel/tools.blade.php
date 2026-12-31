@extends('layouts.tailadmin')

@section('title', __('ui.tools.title'))
@section('subtitle', __('ui.tools.subtitle'))

@section('content')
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
                    <select id="tools-connection" name="connection" data-tools-connection class="ta-select">
                        @foreach ($connections as $value => $label)
                            <option value="{{ $value }}" @selected($connection === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tools-table" class="ta-label">{{ __('ui.tools.table') }}</label>
                    <select id="tools-table" name="table" data-tools-table class="ta-select"></select>
                    <p class="ta-help hidden !text-warning-500" data-tools-empty>{{ __('ui.tools.no_tables') }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                <button type="submit" formaction="{{ route('panel.tools.export', ['type' => 'migration']) }}" class="ta-btn-ghost !py-2 !text-xs" data-tools-submit>
                    <x-panel-icon name="table-cells" class="h-4 w-4" />
                    {{ __('ui.tools.export_migration') }}
                </button>
                <button type="submit" formaction="{{ route('panel.tools.export', ['type' => 'seeder']) }}" class="ta-btn-primary !py-2 !text-xs" data-tools-submit>
                    <x-panel-icon name="arrow-down-tray" class="h-4 w-4" />
                    {{ __('ui.tools.export_seeder') }}
                </button>
            </div>
        </div>

        <p class="mt-3 flex items-center gap-2 text-xs text-gray-400">
            <x-panel-icon name="exclamation-triangle" class="h-4 w-4 shrink-0" />
            {{ __('ui.tools.warning') }}
        </p>

        <script type="application/json" data-tools-tables>@json($tables)</script>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const connectionSelect = document.querySelector('[data-tools-connection]');
        const tableSelect = document.querySelector('[data-tools-table]');
        const emptyHint = document.querySelector('[data-tools-empty]');
        const buttons = document.querySelectorAll('[data-tools-submit]');
        const mapElement = document.querySelector('[data-tools-tables]');
        if (!connectionSelect || !tableSelect) return;

        let tables = {};
        try { tables = JSON.parse(mapElement?.textContent || '{}') || {}; } catch (error) { tables = {}; }

        const renderTables = () => {
            const list = tables[connectionSelect.value] || [];
            tableSelect.innerHTML = '';

            list.forEach((name) => {
                const option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                tableSelect.appendChild(option);
            });

            const empty = list.length === 0;
            tableSelect.disabled = empty;
            emptyHint?.classList.toggle('hidden', !empty);

            buttons.forEach((button) => {
                button.disabled = empty;
                button.classList.toggle('opacity-50', empty);
                button.classList.toggle('pointer-events-none', empty);
            });
        };

        connectionSelect.addEventListener('change', renderTables);
        renderTables();
    })();
</script>
@endpush
