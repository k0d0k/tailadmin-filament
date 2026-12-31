@php
    use App\Support\Acl;
    use App\Support\Panel\MenuAccess;

    $user = auth()->user();
    $permission = $permission ?? $resource;
    $canUpdate = $user !== null && (
        MenuAccess::allows($user, $resource, 'update')
        || $user->checkPermissionTo(Acl::name('update', $permission))
    );
    $canDelete = $user !== null && (
        MenuAccess::allows($user, $resource, 'delete')
        || $user->checkPermissionTo(Acl::name('delete', $permission))
    );
@endphp

<div class="flex items-center justify-end gap-1.5">
    @if ($canUpdate)
        <a href="{{ route('panel.edit', [$resource, $slug]) }}" class="ta-icon-btn" title="{{ __('ui.actions.edit') }}">
            <x-panel-icon name="pencil" class="h-4 w-4" />
        </a>
    @endif

    @if ($canDelete)
        <button type="button"
                data-delete-url="{{ route('panel.destroy', [$resource, $slug]) }}"
                data-confirm="{{ __('ui.index.confirm_delete_detail') }}"
                class="ta-icon-btn hover:!border-error-500/40 hover:!text-error-500"
                title="{{ __('ui.actions.delete') }}">
            <x-panel-icon name="trash" class="h-4 w-4" />
        </button>
    @endif
</div>
