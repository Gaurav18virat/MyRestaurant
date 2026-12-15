<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bill {{ $order->number() }} · {{ $restaurant->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-monospace, 'Cascadia Mono', Menlo, Consolas, monospace; background: #f3f4f6; margin: 0; padding: 16px; color: #111; }
        .bill { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; padding: 14px 12px; box-shadow: 0 4px 18px rgba(0,0,0,.08); font-size: 12.5px; }
        h1 { font-size: 16px; text-align: center; margin: 0 0 2px; }
        .c { text-align: center; } .r { text-align: right; } .muted { color: #555; }
        hr { border: 0; border-top: 1px dashed #999; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .tot td { font-size: 15px; font-weight: 700; padding-top: 4px; }
        .actions { text-align: center; margin: 14px 0; font-family: system-ui, sans-serif; }
        .actions button { background: #ff5a1f; color: #fff; border: 0; border-radius: 10px; padding: 10px 18px; font-weight: 700; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .bill { box-shadow: none; width: 100%; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="bill">
    <h1>{{ $restaurant->name }}</h1>
    <div class="c muted">{{ $restaurant->address }}, {{ $restaurant->city }}</div>
    @if ($restaurant->profile->phone)<div class="c muted">Ph: {{ $restaurant->profile->phone }}</div>@endif
    <hr>
    <table>
        <tr><td>Order {{ $order->number() }}</td><td class="r">{{ $order->tableLabel() }}</td></tr>
        <tr><td>{{ $order->created_at->format('d M Y') }}</td><td class="r">{{ ($order->completed_at ?? $order->created_at)->format('g:i A') }}</td></tr>
        <tr><td>Persons: {{ $order->guests }}</td><td class="r">{{ $order->customer_name }}</td></tr>
    </table>
    <hr>
    <table>
        <tr class="muted"><td>Item</td><td class="r">Qty</td><td class="r">Amount</td></tr>
        @foreach ($order->items as $it)
            <tr><td>{{ $it->name }}<br><span class="muted">@ {{ money($it->unit_price) }}</span></td><td class="r">{{ $it->quantity }}</td><td class="r">{{ money($it->line_total) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr class="tot"><td>TOTAL</td><td class="r">{{ money($order->total) }}</td></tr>
        <tr><td class="muted">Payment</td><td class="r">{{ $order->status === 'completed' ? (\App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? '') : 'Unpaid' }}</td></tr>
        @if ($order->payment_method === 'khata' && $order->khataAccount)
            <tr><td class="muted">Khata</td><td class="r">{{ $order->khataAccount->customer?->name }} ({{ mask_mobile($order->khataAccount->customer?->mobile) }})</td></tr>
        @endif
    </table>
    <hr>
    <div class="c">Thank you! Visit again 🙏</div>
</div>
<div class="actions"><button onclick="window.print()">Print bill</button></div>
</body>
</html>
