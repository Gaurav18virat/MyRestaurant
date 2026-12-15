<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Earnings report</title>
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
        .ok { color: #15803d; } .credit { color: #b91c1c; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $restaurant->name }} — Earnings report</h1>
        <div class="muted">{{ $label }} · generated {{ now()->format('d M Y, g:i A') }} · CONFIDENTIAL</div>
    </div>

    <table style="margin-bottom:16px">
        <tbody>
            <tr><td>Total sales (incl. credit)</td><td class="r"><strong>{{ money($summary['total_sales']) }}</strong></td></tr>
            <tr><td>Direct sales</td><td class="r">{{ money($summary['direct_sales']) }}</td></tr>
            <tr><td>Khata credit sales (not received)</td><td class="r credit">{{ money($summary['khata_credit_sales']) }}</td></tr>
            <tr><td>Cash received</td><td class="r ok">{{ money($summary['cash_received']) }}</td></tr>
            <tr><td>Digital payments received</td><td class="r ok">{{ money($summary['digital_received']) }}</td></tr>
            <tr><td>Khata payments collected</td><td class="r ok">{{ money($summary['khata_collected']) }}</td></tr>
            <tr><td><strong>Total collected</strong></td><td class="r ok"><strong>{{ money($summary['total_collected']) }}</strong></td></tr>
            <tr><td>Outstanding Khata balance (current)</td><td class="r credit">{{ money($summary['outstanding_khata']) }}</td></tr>
        </tbody>
    </table>

    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Note</th><th class="r">Amount</th></tr></thead>
        <tbody>
            @forelse ($records as $r)
                <tr>
                    <td>{{ $r->record_date->format('d M Y') }}</td>
                    <td>{{ $r->typeLabel() }}</td>
                    <td>{{ ucfirst($r->payment_method) }}</td>
                    <td>{{ $r->description }}</td>
                    <td class="r {{ $r->is_received ? 'ok' : 'credit' }}">{{ money($r->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No transactions in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
