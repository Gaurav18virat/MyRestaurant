@extends('layouts.public')
@section('title', 'Scan table QR')

@section('content')
<div class="container py-3" style="max-width:520px">
    <h1 class="h4 mb-1 text-center">Scan table QR</h1>
    <p class="text-muted small text-center mb-3">Point your camera at the QR code on your table.</p>
    <div class="card p-2">
        <div id="qrReader" class="rounded-4 overflow-hidden" style="min-height:280px;background:#111"></div>
    </div>
    <div id="scanMsg" class="small text-center text-muted mt-3"><span class="spinner-border spinner-border-sm me-1"></span> Starting camera…</div>
    <div class="divider-text my-4">or</div>
    <p class="small text-center text-muted">You can also scan the table QR with your phone's normal camera app — it opens the same page.</p>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
$(function () {
    const base = @json(url('/t')) + '/';
    const $msg = $('#scanMsg');
    if (typeof Html5Qrcode === 'undefined') { $msg.text('Scanner could not be loaded. Use your camera app instead.'); return; }
    const reader = new Html5Qrcode('qrReader');
    let done = false;
    reader.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, function (text) {
        if (done) return;
        // Only follow table links that belong to this site.
        if (text.indexOf(base) === 0 && /^[A-Za-z0-9]{48}$/.test(text.slice(base.length))) {
            done = true;
            $msg.html('<span class="text-success fw-700"><i class="fa-solid fa-check"></i> QR found — opening…</span>');
            reader.stop().finally(() => window.location.href = text);
        } else {
            $msg.html('<span class="text-danger">This is not a ' + @json(setting('site_name', 'MyRestaurant')) + ' table QR.</span>');
        }
    }).then(() => $msg.text('Align the QR code inside the frame.'))
      .catch(() => $msg.html('<span class="text-danger">Camera permission denied or unavailable.</span>'));
});
</script>
@endpush
