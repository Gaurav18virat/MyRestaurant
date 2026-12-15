{{--
    Seat map of a public table: seats drawn around the table, each with its number.
    $table, $taken (int[] seats of other people), $mine (int[] this phone's seats), $pick (bool: tappable)
--}}
@php
    $cap = max(1, (int) $table->capacity);
    $top = (int) ceil($cap / 2);
    $rows = [range(1, $top), $cap > $top ? range($top + 1, $cap) : []];
    $mine = $mine ?? [];
    $taken = $taken ?? [];
    $pick = $pick ?? false;
@endphp
<div class="seat-map {{ $pick ? 'is-pick' : '' }}" data-seat-map>
    @foreach ($rows as $i => $row)
        @if ($i === 1)<div class="seat-table"><span>Table {{ $table->table_number }}</span></div>@endif
        @if ($row)
            <div class="seat-row">
                @foreach ($row as $n)
                    @php $state = in_array($n, $mine, true) ? 'mine' : (in_array($n, $taken, true) ? 'taken' : 'free'); @endphp
                    @if ($pick)
                        <button type="button" class="seat {{ $state }}" data-seat="{{ $n }}" @disabled($state !== 'free') aria-label="Seat {{ $n }} {{ $state === 'free' ? 'free' : 'taken' }}">
                            <i class="fa-solid fa-chair"></i><span>{{ $n }}</span>
                        </button>
                    @else
                        <span class="seat {{ $state }}" data-seat="{{ $n }}" title="Seat {{ $n }}: {{ ['free' => 'free', 'taken' => 'taken', 'mine' => 'yours'][$state] }}">
                            <i class="fa-solid fa-chair"></i><span>{{ $n }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
    @endforeach
    @if ($cap === 1)<div class="seat-table"><span>Table {{ $table->table_number }}</span></div>@endif
</div>
<div class="seat-legend">
    <span><i class="sw free"></i>Free</span>
    <span><i class="sw taken"></i>Taken</span>
    @if ($pick)<span><i class="sw sel"></i>Selected</span>@endif
    @if ($mine)<span><i class="sw mine"></i>Yours</span>@endif
</div>
