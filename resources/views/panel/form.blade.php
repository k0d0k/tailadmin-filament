@extends('layouts.tailadmin')

@section('title', __($record ? 'ui.form.edit' : 'ui.form.add', ['name' => $singular]))
@section('subtitle', $definition['description'])

@section('content')
    <form method="POST"
          action="{{ $record ? route('panel.update', [$resourceKey, $record->slug]) : route('panel.store', $resourceKey) }}"
          enctype="multipart/form-data"
          class="w-full  space-y-6">
        @csrf
        @if ($record)
            @method('PUT')
        @endif

        <div class="ta-card">
            <div class="ta-card-header">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">
                        {{ __($record ? 'ui.form.edit' : 'ui.form.add', ['name' => $singular]) }}
                    </h2>
                    <p class="text-xs text-gray-400">{{ __('ui.form.complete') }}</p>
                </div>
                <a href="{{ route('panel.index', $resourceKey) }}" class="ta-btn-ghost !py-2 !text-xs">
                    <x-panel-icon name="x-mark" class="h-4 w-4" />
                    {{ __('ui.actions.cancel') }}
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                @foreach ($fields as $field)
                    @php($full = ($field['col'] ?? 'half') === 'full')
                    @php($translatable = ! empty($field['translatable']))

                    <div class="{{ $full ? 'md:col-span-2' : '' }}" @if ($translatable) data-locale-group @endif>
                        @if ($translatable)
                            @php($translations = is_array($field['value'] ?? null) ? $field['value'] : [])
                            <label for="field-{{ $field['name'] }}-{{ array_key_first($locales) }}" class="ta-label">
                                {{ $field['label'] }}
                                @if ($field['required'])
                                    <span class="text-error-500">*</span>
                                @endif
                            </label>

                            <div class="mb-2.5 flex flex-wrap gap-2" role="tablist">
                                @foreach ($locales as $code => $meta)
                                    <button type="button" role="tab" data-locale-tab="{{ $code }}"
                                            data-active="{{ $loop->first ? 'true' : 'false' }}"
                                            class="rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-200 data-[active=true]:bg-brand-500 data-[active=true]:text-white dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                                        {{ $meta['native'] ?? strtoupper($code) }}
                                    </button>
                                @endforeach
                            </div>

                            @foreach ($locales as $code => $meta)
                                <div data-locale-panel="{{ $code }}" class="{{ $loop->first ? '' : 'hidden' }}">
                                    @if ($field['type'] === 'textarea')
                                        <textarea id="field-{{ $field['name'] }}-{{ $code }}"
                                                  name="{{ $field['name'] }}[{{ $code }}]"
                                                  rows="4" dir="{{ $meta['dir'] ?? 'ltr' }}"
                                                  class="ta-textarea @error($field['name'].'.'.$code) !border-error-500 @enderror">{{ $translations[$code] ?? '' }}</textarea>
                                    @else
                                        <input type="text" id="field-{{ $field['name'] }}-{{ $code }}"
                                               name="{{ $field['name'] }}[{{ $code }}]"
                                               value="{{ $translations[$code] ?? '' }}"
                                               dir="{{ $meta['dir'] ?? 'ltr' }}"
                                               class="ta-input @error($field['name'].'.'.$code) !border-error-500 @enderror">
                                    @endif

                                    @error($field['name'].'.'.$code)
                                        <p class="ta-help !text-error-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach

                            @if (! empty($field['help']))
                                <p class="ta-help">{{ $field['help'] }}</p>
                            @endif
                        @else
                            <label for="field-{{ $field['name'] }}" class="ta-label">
                                {{ $field['label'] }}
                                @if ($field['required'])
                                    <span class="text-error-500">*</span>
                                @endif
                            </label>

                            @if ($field['type'] === 'toggle')
                                <input type="hidden" name="{{ $field['name'] }}" value="0">
                                <label class="inline-flex cursor-pointer items-center gap-3">
                                    <input type="checkbox" id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" value="1"
                                           class="h-5 w-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900"
                                           @checked((bool) $field['value'])>
                                    <span class="text-sm text-gray-600 dark:text-gray-300">{{ $field['help'] ?? __('ui.fields.active') }}</span>
                                </label>

                            @elseif ($field['type'] === 'select')
                                <select id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" class="ta-select"
                                        @if (! empty($field['depends_on'])) data-depends-on="{{ $field['depends_on'] }}" @endif>
                                    <option value="">{{ __('ui.actions.choose') }}</option>
                                    @foreach ($field['options'] as $value => $label)
                                        <option value="{{ $value }}"
                                                @if (! empty($field['option_parents'])) data-parent="{{ $field['option_parents'][$value] ?? '' }}" @endif
                                                @selected((string) $field['value'] === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>

                                @if (! empty($field['related']))
                                    <div data-related-list
                                         data-related-label="{{ $field['related_label'] ?? '' }}"
                                         class="mt-2 hidden rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-white/5"></div>
                                    <script type="application/json" data-related-map>@json($field['related'])</script>
                                @endif

                            @elseif ($field['type'] === 'multiselect')
                                @php($selected = array_map('strval', (array) ($field['value'] ?? [])))
                                <div class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    @foreach ($field['options'] as $value => $label)
                                        <label class="flex items-center gap-2.5 rounded-md px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-white/5">
                                            <input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $value }}"
                                                   class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-900"
                                                   @checked(in_array((string) $value, $selected, true))>
                                            <span class="text-sm text-gray-600 dark:text-gray-300">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>

                            @elseif ($field['type'] === 'icon')
                                @php($iconMap = $iconMap ?? \App\Support\Panel\IconLibrary::map())
                                <div class="flex items-center gap-3" data-icon-picker>
                                    <span data-icon-preview
                                          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-white/5 dark:text-gray-200">
                                        {!! \App\Support\Panel\IconLibrary::render($field['value'] ?: 'bars-3', 'h-6 w-6') !!}
                                    </span>
                                    <select id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" data-icon-select class="ta-select">
                                        <option value="">{{ __('ui.actions.choose') }}</option>
                                        @foreach ($field['options'] as $value => $label)
                                            <option value="{{ $value }}" @selected((string) $field['value'] === (string) $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <script type="application/json" data-icon-map>@json($iconMap)</script>
                                </div>

                            @elseif ($field['type'] === 'textarea')
                                <textarea id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" rows="4"
                                          class="ta-textarea @error($field['name']) !border-error-500 @enderror">{{ $field['value'] }}</textarea>

                            @elseif ($field['type'] === 'image')
                                <div class="flex items-center gap-4">
                                    <img src="{{ filled($field['value']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($field['value']) : '' }}"
                                         alt="{{ $field['label'] }}"
                                         class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-gray-200 dark:ring-gray-700 {{ filled($field['value']) ? '' : 'hidden' }}"
                                         data-image-preview>
                                    <input type="file" id="field-{{ $field['name'] }}" name="{{ $field['name'] }}" accept="image/*"
                                           class="ta-input !py-2 @error($field['name']) !border-error-500 @enderror"
                                           data-image-input>
                                </div>

                            @else
                                <input type="{{ $field['type'] === 'password' ? 'password' : $field['type'] }}"
                                       id="field-{{ $field['name'] }}"
                                       name="{{ $field['name'] }}"
                                       value="{{ $field['type'] === 'password' ? '' : $field['value'] }}"
                                       @if ($field['type'] === 'password') autocomplete="new-password" @endif
                                       class="ta-input @error($field['name']) !border-error-500 @enderror">
                            @endif

                            @error($field['name'])
                                <p class="ta-help !text-error-500">{{ $message }}</p>
                            @enderror

                            @if (! empty($field['help']) && $field['type'] !== 'toggle')
                                <p class="ta-help">{{ $field['help'] }}</p>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                <a href="{{ route('panel.index', $resourceKey) }}" class="ta-btn-ghost">{{ __('ui.actions.cancel') }}</a>
                <button type="submit" class="ta-btn-primary">
                    <x-panel-icon name="plus" class="h-4 w-4 rotate-45" />
                    {{ __('ui.actions.save') }}
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('script[data-related-map]').forEach((node) => {
        const wrapper = node.parentElement;
        const select = wrapper?.querySelector('select');
        const target = wrapper?.querySelector('[data-related-list]');

        if (!select || !target) {
            return;
        }

        let map = {};
        try {
            map = JSON.parse(node.textContent || '{}') || {};
        } catch (error) {
            map = {};
        }

        const render = () => {
            const items = map[select.value] || [];
            target.innerHTML = '';

            if (!select.value || !items.length) {
                target.classList.add('hidden');
                return;
            }

            if (target.dataset.relatedLabel) {
                const heading = document.createElement('p');
                heading.className = 'mb-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400';
                heading.textContent = target.dataset.relatedLabel;
                target.appendChild(heading);
            }

            const list = document.createElement('ul');
            list.className = 'list-disc space-y-0.5 pl-4 text-sm text-gray-600 dark:text-gray-300';
            items.forEach((item) => {
                const entry = document.createElement('li');
                entry.textContent = item;
                list.appendChild(entry);
            });
            target.appendChild(list);
            target.classList.remove('hidden');
        };

        select.addEventListener('change', render);
        render();
    });

    document.querySelectorAll('select[data-depends-on]').forEach((select) => {
        const parent = document.getElementById('field-' + select.dataset.dependsOn);

        if (!parent) {
            return;
        }

        const options = Array.from(select.querySelectorAll('option[data-parent]'));

        const apply = () => {
            const value = parent.value;

            options.forEach((option) => {
                const matches = option.dataset.parent === value;
                option.hidden = !matches;
                option.disabled = !matches;
            });

            if (select.selectedOptions[0]?.disabled) {
                select.value = '';
            }
        };

        parent.addEventListener('change', apply);
        apply();
    });

    document.querySelectorAll('[data-image-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const preview = input.closest('div')?.querySelector('[data-image-preview]');
            const file = input.files?.[0];

            if (!preview || !file) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        });
    });
</script>
@endpush
