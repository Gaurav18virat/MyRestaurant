/* MyRestaurant — shared jQuery behaviours (toasts, confirm modals, AJAX forms, image preview, loading states) */
(function ($) {
    'use strict';

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    });

    // ---------------------------------------------------------------- Toasts
    const icons = { success: 'fa-check', error: 'fa-xmark', info: 'fa-info' };
    window.toast = function (message, type) {
        type = type || 'success';
        const $stack = $('.toast-stack');
        const $t = $('<div class="mr-toast ' + type + '" role="status"><span class="ic"><i class="fa-solid ' + (icons[type] || icons.info) + '"></i></span><span class="msg"></span><button class="close" aria-label="Close">&times;</button></div>');
        $t.find('.msg').text(message);
        $stack.append($t);
        const remove = () => $t.fadeOut(200, () => $t.remove());
        $t.find('.close').on('click', remove);
        setTimeout(remove, type === 'error' ? 6000 : 3800);
    };

    window.ajaxError = function (xhr) {
        if (xhr.status === 401) { window.location.href = xhr.responseJSON && xhr.responseJSON.redirect ? xhr.responseJSON.redirect : window.location.href; return; }
        if (xhr.status === 419) { toast('Your session expired. Please refresh the page.', 'error'); return; }
        if (xhr.status === 429) { toast('Too many attempts. Please wait a moment and try again.', 'error'); return; }
        const r = xhr.responseJSON || {};
        if (r.errors) { toast(Object.values(r.errors)[0][0], 'error'); return; }
        toast(r.message || 'Something went wrong. Please try again.', 'error');
    };

    // --------------------------------------------------------- Confirm modal
    let pending = null;
    $(document).on('click', '[data-confirm]', function (e) {
        const $el = $(this);
        if ($el.data('confirmed')) { $el.data('confirmed', false); return; }
        e.preventDefault();
        pending = $el;
        const $m = $('#confirmModal');
        $m.find('.confirm-title').text($el.data('confirm-title') || 'Are you sure?');
        $m.find('.confirm-text').text($el.data('confirm'));
        $m.find('.confirm-ok').text($el.data('confirm-ok') || 'Yes, continue')
            .toggleClass('btn-danger', $el.data('confirm-style') !== 'primary')
            .toggleClass('btn-primary', $el.data('confirm-style') === 'primary');
        bootstrap.Modal.getOrCreateInstance($m[0]).show();
    });
    $(document).on('click', '#confirmModal .confirm-ok', function () {
        bootstrap.Modal.getInstance($('#confirmModal')[0]).hide();
        if (!pending) return;
        const $el = pending; pending = null;
        if ($el.is('button, input[type=submit]') && $el.closest('form').length) {
            $el.data('confirmed', true);
            const form = $el.closest('form')[0];
            if (form.requestSubmit) { form.requestSubmit($el[0]); } else { $el.trigger('click'); }
        } else if ($el.is('form')) {
            $el.data('confirmed', true).trigger('submit');
        } else if ($el.attr('href')) {
            window.location.href = $el.attr('href');
        }
    });

    // ------------------------------------------------- Button loading state
    $(document).on('submit', 'form:not([data-ajax])', function () {
        const $btn = $(this).find('[type=submit]').not('[formnovalidate]');
        if (this.checkValidity && !this.checkValidity()) return;
        const form = this;
        // Page scripts that handle the submit themselves (e.preventDefault) are skipped.
        setTimeout(() => {
            if (form.__mrPrevented) { form.__mrPrevented = false; return; }
            $btn.addClass('is-loading').prop('disabled', true);
            $('.page-loader').css('width', '70%');
        }, 10);
    });
    // Runs after all other handlers (bubbling to window), so it knows whether a page script prevented the default.
    $(window).on('submit', function (e) { if (e.isDefaultPrevented() && e.target) e.target.__mrPrevented = true; });
    $(window).on('pageshow', function () { $('.is-loading').removeClass('is-loading').prop('disabled', false); $('.page-loader').css('width', 0); });

    // ------------------------------------------------------------ AJAX forms
    // <form data-ajax data-success="reload|remove:#sel|none">
    $(document).on('submit', 'form[data-ajax]', function (e) {
        e.preventDefault();
        const $f = $(this), $btn = $f.find('[type=submit]');
        $btn.addClass('is-loading').prop('disabled', true);
        $.ajax({ url: $f.attr('action'), method: $f.attr('method') || 'POST', data: new FormData(this), processData: false, contentType: false })
            .done(function (r) {
                toast(r.message || 'Saved');
                const s = $f.data('success') || '';
                if (s === 'reload') { setTimeout(() => window.location.reload(), 500); }
                else if (s.indexOf('remove:') === 0) { $(s.slice(7)).fadeOut(250, function () { $(this).remove(); }); }
                $f.trigger('ajax:success', [r]);
            })
            .fail(ajaxError)
            .always(() => $btn.removeClass('is-loading').prop('disabled', false));
    });

    // ------------------------------------------------- AJAX toggle switches
    // <input type=checkbox data-toggle-url="..." data-method="PATCH">
    $(document).on('change', '[data-toggle-url]', function () {
        const $i = $(this);
        $i.prop('disabled', true);
        $.ajax({ url: $i.data('toggle-url'), method: 'POST', data: { _method: $i.data('method') || 'PATCH' } })
            .done(r => { toast(r.message); $i.prop('checked', !!r.state); $i.closest('[data-toggle-row]').toggleClass('is-out', !r.state); })
            .fail(xhr => { $i.prop('checked', !$i.prop('checked')); ajaxError(xhr); })
            .always(() => $i.prop('disabled', false));
    });

    // --------------------------------------------------------- Image preview
    $(document).on('change', '.img-drop input[type=file]', function () {
        const file = this.files && this.files[0];
        const $drop = $(this).closest('.img-drop');
        if (!file) return;
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { toast('Please choose a JPG, PNG or WebP image.', 'error'); this.value = ''; return; }
        const max = parseInt($drop.data('max-kb') || 4096, 10);
        if (file.size > max * 1024) { toast('Image must be smaller than ' + Math.round(max / 1024) + ' MB.', 'error'); this.value = ''; return; }
        const url = URL.createObjectURL(file);
        let $img = $drop.find('img');
        if (!$img.length) { $img = $('<img alt="Preview">').prependTo($drop); }
        $img.attr('src', url);
        $drop.find('.ph').hide();
        $drop.closest('form').find('[name=remove_image]').prop('checked', false);
    });

    // Multiple images preview (gallery)
    $(document).on('change', 'input[data-multi-preview]', function () {
        const $out = $($(this).data('multi-preview')).empty();
        Array.from(this.files || []).slice(0, 10).forEach(f => {
            if (!/^image\//.test(f.type)) return;
            $out.append('<div class="g-item"><img src="' + URL.createObjectURL(f) + '" alt=""></div>');
        });
    });

    // ---------------------------------------------------------- Panel sidebar
    $(document).on('click', '[data-sidebar-toggle]', function () {
        $('.panel-sidebar, .panel-backdrop').toggleClass('show');
    });
    $(document).on('click', '.panel-backdrop', function () { $('.panel-sidebar, .panel-backdrop').removeClass('show'); });

    // ------------------------------------------------------------ Share
    $(document).on('click', '[data-share]', function (e) {
        const url = $(this).data('share'), title = $(this).data('title') || document.title;
        if (navigator.share) { e.preventDefault(); navigator.share({ title: title, url: url }).catch(() => {}); }
    });
    $(document).on('click', '[data-copy]', function () {
        navigator.clipboard && navigator.clipboard.writeText($(this).data('copy')).then(() => toast('Link copied'));
    });

    // ------------------------------------------------------------ Favorites
    $(document).on('click', '[data-favorite]', function (e) {
        e.preventDefault();
        const $b = $(this);
        $.post($b.data('favorite'))
            .done(r => { $b.toggleClass('is-fav', r.favorite).find('i').toggleClass('fa-solid', r.favorite).toggleClass('fa-regular', !r.favorite); toast(r.message); })
            .fail(xhr => { if (xhr.status === 401) { window.location.href = $b.data('login'); } else { ajaxError(xhr); } });
    });

    // Initial flash toasts rendered by the server
    $(function () {
        $('[data-flash]').each(function () { toast($(this).data('flash'), $(this).data('type')); });
        $('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this); });
    });

    // ------------------------------------------------------------ PWA
    if ('serviceWorker' in navigator && window.MR && window.MR.sw) {
        window.addEventListener('load', () => navigator.serviceWorker.register(window.MR.sw, { scope: window.MR.scope }).catch(() => {}));
    }
})(jQuery);
