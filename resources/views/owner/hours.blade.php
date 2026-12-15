@extends('layouts.owner')
@section('title', 'Opening hours')

@php $p = $restaurant->profile; $t = fn ($v) => $v ? substr($v, 0, 5) : ''; @endphp

@section('content')
<x-page-header title="Opening & closing" :subtitle="'Times are in '.$restaurant->timezone.'. Status is calculated automatically.'" />

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body text-center">
                <div class="small text-muted mb-2">Customers currently see</div>
                <span class="open-pill {{ $openStatus['is_open'] ? 'open' : 'closed' }} fs-6"><span class="status-dot {{ $openStatus['is_open'] ? 'bg-success' : 'bg-danger' }}"></span>{{ $openStatus['label'] }}</span>
                <div class="small mt-2">{{ $openStatus['detail'] }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('owner.hours.status') }}" class="card mb-3">
            @csrf @method('PUT')
            <div class="card-header">Open / closed status</div>
            <div class="card-body">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_open" value="1" id="isOpen" @checked($p->is_open)>
                    <label class="form-check-label fw-600" for="isOpen">Restaurant is open for business</label>
                    <div class="form-hint">Turn off to show "Closed" immediately, regardless of the schedule.</div>
                </div>
                <x-input name="temporary_closed_until" type="date" label="Temporarily closed until" :value="$p->temporary_closed_until?->toDateString()" hint="e.g. closed for renovation. Leave empty if not closed." />
                <x-input name="closure_message" label="Message for customers" :value="$p->closure_message" maxlength="255" placeholder="Closed for Diwali, back on Monday!" />
                <button class="btn btn-primary w-100">Update status</button>
            </div>
        </form>

        <div class="card">
            <div class="card-header">Special holidays</div>
            <div class="card-body">
                <form method="POST" action="{{ route('owner.holidays.store') }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-6"><input type="date" name="holiday_date" class="form-control" min="{{ $restaurant->today() }}" required></div>
                    <div class="col-6"><input type="text" name="reason" class="form-control" placeholder="Reason" maxlength="150"></div>
                    <div class="col-12"><button class="btn btn-soft w-100"><i class="fa-solid fa-plus"></i> Add holiday</button></div>
                </form>
                <ul class="list-clean">
                    @forelse ($holidays as $h)
                        <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div><div class="fw-700 small">{{ $h->holiday_date->format('D, d M Y') }}</div><div class="small-xs text-muted">{{ $h->reason }}</div></div>
                            <form method="POST" action="{{ route('owner.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" data-confirm="Remove this holiday?"><i class="fa-solid fa-xmark"></i></button></form>
                        </li>
                    @empty
                        <li class="small text-muted">No upcoming holidays.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <form method="POST" action="{{ route('owner.hours.update') }}" class="card">
            @csrf @method('PUT')
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Weekly schedule</span>
                <button type="button" class="btn btn-sm btn-light" id="copyMonday"><i class="fa-regular fa-copy"></i> Copy Monday to all</button>
            </div>
            <div class="card-body">
                @foreach ($hours as $day => $h)
                    @php $closed = (bool) old("days.$day.is_closed", $h->is_closed); @endphp
                    <div class="day-row border rounded-4 p-3 mb-2 {{ $closed ? 'bg-light' : '' }}" data-day="{{ $day }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ \App\Models\RestaurantHour::DAYS[$day] }}</strong>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input closed-toggle" type="checkbox" name="days[{{ $day }}][is_closed]" value="1" id="cl{{ $day }}" @checked($closed)>
                                <label class="form-check-label small" for="cl{{ $day }}">Weekly holiday</label>
                            </div>
                        </div>
                        <div class="row g-2 times" @if($closed) style="display:none" @endif>
                            @foreach (['open_time' => 'Opens', 'close_time' => 'Closes', 'lunch_start' => 'Lunch from', 'lunch_end' => 'Lunch to', 'dinner_start' => 'Dinner from', 'dinner_end' => 'Dinner to'] as $f => $lbl)
                                <div class="col-6 col-md-2">
                                    <label class="form-label small-xs text-muted mb-1">{{ $lbl }}</label>
                                    <input type="time" name="days[{{ $day }}][{{ $f }}]" value="{{ old("days.$day.$f", $t($h->$f)) }}" class="form-control form-control-sm @error("days.$day.$f") is-invalid @enderror" data-field="{{ $f }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <div class="form-hint">Closing time earlier than opening time (e.g. 6 PM – 2 AM) is treated as past midnight.</div>
            </div>
            <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save schedule</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('.closed-toggle').on('change', function () {
    const $row = $(this).closest('.day-row');
    $row.toggleClass('bg-light', this.checked).find('.times').toggle(!this.checked);
});
$('#copyMonday').on('click', function () {
    const $mon = $('.day-row[data-day=1]');
    $('.day-row').not($mon).each(function () {
        const $r = $(this);
        $mon.find('[data-field]').each(function () { $r.find('[data-field=' + $(this).data('field') + ']').val(this.value); });
    });
    toast('Monday timings copied to every day. Save to apply.', 'info');
});
</script>
@endpush
