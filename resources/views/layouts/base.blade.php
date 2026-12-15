<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="@yield('theme_color', '#ff5a1f')">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="description" content="@yield('description', setting('tagline'))">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    <title>@hasSection('title')@yield('title') · @endif{{ setting('site_name', 'MyRestaurant') }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v=5" rel="stylesheet">
    @stack('head')
</head>
<body class="@yield('body_class')">
    <div class="page-loader"></div>
    <div class="toast-stack" aria-live="polite"></div>

    @yield('body')

    {{-- Flash messages become toasts --}}
    @foreach (['success' => 'success', 'error' => 'error', 'info' => 'info', 'status' => 'success'] as $key => $type)
        @if (session($key))
            <span hidden data-flash="{{ session($key) }}" data-type="{{ $type }}"></span>
        @endif
    @endforeach

    {{-- Global confirmation modal used by [data-confirm] --}}
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm modal-sheet">
            <div class="modal-content text-center p-2">
                <div class="modal-body pt-4">
                    <div class="confirm-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h5 class="confirm-title mb-1">Are you sure?</h5>
                    <p class="confirm-text text-muted small mb-0"></p>
                </div>
                <div class="modal-footer justify-content-center flex-nowrap gap-2">
                    <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger flex-fill confirm-ok">Yes, continue</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>window.MR = { sw: @json(asset('sw.js')), scope: @json(rtrim(asset('/'), '/').'/') };</script>
    <script src="{{ asset('js/app.js') }}?v=1"></script>
    @stack('scripts')
</body>
</html>
