<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Khata ledger</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 11px; color: #1f2430; }
        h1 { font-size: 18px; margin: 0; }
        .muted { color: #6b7280; }
        .head { border-bottom: 2px solid #ff5a1f; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f3f4f6; text-align: left; font-size: 10px; text-transform: uppercase; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .r { text-align: right; }
        .box { display: inline-block; width: 31%; padding: 8px; background: #f9fafb; border: 1px solid #e5e7eb; margin-right: 1.5%; }
        .box b { display: block; font-size: 14px; }
        .due { color: #b91c1c; } .paid { color: #15803d; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $account->restaurant->name }}</h1>
        <div class="muted">{{ $account->restaurant->address }}, {{ $account->restaurant->city }}</div>
    </div>
    <p><strong>Khata ledger:</strong> {{ $account->customer->name }} ({{ $account->customer->mobile }})<br>
        <span class="muted">Generated {{ now()->format('d M Y, g:i A') }}@if ($from || $to) · Period {{ $from ?: 'start' }} to {{ $to ?: 'today' }}@endif</span></p>

    <div style="margin-bottom:14px">
        <div class="box">Total purchases<b>{{ money($account->total_purchases) }}</b></div>
        <div class="box">Total paid<b class="paid">{{ money($account->total_paid) }}</b></div>
        <div class="box">Remaining balance<b class="due">{{ money($account->balance) }}</b></div>
    </div>

    <table>
        <thead><tr><th>Date</th><th>Description</th><th class="r">Purchase</th><th class="r">Payment</th><th class="r">Balance</th></tr></thead>
        <tbody>
            @forelse ($ledger as $row)
                <tr>
                    <td>{{ $row['date']->format('d M Y') }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="r">{{ $row['debit'] ? money($row['debit']) : '' }}</td>
                    <td class="r paid">{{ $row['credit'] ? money($row['credit']) : '' }}</td>
                    <td class="r"><strong>{{ money($row['balance']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No transactions.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3 style="margin-top:18px;font-size:13px">Monthly summary</h3>
    <table>
        <thead><tr><th>Month</th><th class="r">Purchases</th><th class="r">Paid</th><th class="r">Net</th></tr></thead>
        <tbody>
            @foreach ($monthly as $m)
                <tr><td>{{ $m['month'] }}</td><td class="r">{{ money($m['purchases']) }}</td><td class="r">{{ money($m['paid']) }}</td><td class="r">{{ money($m['net']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="muted" style="margin-top:20px">This is a computer-generated statement from {{ setting('site_name', 'MyRestaurant') }}.</p>
</body>
</html>
