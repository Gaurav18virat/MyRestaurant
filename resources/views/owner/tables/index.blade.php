@extends('layouts.owner')
@section('title', 'Tables & QR')

@section('content')
<x-page-header title="Tables & QR codes" subtitle="Family tables are booked whole by one group. Public tables are shared seat by seat, each person with their own bill.">
    @if ($tables->count())<a href="{{ route('owner.tables.print-all') }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-print"></i> Print all QR</a>@endif
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tableModal" data-mode="create"><i class="fa-solid fa-plus"></i> Add table</button>
</x-page-header>

<div class="d-flex flex-wrap gap-3 small mb-3">
    <span><span class="status-dot bg-success"></span>Available: <strong id="cAvailable">{{ $tables->where('status', 'available')->count() }}</strong></span>
    <span><span class="status-dot bg-warning"></span>Reserved: <strong id="cReserved">{{ $tables->where('status', 'reserved')->count() }}</strong></span>
    <span><span class="status-dot bg-danger"></span>Occupied: <strong id="cOccupied">{{ $tables->where('status', 'occupied')->count() }}</strong></span>
    <a href="{{ route('owner.reservations.index') }}" class="ms-auto fw-700">Reservation history →</a>
</div>

@if ($tables->isEmpty())
    <div class="card"><x-empty icon="fa-chair" title="No tables yet" text="Add your tables (e.g. Table 1 – 2 persons). A QR code is generated automatically.">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tableModal" data-mode="create">Add first table</button>
    </x-empty></div>
@else
    <div class="row g-3">
        @foreach ($tables as $t)
            @php $r = $t->activeReservation; @endphp
            <div class="col-sm-6 col-xl-4">
                <div class="table-tile {{ $t->status }}" data-table-id="{{ $t->id }}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small-xs text-muted fw-700 text-uppercase">Table</div>
                            <div class="num">{{ $t->table_number }}</div>
                            <div class="small fw-600">{{ $t->name }}</div>
                            <div class="small text-muted"><i class="fa-solid fa-user-group me-1"></i>{{ $t->capacity }} persons · {{ ucfirst($t->table_type) }}</div>
                            <span class="badge {{ $t->isShared() ? 'badge-soft-info' : 'badge-soft-primary' }} mt-1"><i class="fa-solid {{ \App\Models\RestaurantTable::SEATING[$t->seating]['icon'] }} me-1"></i>{{ $t->seatingLabel() }}</span>
                        </div>
                        <div class="text-end">
                            <span class="badge status-badge badge-soft-{{ ['available' => 'success', 'reserved' => 'warning', 'occupied' => 'danger'][$t->status] }}">{{ ucfirst($t->status) }}</span>
                            <div class="small-xs text-muted mt-1 res-info">
                                @if ($r){{ $r->customer_name ?: 'Guest' }} · {{ $r->reserved_at->diffForHumans() }}@if ($r->source === 'qr') · <i class="fa-solid fa-qrcode"></i>@endif @endif
                            </div>
                            @if ($t->isShared())
                                <div class="small fw-700 mt-1 seats-info"><i class="fa-solid fa-chair me-1 text-info"></i><span>{{ $t->seatsTaken() }}/{{ $t->capacity }}</span> seats taken</div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mt-3">
                        @foreach (['reserve' => ['Reserve', 'fa-bookmark', 'warning'], 'occupy' => ['Occupied', 'fa-utensils', 'danger'], 'release' => ['Release', 'fa-door-open', 'success'], 'available' => ['Available', 'fa-check', 'success']] as $act => [$lbl, $icon, $c])
                            <form method="POST" action="{{ route('owner.tables.action', $t) }}" class="flex-fill table-action" data-action="{{ $act }}">
                                @csrf <input type="hidden" name="action" value="{{ $act }}">
                                <button class="btn btn-light btn-sm w-100" title="{{ $lbl }}"><i class="fa-solid {{ $icon }} text-{{ $c }}"></i><span class="d-none d-md-inline">{{ $lbl }}</span></button>
                            </form>
                        @endforeach
                    </div>

                    <div class="d-flex gap-1 mt-2 pt-2 border-top">
                        <a href="{{ route('owner.tables.qr', $t) }}" class="btn btn-soft btn-sm flex-fill"><i class="fa-solid fa-qrcode"></i> QR</a>
                        <a href="{{ route('owner.tables.qr.png', [$t, 'download' => 1]) }}" class="btn btn-light btn-sm" title="Download PNG"><i class="fa-solid fa-download"></i></a>
                        <a href="{{ route('owner.tables.print', $t) }}" target="_blank" class="btn btn-light btn-sm" title="Print"><i class="fa-solid fa-print"></i></a>
                        <button class="btn btn-light btn-sm" title="Edit" data-bs-toggle="modal" data-bs-target="#tableModal" data-mode="edit"
                                data-action="{{ route('owner.tables.update', $t) }}" data-number="{{ $t->table_number }}" data-name="{{ $t->name }}" data-capacity="{{ $t->capacity }}" data-type="{{ $t->table_type }}" data-seating="{{ $t->seating }}"><i class="fa-solid fa-pen"></i></button>
                        <form method="POST" action="{{ route('owner.tables.destroy', $t) }}">@csrf @method('DELETE')
                            <button class="btn btn-light btn-sm text-danger" data-confirm="Delete {{ $t->label() }}? Its QR code will stop working." data-confirm-ok="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="modal fade" id="tableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" method="POST" action="{{ route('owner.tables.store') }}" id="tableForm">
            @csrf <input type="hidden" name="_method" value="POST" id="tableMethod">
            <div class="modal-header"><h5 class="modal-title" id="tableModalTitle">Add table</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-6"><label class="form-label">Table number</label><input name="table_number" class="form-control" required maxlength="20" pattern="[A-Za-z0-9\-]+" value="{{ old('table_number') }}"></div>
                <div class="col-6"><label class="form-label">Seating capacity</label><input type="number" name="capacity" class="form-control" required min="1" max="50" value="{{ old('capacity', 4) }}"></div>
                <div class="col-12"><label class="form-label">Table name <span class="text-muted fw-normal">(optional)</span></label><input name="name" class="form-control" maxlength="80" placeholder="e.g. Window side" value="{{ old('name') }}"></div>
                <div class="col-12"><label class="form-label">Booking type</label>
                    <div class="d-grid gap-2">
                        @foreach (\App\Models\RestaurantTable::SEATING as $k => $s)
                            <label class="btn btn-light text-start d-flex gap-2 align-items-start py-2">
                                <input type="radio" class="form-check-input mt-1" name="seating" value="{{ $k }}" {{ old('seating', 'family') === $k ? 'checked' : '' }}>
                                <span><span class="fw-700"><i class="fa-solid {{ $s['icon'] }} text-primary me-1"></i>{{ $s['label'] }}</span><br><span class="small text-muted">{{ $s['hint'] }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12"><label class="form-label">Table type</label>
                    <select name="table_type" class="form-select">@foreach (\App\Models\RestaurantTable::TYPES as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary w-100" id="tableSubmit">Add table</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const storeUrl = @json(route('owner.tables.store'));
    $('#tableModal').on('show.bs.modal', function (e) {
        const $t = $(e.relatedTarget || []), edit = $t.data('mode') === 'edit', $f = $('#tableForm');
        $('#tableModalTitle').text(edit ? 'Edit table' : 'Add table');
        $('#tableSubmit').text(edit ? 'Save changes' : 'Add table');
        $f.attr('action', edit ? $t.data('action') : storeUrl);
        $('#tableMethod').val(edit ? 'PUT' : 'POST');
        if (edit) {
            $f.find('[name=table_number]').val($t.data('number'));
            $f.find('[name=name]').val($t.data('name'));
            $f.find('[name=capacity]').val($t.data('capacity'));
            $f.find('[name=table_type]').val($t.data('type'));
            $f.find('[name=seating][value="' + ($t.data('seating') || 'family') + '"]').prop('checked', true);
        } else if ($t.length) { $f[0].reset(); }
    });
    @if ($errors->any()) bootstrap.Modal.getOrCreateInstance(document.getElementById('tableModal')).show(); @endif

    const colors = { available: 'success', reserved: 'warning', occupied: 'danger' };
    function paint(t) {
        const $tile = $('[data-table-id="' + t.id + '"]');
        const changed = !$tile.hasClass(t.status);
        $tile.removeClass('available reserved occupied').addClass(t.status);
        $tile.find('.status-badge').attr('class', 'badge status-badge badge-soft-' + colors[t.status]).text(t.status.charAt(0).toUpperCase() + t.status.slice(1));
        $tile.find('.res-info').text(t.status === 'available' || t.shared ? '' : (t.customer_name || 'Guest') + (t.since ? ' · ' + t.since : ''));
        if (t.shared) $tile.find('.seats-info span').text(t.seats_taken + '/' + t.capacity);
        if (changed) { $tile.addClass('flash'); setTimeout(() => $tile.removeClass('flash'), 2500); }
        return changed;
    }
    function counts() {
        $('#cAvailable').text($('.table-tile.available').length);
        $('#cReserved').text($('.table-tile.reserved').length);
        $('#cOccupied').text($('.table-tile.occupied').length);
    }

    // Status actions over AJAX (server still enforces locking & rules)
    $(document).on('submit', '.table-action', function (e) {
        e.preventDefault();
        const $b = $(this).find('button').addClass('is-loading');
        $.post(this.getAttribute('action'), $(this).serialize())
            .done(r => { paint(r.table); counts(); toast(r.message); })
            .fail(ajaxError)
            .always(() => $b.removeClass('is-loading'));
    });

    // Live polling — QR reservations show up without refreshing
    setInterval(() => $.getJSON(@json(route('owner.tables.status'))).done(r => {
        r.tables.forEach(t => { if (paint(t) && t.status === 'reserved' && t.source === 'qr') toast(t.label + ' reserved via QR' + (t.customer_name ? ' by ' + t.customer_name : ''), 'info'); });
        counts();
    }), 15000);
});
</script>
@endpush
