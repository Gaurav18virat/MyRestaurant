@extends('layouts.owner')
@section('title', 'Orders')

@section('content')
<x-page-header title="Table orders" subtitle="Orders placed by customers from the table QR. New orders ring until you accept them.">
    <div class="form-check form-switch d-flex align-items-center gap-2 m-0 bg-white rounded-3 px-3 py-2 border">
        <input class="form-check-input m-0" type="checkbox" role="switch" id="acceptToggle" {{ $accepting ? 'checked' : '' }}>
        <label class="form-check-label small fw-700" for="acceptToggle">Accept table orders</label>
    </div>
</x-page-header>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><x-stat-card label="Active now" :value="$counts['active']" icon="fa-fire-burner" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Completed today" :value="$counts['completed']" icon="fa-circle-check" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Order sales today" :value="money($todayTotal, false)" icon="fa-indian-rupee-sign" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Cancelled today" :value="$counts['cancelled']" icon="fa-ban" /></div>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="seg">
        @foreach ($tabs as $k => $label)
            <a href="{{ route('owner.orders.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'active' : '' }}">{{ $label }} <span class="text-muted small" data-tab-count="{{ $k }}">{{ $counts[$k] }}</span></a>
        @endforeach
    </div>
    <span class="small text-muted ms-auto" id="liveNote"><span class="status-dot bg-success"></span>Live · updates every few seconds</span>
</div>

<div id="board">@include('owner.orders._board')</div>

{{-- Complete & bill --}}
<div class="modal fade" id="completeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" id="completeForm" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Bill <span data-f="number"></span> · <span data-f="total"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">How did the customer pay?</label>
                <div class="d-grid gap-2">
                    @foreach (\App\Models\Order::PAYMENT_METHODS as $k => $label)
                        <label class="btn btn-light text-start d-flex align-items-center gap-2 py-2">
                            <input type="radio" class="form-check-input m-0" name="payment_method" value="{{ $k }}" {{ $k === 'cash' ? 'checked' : '' }}>
                            <i class="fa-solid {{ ['cash' => 'fa-money-bill-wave text-success', 'digital' => 'fa-mobile-screen text-info', 'khata' => 'fa-book text-warning'][$k] }}"></i> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div id="khataFields" class="row g-2 mt-2" hidden>
                    <div class="col-6"><label class="form-label small">Customer name</label><input name="khata_name" class="form-control" maxlength="120"></div>
                    <div class="col-6"><label class="form-label small">Mobile</label><input name="khata_mobile" class="form-control" inputmode="numeric" maxlength="13" placeholder="10-digit"></div>
                    <div class="col-12 form-hint">The bill is added to this customer's Khata as credit (not counted as received). Existing customers are found by mobile number.</div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-success w-100 btn-lg"><i class="fa-solid fa-check"></i> Complete order</button></div>
        </form>
    </div>
</div>

{{-- Cancel --}}
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" id="cancelForm" method="POST">
            @csrf <input type="hidden" name="action" value="cancel">
            <div class="modal-header"><h5 class="modal-title">Cancel order <span data-f="number"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">Reason <span class="text-muted fw-normal">(shown to the customer)</span></label>
                <input name="reason" class="form-control" required maxlength="255" list="cancelReasons" placeholder="e.g. Item not available">
                <datalist id="cancelReasons"><option value="Items not available"><option value="Kitchen closed"><option value="Customer left"><option value="Duplicate order"></datalist>
            </div>
            <div class="modal-footer"><button class="btn btn-danger w-100">Cancel order</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const boardUrl = @json(route('owner.orders.board', ['tab' => $tab]));
    let sig = null, loading = false;

    function refresh() {
        if (loading) return;
        loading = true;
        $.ajax({ url: boardUrl, dataType: 'html', global: false, headers: { Accept: 'text/html' } })
            .done(html => $('#board').html(html))
            .always(() => loading = false);
    }

    // The global poller (owner layout) tells us when anything changed.
    $(document).on('mr:orders', function (e, r) {
        $('[data-tab-count="active"]').text(r.active);
        if (sig !== null && r.sig !== sig) refresh();
        sig = r.sig;
    });

    $(document).on('submit', '.order-act', function (e) {
        e.preventDefault();
        const $b = $(this).find('button').addClass('is-loading').prop('disabled', true);
        $.post(this.getAttribute('action'), $(this).serialize())
            .done(r => { toast(r.message); refresh(); window.MRAlerts && MRAlerts.poll(); })
            .fail(xhr => { ajaxError(xhr); $b.removeClass('is-loading').prop('disabled', false); });
    });

    $('#completeModal').on('show.bs.modal', function (e) {
        const d = $(e.relatedTarget).data(), $f = $('#completeForm');
        $f.attr('action', d.url)[0].reset();
        $f.find('[data-f=number]').text(d.number); $f.find('[data-f=total]').text(d.total);
        $f.find('[name=khata_name]').val(d.name || '');
        $('#khataFields').prop('hidden', true);
    });
    $('#completeForm').on('change', '[name=payment_method]', function () {
        const k = this.value === 'khata';
        $('#khataFields').prop('hidden', !k).find('[name=khata_mobile]').prop('required', k);
    });
    $('#cancelModal').on('show.bs.modal', function (e) {
        const d = $(e.relatedTarget).data(), $f = $('#cancelForm');
        $f.attr('action', d.url)[0].reset();
        $f.find('[data-f=number]').text(d.number);
    });
    $('#completeForm, #cancelForm').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this), $b = $f.find('.modal-footer button').addClass('is-loading').prop('disabled', true);
        $.post(this.getAttribute('action'), $f.serialize())
            .done(r => {
                bootstrap.Modal.getInstance($f.closest('.modal')[0]).hide();
                toast(r.message);
                if (r.bill_url) window.open(r.bill_url, '_blank');
                refresh(); window.MRAlerts && MRAlerts.poll();
            })
            .fail(ajaxError)
            .always(() => $b.removeClass('is-loading').prop('disabled', false));
    });

    $('#acceptToggle').on('change', function () {
        const $i = $(this).prop('disabled', true);
        $.ajax({ url: @json(route('owner.orders.settings')), method: 'POST', data: { _method: 'PUT', accepts_qr_orders: $i.prop('checked') ? 1 : 0 } })
            .done(r => toast(r.message, r.state ? 'success' : 'info'))
            .fail(xhr => { $i.prop('checked', !$i.prop('checked')); ajaxError(xhr); })
            .always(() => $i.prop('disabled', false));
    });
});
</script>
@endpush
