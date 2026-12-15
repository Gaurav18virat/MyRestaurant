<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Print QR · {{ $restaurant->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; background: #f2f3f7; color: #15171c; }
        .bar { padding: 12px 16px; display: flex; gap: 10px; align-items: center; background: #fff; border-bottom: 1px solid #eee; position: sticky; top: 0; }
        .bar button { background: #ff5a1f; color: #fff; border: 0; padding: 10px 18px; border-radius: 10px; font-weight: 700; cursor: pointer; font-family: inherit; }
        .sheet { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; padding: 16px; }
        .qr-card { background: #fff; border-radius: 18px; padding: 22px 18px; text-align: center; border: 2px solid #15171c; break-inside: avoid; page-break-inside: avoid; }
        .qr-card .brand { font-weight: 800; font-size: 18px; }
        .qr-card .sub { font-size: 12px; color: #6b7280; margin-bottom: 8px; }
        .qr-card img.qr { width: 100%; max-width: 220px; }
        .qr-card .tno { display: inline-block; background: #15171c; color: #fff; border-radius: 12px; padding: 6px 16px; font-weight: 800; font-size: 22px; margin-top: 6px; }
        .qr-card .hint { font-size: 12px; margin-top: 10px; color: #374151; }
        .qr-card .logo { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { grid-template-columns: repeat(2, 1fr); gap: 10mm; padding: 0; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="bar"><strong>{{ count($cards) }} QR card(s)</strong><button onclick="window.print()">Print</button></div>
    <div class="sheet">
        @foreach ($cards as $c)
            <div class="qr-card">
                @if ($restaurant->profile->logoUrl())<img class="logo" src="{{ $restaurant->profile->logoUrl() }}" alt="">@endif
                <div class="brand">{{ $restaurant->name }}</div>
                <div class="sub">Scan to reserve this table & see today's menu</div>
                <img class="qr" src="{{ $c['qr'] }}" alt="QR">
                <div class="tno">Table {{ $c['table']->table_number }}</div>
                <div class="hint">{{ $c['table']->capacity }} persons{{ $c['table']->name ? ' · '.$c['table']->name : '' }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
