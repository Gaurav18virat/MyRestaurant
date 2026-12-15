@php $fmt = fn ($p) => money($p, fmod((float) $p, 1) != 0); @endphp
@if ($orders->isEmpty())
    <div class="card">
        @if ($tab === 'active')
            <x-empty icon="fa-bell-concierge" title="No active orders" text="New table orders appear here instantly, with a ring. Keep this page open on the counter or kitchen device." />
        @else
            <x-empty icon="fa-receipt" title="Nothing here today" text="{{ $tab === 'completed' ? 'Completed orders of today will be listed here.' : 'Cancelled orders of today will be listed here.' }}" />
        @endif
    </div>
@else
<div class="row g-3">
    @foreach ($orders as $o)
        @php $attn = $o->needsAttention(); @endphp
        <div class="col-md-6 col-xxl-4">
            <div class="order-card status-{{ $o->status }} {{ $attn ? 'attention' : '' }}" data-order="{{ $o->id }}">
                <div class="oc-head">
                    <div>
                        <div class="oc-num">{{ $o->number() }}</div>
                        <div class="small-xs text-muted fw-700">{{ $o->created_at->format('g:i A') }} · {{ $o->created_at->diffForHumans(null, true) }}</div>
                    </div>
                    <div class="ms-2 min-w-0">
                        <div class="fw-800"><i class="fa-solid fa-chair text-primary me-1"></i>{{ $o->tableLabel() }}</div>
                        <div class="small text-muted text-truncate"><i class="fa-solid fa-user-group me-1"></i>{{ $o->guestsLabel() }}@if ($o->customer_name) · {{ $o->customer_name }}@endif</div>
                    </div>
                    <span class="ms-auto badge badge-soft-{{ $o->statusColor() }}"><i class="fa-solid {{ \App\Models\Order::STATUSES[$o->status]['icon'] }} me-1"></i>{{ $o->statusLabel() }}</span>
                </div>

                <div class="oc-body">
                    @if ($attn && $o->seen_rounds > 0)
                        <div class="alert alert-warning py-2 px-3 small mb-2"><i class="fa-solid fa-circle-plus me-1"></i><strong>New items added</strong> to this order.</div>
                    @endif
                    @foreach ($o->items->groupBy('round') as $round => $items)
                        @if ($o->rounds > 1)<div class="round-sep">{{ $round == 1 ? 'Order' : 'Added' }} · {{ $items->first()->created_at->format('g:i A') }} @if ($round > $o->seen_rounds && $o->isOpen())<span class="badge bg-danger ms-1">NEW</span>@endif</div>@endif
                        @foreach ($items as $it)
                            <div class="oc-line {{ $round > $o->seen_rounds && $o->isOpen() && $o->seen_rounds > 0 ? 'fresh' : '' }}">
                                <span class="q">{{ $it->quantity }}×</span>
                                <x-veg :veg="$it->is_veg" />
                                <span class="flex-fill">{{ $it->name }}</span>
                                <span class="text-muted small">{{ $fmt($it->line_total) }}</span>
                                @if ($o->isOpen())
                                    <form method="POST" action="{{ route('owner.orders.items.destroy', [$o, $it]) }}" class="order-act">@csrf @method('DELETE')
                                        <button class="rm" title="Remove item" data-confirm="Remove {{ $it->quantity }} × {{ $it->name }} from order {{ $o->number() }}?" data-confirm-ok="Remove"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                    @if ($o->note)<div class="alert alert-light border small py-2 px-3 mt-2 mb-0"><i class="fa-solid fa-note-sticky text-warning me-1"></i>{{ $o->note }}</div>@endif
                    @if ($o->status === 'cancelled' && $o->cancel_reason)<div class="small text-danger mt-2"><i class="fa-solid fa-ban me-1"></i>{{ $o->cancel_reason }}</div>@endif
                </div>

                <div class="oc-foot">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">{{ $o->itemCount() }} items</span>
                        <span class="fw-800 fs-5">{{ $fmt($o->total) }}</span>
                    </div>

                    @if ($o->isOpen())
                        <div class="d-flex flex-wrap gap-2">
                            @if ($o->status === 'new')
                                <form method="POST" action="{{ route('owner.orders.action', $o) }}" class="order-act flex-fill">@csrf <input type="hidden" name="action" value="accept">
                                    <button class="btn btn-primary w-100"><i class="fa-solid fa-check"></i> Accept</button></form>
                            @elseif ($attn)
                                <form method="POST" action="{{ route('owner.orders.action', $o) }}" class="order-act flex-fill">@csrf <input type="hidden" name="action" value="accept">
                                    <button class="btn btn-warning w-100"><i class="fa-solid fa-check"></i> Got it</button></form>
                            @endif
                            @if ($o->status === 'preparing' && ! $attn)
                                <form method="POST" action="{{ route('owner.orders.action', $o) }}" class="order-act flex-fill">@csrf <input type="hidden" name="action" value="serve">
                                    <button class="btn btn-soft w-100"><i class="fa-solid fa-bell-concierge"></i> Mark served</button></form>
                            @endif
                            @if ($o->status !== 'new')
                                <button type="button" class="btn btn-success flex-fill" data-bs-toggle="modal" data-bs-target="#completeModal"
                                        data-url="{{ route('owner.orders.complete', $o) }}" data-number="{{ $o->number() }}" data-total="{{ $fmt($o->total) }}" data-name="{{ $o->customer_name }}">
                                    <i class="fa-solid fa-indian-rupee-sign"></i> Bill & complete</button>
                            @endif
                            <button type="button" class="btn btn-light text-danger" title="Cancel order" data-bs-toggle="modal" data-bs-target="#cancelModal"
                                    data-url="{{ route('owner.orders.action', $o) }}" data-number="{{ $o->number() }}"><i class="fa-solid fa-ban"></i></button>
                        </div>
                    @elseif ($o->status === 'completed')
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge badge-soft-success">{{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method }}</span>
                            <span class="small text-muted">{{ $o->completed_at?->format('g:i A') }}</span>
                            <a href="{{ route('owner.orders.bill', $o) }}" target="_blank" class="btn btn-light btn-sm ms-auto"><i class="fa-solid fa-print"></i> Bill</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endif
