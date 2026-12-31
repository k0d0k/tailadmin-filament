@extends('layouts.tailadmin')

@section('title', __('ui.generator.title'))
@section('subtitle', __('ui.generator.subtitle'))

@php($oldFields = old('fields', []))

@section('content')
    @if (session('error'))
        <div class="mb-5 flex items-start gap-2 rounded-xl border border-error-500/20 bg-error-50 px-4 py-3 text-sm text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-500">
            <x-panel-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('panel.generator.store') }}" class="mx-auto max-w-5xl space-y-6">
        @csrf

        <div class="ta-card">
            <div class="ta-card-header">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.generator.module') }}</h2>
                    <p class="text-xs text-gray-400">{{ __('ui.generator.module_hint') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="gen-model" class="ta-label">{{ __('ui.generator.model_name') }} <span class="text-error-500">*</span></label>
                    <input type="text" id="gen-model" name="model" value="{{ old('model') }}"
                           class="ta-input @error('model') !border-error-500 @enderror" placeholder="Product">
                    @error('model')
                        <p class="ta-help !text-error-500">{{ $message }}</p>
                    @else
                        <p class="ta-help">{{ __('ui.generator.model_hint') }}</p>
                    @enderror
                </div>

                <div>
                    <label for="gen-label" class="ta-label">{{ __('ui.generator.menu_label') }}</label>
                    <input type="text" id="gen-label" name="label" value="{{ old('label') }}" class="ta-input" placeholder="Produk">
                    <p class="ta-help">{{ __('ui.generator.menu_label_hint') }}</p>
                </div>

                <div>
                    <label for="gen-group" class="ta-label">{{ __('ui.generator.menu_group') }}</label>
                    <input type="text" id="gen-group" name="navigation_group" value="{{ old('navigation_group') }}" class="ta-input" placeholder="Master Data">
                    <p class="ta-help">{{ __('ui.generator.menu_group_hint') }}</p>
                </div>

                <div>
                    <label for="gen-description" class="ta-label">{{ __('ui.generator.description') }}</label>
                    <input type="text" id="gen-description" name="description" value="{{ old('description') }}" class="ta-input" placeholder="{{ __('ui.generator.description_placeholder') }}">
                </div>

                <div>
                    <label for="gen-database" class="ta-label">{{ __('ui.generator.database') }}</label>
                    <select id="gen-database" name="database" class="ta-select">
                        @foreach ($databases as $value => $label)
                            <option value="{{ $value }}" @selected(old('database', 'central') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="ta-help">{{ __('ui.generator.database_hint') }}</p>
                </div>

                <div>
                    <label for="gen-icon" class="ta-label">{{ __('ui.generator.icon') }}</label>
                    <div class="flex items-center gap-3" data-icon-picker>
                        <span data-icon-preview
                              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-white/5 dark:text-gray-200">
                            {!! \App\Support\Panel\IconLibrary::render(old('icon') ?: 'table-cells', 'h-6 w-6') !!}
                        </span>
                        <select id="gen-icon" name="icon" data-icon-select class="ta-select">
                            <option value="">{{ __('ui.actions.choose') }}</option>
                            @foreach ($icons as $value => $label)
                                <option value="{{ $value }}" @selected(old('icon') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <script type="application/json" data-icon-map>@json($iconMap)</script>
                    </div>
                </div>
            </div>
        </div>

        <div class="ta-card">
            <div class="ta-card-header">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ __('ui.generator.fields') }}</h2>
                    <p class="text-xs text-gray-400">{{ __('ui.generator.fields_hint') }}</p>
                </div>
                <button type="button" data-add-field class="ta-btn-ghost !py-2 !text-xs">
                    <x-panel-icon name="plus" class="h-4 w-4" />
                    {{ __('ui.generator.add_field') }}
                </button>
            </div>

            <div class="space-y-4 p-5" data-fields data-existing="{{ json_encode($oldFields) }}"></div>
            <script type="application/json" data-relation-map>@json($relations)</script>
        </div>

        <div class="flex items-center justify-end gap-3">
            <button type="submit" class="ta-btn-primary">
                <x-panel-icon name="sparkles" class="h-4 w-4" />
                {{ __('ui.generator.generate') }}
            </button>
        </div>
    </form>

    <template id="field-row-template">
        <div data-field-row class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="ta-label">{{ __('ui.generator.column_name') }} <span class="text-error-500">*</span></label>
                    <input type="text" name="fields[__IDX__][name]" class="ta-input" placeholder="product_name">
                </div>
                <div>
                    <label class="ta-label">{{ __('ui.generator.type') }}</label>
                    <select name="fields[__IDX__][type]" class="ta-select">
                        @foreach ($fieldTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="ta-label">{{ __('ui.generator.label') }}</label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <input type="text" name="fields[__IDX__][label][id]" class="ta-input" placeholder="{{ __('ui.generator.label_id') }}">
                        <input type="text" name="fields[__IDX__][label][en]" class="ta-input" placeholder="{{ __('ui.generator.label_en') }}">
                        <input type="text" name="fields[__IDX__][label][ar]" class="ta-input" placeholder="{{ __('ui.generator.label_ar') }}">
                    </div>
                </div>
                <div data-relation-cell class="hidden sm:col-span-2 lg:col-span-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="ta-label">{{ __('ui.generator.relation_table') }}</label>
                            <select name="fields[__IDX__][relation]" data-relation-select class="ta-select">
                                <option value="">{{ __('ui.generator.relation_none') }}</option>
                                @foreach ($relations as $relationKey => $relation)
                                    <option value="{{ $relationKey }}">{{ $relation['label'] }}</option>
                                @endforeach
                            </select>
                            <p class="ta-help">{{ __('ui.generator.relation_hint') }}</p>
                        </div>
                        <div>
                            <label class="ta-label">{{ __('ui.generator.display_field') }}</label>
                            <select name="fields[__IDX__][display_field]" data-display-select class="ta-select" disabled></select>
                            <p class="ta-help">{{ __('ui.generator.display_field_hint') }}</p>
                        </div>
                    </div>
                </div>
                <div data-options-cell class="hidden">
                    <label class="ta-label">{{ __('ui.generator.dropdown_options') }}</label>
                    <input type="text" name="fields[__IDX__][options]" class="ta-input" placeholder="draft, published">
                </div>
                <div>
                    <label class="ta-label">{{ __('ui.generator.default_value') }}</label>
                    <input type="text" name="fields[__IDX__][default]" class="ta-input">
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-5">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="hidden" name="fields[__IDX__][nullable]" value="0">
                    <input type="checkbox" name="fields[__IDX__][nullable]" value="1"
                           class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900">
                    Nullable
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="hidden" name="fields[__IDX__][in_form]" value="0">
                    <input type="checkbox" name="fields[__IDX__][in_form]" value="1" checked
                           class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900">
                    {{ __('ui.generator.in_form') }}
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="hidden" name="fields[__IDX__][in_table]" value="0">
                    <input type="checkbox" name="fields[__IDX__][in_table]" value="1" checked
                           class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900">
                    {{ __('ui.generator.in_table') }}
                </label>

                <button type="button" data-remove-field class="ta-btn-ghost ml-auto !py-2 !text-xs !text-error-600">
                    <x-panel-icon name="trash" class="h-4 w-4" />
                    {{ __('ui.generator.delete') }}
                </button>
            </div>
        </div>
    </template>
@endsection

@push('scripts')
<script>
    (function () {
        const container = document.querySelector('[data-fields]');
        const template = document.getElementById('field-row-template');
        const addButton = document.querySelector('[data-add-field]');
        if (!container || !template) return;

        let counter = 0;

        const relationMapEl = document.querySelector('[data-relation-map]');
        let relationMap = {};
        try { relationMap = JSON.parse(relationMapEl?.textContent || '{}') || {}; } catch (error) { relationMap = {}; }

        const syncRelation = (row) => {
            const typeSelect = row.querySelector('select[name$="[type]"]');
            const relationSelect = row.querySelector('[data-relation-select]');
            const displaySelect = row.querySelector('[data-display-select]');
            const relationCell = row.querySelector('[data-relation-cell]');
            const optionsCell = row.querySelector('[data-options-cell]');
            if (!typeSelect || !relationSelect || !displaySelect) return;

            const isTable = typeSelect.value === 'select_table';
            relationCell?.classList.toggle('hidden', !isTable);
            optionsCell?.classList.toggle('hidden', typeSelect.value !== 'select');

            if (!isTable) return;

            const target = relationMap[relationSelect.value] || null;
            const current = displaySelect.value;
            displaySelect.innerHTML = '';

            if (target && Array.isArray(target.fields)) {
                target.fields.forEach((field) => {
                    const option = document.createElement('option');
                    option.value = field.value;
                    option.textContent = field.label;
                    displaySelect.appendChild(option);
                });
            }

            displaySelect.disabled = !target;

            if (current && target) {
                displaySelect.value = current;
                if (displaySelect.selectedIndex === -1) displaySelect.selectedIndex = 0;
            }
        };

        const addRow = (data = {}) => {
            const holder = document.createElement('div');
            holder.innerHTML = template.innerHTML.replaceAll('__IDX__', String(counter++)).trim();
            const row = holder.firstElementChild;

            if (data.name) row.querySelector('[name$="[name]"]').value = data.name;
            if (data.options) row.querySelector('[name$="[options]"]').value = data.options;

            const labels = data.label && typeof data.label === 'object'
                ? data.label
                : (data.label ? { id: data.label, en: data.label, ar: data.label } : {});
            ['id', 'en', 'ar'].forEach((locale) => {
                const input = row.querySelector(`[name$="[label][${locale}]"]`);
                if (input && labels[locale]) input.value = labels[locale];
            });
            if (data.default) row.querySelector('[name$="[default]"]').value = data.default;

            if (data.type) {
                const select = row.querySelector('select[name$="[type]"]');
                if (select) select.value = data.type;
            }

            const relationSelect = row.querySelector('[data-relation-select]');
            const displaySelect = row.querySelector('[data-display-select]');
            const relationValue = data.relation && typeof data.relation === 'object' ? data.relation.name : data.relation;

            if (relationValue && relationSelect) relationSelect.value = relationValue;
            syncRelation(row);
            if (data.display_field && displaySelect) {
                displaySelect.value = data.display_field;
                if (displaySelect.selectedIndex === -1) displaySelect.selectedIndex = 0;
            }

            row.querySelector('select[name$="[type]"]')?.addEventListener('change', () => syncRelation(row));
            relationSelect?.addEventListener('change', () => syncRelation(row));

            row.querySelectorAll('input[type="checkbox"]').forEach((box) => {
                const key = box.name.match(/\[(\w+)\]$/)?.[1];
                if (key && key in data) {
                    box.checked = ['1', 'true', 1, true].includes(data[key]);
                }
            });

            row.querySelector('[data-remove-field]')?.addEventListener('click', () => {
                if (container.querySelectorAll('[data-field-row]').length > 1) {
                    row.remove();
                }
            });

            container.appendChild(row);
        };

        let existing = [];
        try { existing = JSON.parse(container.dataset.existing || '[]'); } catch (error) { existing = []; }
        if (!Array.isArray(existing) || existing.length === 0) existing = [{}];
        existing.forEach((field) => addRow(field));

        addButton?.addEventListener('click', () => addRow({}));
    })();
</script>
@endpush
