@extends('layouts.owner')
@section('title', 'Khata · '.$account->customer->name)

@section('content')
<x-page-header :title="$account->customer->name" :subtitle="$account->customer->mobile.' · Khata since '.$account->created_at->format('d M Y')">
    <a href="{{ route('owner.khata.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i></a>
    <a href="{{ route('owner.khata.ledger', [$account] + request()->only('from', 'to')) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> Ledger PDF</a>
</x-page-header>

<div class="row g-3 mb-3">
    <div class="col-4"><x-stat-card icon="fa-receipt" label="Total purchases" :value="money($account->total_purchases, false)" color="blue" /></div>
    <div class="col-4"><x-stat-card icon="fa-hand-holding-dollar" label="Total paid" :value="money($account->total_paid, false)" color="green" /></div>
    <div class="col-4"><x-stat-card icon="fa-scale-unbalanced" label="Remaining" :value="money($account->balance, false)" :color="$account->balance > 0 ? 'red' : 'green'" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="fa-solid fa-cart-plus text-primary me-2"></i>Add purchase</div>
            <form class="card-body" method="POST" action="{{ route('owner.khata.purchase', $account) }}">
                @csrf
                <x-input name="transaction_date" type="date" label="Purchase date" :value="$today" required />
                <x-input name="description" label="Description" required maxlength="255" placeholder="e.g. Lunch thali x2" />
                <div class="row g-2">
                    <x-input name="amount" type="number" label="Bill amount" col="col-6 mb-3" step="0.01" min="0.01" required prefix="{{ config('myrestaurant.currency_symbol') }}" />
                    <x-input name="amount_paid" type="number" label="Paid now" col="col-6 mb-3" step="0.01" min="0" value="0" prefix="{{ config('myrestaurant.currency_symbol') }}" />
                </div>
                <div class="mb-3"><label class="form-label">Paid via</label>
                    <select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="digital">Digital / UPI</option></select></div>
                <div class="small text-muted mb-3" id="remainingHint"></div>
                <button class="btn btn-primary w-100">Add purchase</button>
            </form>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="fa-solid fa-indian-rupee-sign text-success me-2"></i>Record payment</div>
            <form class="card-body" method="POST" action="{{ route('owner.khata.payment', $account) }}">
                @csrf
                @error('payment_amount')<div class="alert alert-danger small py-2">{{ $message }}</div>@enderror
                <x-input name="payment_date" type="date" label="Payment date" :value="$today" required />
                <x-input name="amount" type="number" label="Amount received" step="0.01" min="0.01" :max="$account->balance" required prefix="{{ config('myrestaurant.currency_symbol') }}" :hint="'Outstanding: '.money($account->balance)" />
                <div class="mb-3"><label class="form-label">Method</label>
                    <select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="digital">Digital / UPI</option></select></div>
                <x-input name="note" label="Note (optional)" maxlength="255" />
                <button class="btn btn-success w-100" @disabled($account->balance <= 0)>Record payment</button>
            </form>
        </div>

        <form class="card" method="POST" action="{{ route('owner.khata.update', $account) }}">
            @csrf @method('PUT')
            <div class="card-header">Account settings</div>
            <div class="card-body">
                <label class="form-label">Customer type</label>
                <select name="customer_type" class="form-select mb-3">
                    <option value="regular" @selected($account->customer_type === 'regular')>Regular</option>
                    <option value="monthly" @selected($account->customer_type === 'monthly')>Monthly</option>
                </select>
                <x-input name="notes" type="textarea" label="Private notes" :value="$account->notes" rows="2" maxlength="500" />
                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="kact" @checked($account->is_active)><label class="form-check-label" for="kact">Account active</label></div>
                <button class="btn btn-light w-100">Save</button>
            </div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Monthly summary</div>
            <table class="table table-cards">
                <thead><tr><th>Month</th><th class="text-end">Purchases</th><th class="text-end">Paid</th><th class="text-end">Net</th></tr></thead>
                <tbody>
                    @forelse ($monthly as $m)
                        <tr><td class="td-main" data-label="">{{ $m['month'] }}</td><td class="text-end" data-label="Purchases">{{ money($m['purchases']) }}</td><td class="text-end money-pos" data-label="Paid">{{ money($m['paid']) }}</td><td class="text-end" data-label="Net">{{ money($m['net']) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">No transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <span>Transaction history</span>
                <form class="d-flex gap-1" method="GET">
                    <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm" style="min-height:34px">
                    <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm" style="min-height:34px">
                    <button class="btn btn-sm btn-light">Filter</button>
                </form>
            </div>
            <table class="table table-cards">
                <thead><tr><th>Date</th><th>Description</th><th class="text-end">Purchase</th><th class="text-end">Payment</th><th class="text-end">Balance</th><th></th></tr></thead>
                <tbody>
                @forelse ($ledger as $row)
                    <tr>
                        <td class="td-main" data-label="">{{ $row['date']->format('d M Y') }}</td>
                        <td data-label="Details">{{ $row['description'] }}</td>
                        <td data-label="Purchase" class="text-end">{{ $row['debit'] ? money($row['debit']) : '—' }}</td>
                        <td data-label="Payment" class="text-end money-pos">{{ $row['credit'] ? money($row['credit']) : '—' }}</td>
                        <td data-label="Balance" class="text-end fw-700">{{ money($row['balance']) }}</td>
                        <td class="text-end" data-label="">
                            @if ($row['type'] === 'purchase')
                                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#editTxn" title="Correct this entry"
                                        data-action="{{ route('owner.khata.transaction.update', $row['model']) }}" data-date="{{ $row['model']->transaction_date->toDateString() }}"
                                        data-description="{{ $row['model']->description }}" data-amount="{{ $row['model']->amount }}"><i class="fa-solid fa-pen"></i></button>
                            @else
                                <span class="small-xs text-muted" title="Payments are permanent records"><i class="fa-solid fa-lock"></i></span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="fa-receipt" title="No transactions yet" text="Add a purchase to start the ledger." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($audits->count())
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-clock-rotate-left me-2"></i>Edit history (audit)</div>
                <ul class="list-clean">
                    @foreach ($audits as $log)
                        <li class="p-3 border-bottom small">
                            <div class="fw-600">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->format('d M Y, g:i A') }}</div>
                            <div class="text-muted">
                                @foreach (['transaction_date' => 'Date', 'description' => 'Description', 'amount' => 'Amount'] as $k => $label)
                                    @if (($log->old_values[$k] ?? null) != ($log->new_values[$k] ?? null))
                                        {{ $label }}: <del>{{ $log->old_values[$k] ?? '' }}</del> → <strong>{{ $log->new_values[$k] ?? '' }}</strong>;
                                    @endif
                                @endforeach
                                Reason: “{{ $log->new_values['reason'] ?? '' }}”
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="editTxn" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" method="POST" action="">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Correct purchase entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-warning small py-2"><i class="fa-solid fa-shield-halved me-1"></i>The original values and your reason are saved permanently in the audit history.</div>
                <div class="mb-3"><label class="form-label">Date</label><input type="date" name="transaction_date" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Description</label><input type="text" name="description" class="form-control" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label">Amount</label><input type="number" name="amount" class="form-control" required min="0.01" step="0.01"></div>
                <div class="mb-1"><label class="form-label">Reason for correction</label><input type="text" name="reason" class="form-control" required minlength="3" maxlength="255" placeholder="e.g. Wrong amount typed"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary w-100">Save correction</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('#editTxn').on('show.bs.modal', function (e) {
    const $b = $(e.relatedTarget), $f = $(this).find('form');
    $f.attr('action', $b.data('action'));
    $f.find('[name=transaction_date]').val($b.data('date'));
    $f.find('[name=description]').val($b.data('description'));
    $f.find('[name=amount]').val($b.data('amount'));
    $f.find('[name=reason]').val('');
});
const sym = @json(config('myrestaurant.currency_symbol'));
$('[name=amount], [name=amount_paid]').closest('form').on('input', function () {
    const amt = parseFloat($(this).find('[name=amount]').val()) || 0, paid = parseFloat($(this).find('[name=amount_paid]').val()) || 0;
    if ($(this).find('[name=amount_paid]').length) $('#remainingHint').text(amt ? 'Remaining on khata: ' + sym + (amt - paid).toFixed(2) : '');
});
</script>
@endpush
