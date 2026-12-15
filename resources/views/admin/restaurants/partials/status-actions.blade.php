@php
    $actions = [];
    if ($r->status !== 'approved') $actions['approve'] = ['Approve', 'fa-check', 'text-success', 'Approve '.$r->name.'? It will appear on the public website.'];
    if ($r->status === 'approved' && $r->is_active) $actions['deactivate'] = ['Deactivate', 'fa-ban', 'text-warning', 'Deactivate '.$r->name.'? It will be hidden from customers immediately.'];
    if ($r->status === 'approved' && ! $r->is_active) $actions['activate'] = ['Activate', 'fa-power-off', 'text-success', 'Re-activate '.$r->name.'?'];
    if ($r->status === 'approved') $actions['feature'] = [$r->is_featured ? 'Unfeature' : 'Feature', 'fa-crown', 'text-warning', null];
@endphp
@foreach ($actions as $act => [$label, $icon, $cls, $confirm])
    @if (! empty($asDropdown))<li>@endif
    <form method="POST" action="{{ route('admin.restaurants.status', $r) }}" class="{{ empty($asDropdown) ? 'd-inline' : '' }}">
        @csrf <input type="hidden" name="action" value="{{ $act }}">
        <button class="{{ empty($asDropdown) ? 'btn btn-light' : 'dropdown-item' }}" @if ($confirm) data-confirm="{{ $confirm }}" data-confirm-ok="{{ $label }}" data-confirm-style="{{ $act === 'deactivate' ? 'danger' : 'primary' }}" @endif>
            <i class="fa-solid {{ $icon }} {{ $cls }} me-2"></i>{{ $label }}
        </button>
    </form>
    @if (! empty($asDropdown))</li>@endif
@endforeach
@if ($r->status !== 'rejected')
    @if (! empty($asDropdown))<li>@endif
    <button type="button" class="{{ empty($asDropdown) ? 'btn btn-light' : 'dropdown-item' }}" data-bs-toggle="modal" data-bs-target="#rejectModal" data-action="{{ route('admin.restaurants.status', $r) }}" data-name="{{ $r->name }}"><i class="fa-solid fa-xmark text-danger me-2"></i>Reject</button>
    @if (! empty($asDropdown))</li>@endif
@endif
@if (! empty($asDropdown))<li><hr class="dropdown-divider"></li><li>@endif
<form method="POST" action="{{ route('admin.restaurants.destroy', $r) }}" class="{{ empty($asDropdown) ? 'd-inline' : '' }}">
    @csrf @method('DELETE')
    <button class="{{ empty($asDropdown) ? 'btn btn-light text-danger' : 'dropdown-item text-danger' }}" data-confirm="Delete {{ $r->name }}? The restaurant is removed from the platform and the owner account is disabled." data-confirm-ok="Delete"><i class="fa-solid fa-trash me-2"></i>Delete</button>
</form>
@if (! empty($asDropdown))</li>@endif
