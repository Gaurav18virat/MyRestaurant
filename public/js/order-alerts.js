/*
 * MyRestaurant — live order alerts for the owner panel.
 *
 * Polls the server every few seconds. While any order is unacknowledged it:
 *   - rings (Web Audio, phone-style double ring, repeats every 3s) and vibrates,
 *   - shows a red banner at the top of every owner page,
 *   - flashes the tab title,
 *   - shows a system notification once per new order / new items (needs permission + HTTPS or localhost).
 * Each new order / new items rings for RING_SECONDS (15s) and then goes quiet on its own; the banner and
 * the pulsing card stay until the order is accepted ("Accept" / "Got it"). It can also be muted earlier.
 *
 * Browsers block sound until the user has interacted with the page once, so we unlock audio on the
 * first tap/click and show a "Tap to enable sound" button if a ring was blocked.
 */
(function ($) {
    'use strict';
    const cfg = window.MR_ORDERS;
    if (!cfg) return;

    const POLL_MS = 5000, RING_EVERY_MS = 3000, RING_SECONDS = 15;
    let ctx = null, ringTimer = null, pollTimer = null, stopped = false;
    let soundOn = localStorage.getItem('mr-order-sound') !== 'off';
    const notified = new Set(JSON.parse(sessionStorage.getItem('mr-notified') || '[]'));
    const muted = new Set(JSON.parse(sessionStorage.getItem('mr-muted') || '[]'));
    // When each alert started ringing — survives moving between owner pages, so the 15s are not restarted.
    const rangAt = JSON.parse(sessionStorage.getItem('mr-rang-at') || '{}');
    const baseTitle = document.title;
    let titleTimer = null, current = [];

    // ------------------------------------------------------------------ audio
    function audio() {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) return null;
        if (!ctx) ctx = new AC();
        if (ctx.state === 'suspended') ctx.resume().catch(() => {});
        return ctx;
    }

    function beep(c, at, freq, len, vol) {
        const o = c.createOscillator(), g = c.createGain();
        o.type = 'triangle';
        o.frequency.setValueAtTime(freq, at);
        g.gain.setValueAtTime(0.0001, at);
        g.gain.exponentialRampToValueAtTime(vol, at + 0.012);
        g.gain.exponentialRampToValueAtTime(0.0001, at + len);
        o.connect(g); g.connect(c.destination);
        o.start(at); o.stop(at + len + 0.02);
    }

    /** Any alert that is not muted and still inside its 15-second ring window? */
    function shouldRing() {
        const now = Date.now();
        return current.some(a => !muted.has(a.key) && rangAt[a.key] && now - rangAt[a.key] < RING_SECONDS * 1000);
    }

    /** One "trrring-trrring" (two bursts of a fast two-tone trill). */
    function ringOnce() {
        if (!shouldRing()) { stopRing(); return; }
        playRing();
    }

    function playRing() {
        if (!soundOn) return;
        const c = audio();
        if (!c || c.state !== 'running') { $('#orderSoundUnlock').prop('hidden', false); return; }
        $('#orderSoundUnlock').prop('hidden', true);
        const t = c.currentTime + 0.02;
        [0, 0.55].forEach(off => {
            for (let i = 0; i < 9; i++) beep(c, t + off + i * 0.045, i % 2 ? 960 : 1280, 0.05, 0.35);
        });
        if (navigator.vibrate) navigator.vibrate([250, 120, 250]);
    }

    let stopTimer = null;

    /** Start ringing (if not already) and (re)schedule the stop for when the newest 15s window ends. */
    function startRing() {
        if (!ringTimer) {
            ringOnce();
            ringTimer = setInterval(ringOnce, RING_EVERY_MS);
        }
        const ends = Math.max(0, ...current.filter(a => !muted.has(a.key) && rangAt[a.key]).map(a => rangAt[a.key] + RING_SECONDS * 1000));
        clearTimeout(stopTimer);
        stopTimer = setTimeout(() => { if (!shouldRing()) stopRing(); }, Math.max(0, ends - Date.now()) + 50);
    }

    function stopRing() {
        clearInterval(ringTimer); ringTimer = null;
        clearTimeout(stopTimer); stopTimer = null;
        paintAlert(); // ring over → big banner collapses into the small pill
    }

    // Unlock audio on the first interaction with the page.
    $(document).one('pointerdown keydown touchstart', () => { audio(); });

    // ------------------------------------------------------------------ title flash
    function flashTitle(text) {
        if (titleTimer) return;
        let on = false;
        titleTimer = setInterval(() => { document.title = (on = !on) ? '🔔 ' + text : baseTitle; }, 1000);
    }
    function stopTitle() { clearInterval(titleTimer); titleTimer = null; document.title = baseTitle; }

    // ------------------------------------------------------------------ system notification
    function canNotify() { return 'Notification' in window && window.isSecureContext; }

    function notify(a) {
        if (!canNotify() || Notification.permission !== 'granted') return;
        const title = a.added ? 'More items · ' + a.table : 'New order ' + a.number + ' · ' + a.table;
        const body = a.items + (a.items === 1 ? ' item' : ' items') + (a.customer ? ' · ' + a.customer : '') + ' — tap to open';
        const opts = { body: body, tag: 'order-' + a.id, renotify: true, requireInteraction: true, icon: cfg.icon, badge: cfg.icon, data: { url: cfg.ordersUrl }, vibrate: [250, 120, 250] };
        if (navigator.serviceWorker && navigator.serviceWorker.controller) {
            navigator.serviceWorker.ready.then(reg => reg.showNotification(title, opts)).catch(() => {});
        } else {
            try { const n = new Notification(title, opts); n.onclick = () => { window.focus(); location.href = cfg.ordersUrl; }; } catch (e) { /* ignore */ }
        }
    }

    // ------------------------------------------------------------------ UI
    function paintSoundButton() {
        $('#orderSoundBtn').toggleClass('on', soundOn).toggleClass('off', !soundOn)
            .attr('title', soundOn ? 'Order sound ON (click to mute)' : 'Order sound OFF (click to turn on)')
            .find('i').attr('class', 'fa-solid ' + (soundOn ? 'fa-volume-high' : 'fa-volume-xmark'));
    }

    /**
     * While an alert is inside its 15s ring window → big red banner at the top.
     * After that (or when muted) → small "orders waiting" pill at the bottom, until the order is accepted.
     */
    function paintAlert() {
        const alerts = current;
        if (!alerts.length) {
            $('#orderAlert, #orderAlertMini').prop('hidden', true);
            stopTitle();
            return;
        }
        const first = alerts[0];
        if (shouldRing()) {
            const text = alerts.length > 1
                ? alerts.length + ' orders need attention'
                : (first.added ? 'More items added · ' + first.table + ' (' + first.number + ')' : 'New order ' + first.number + ' · ' + first.table);
            const sub = alerts.length > 1
                ? alerts.map(a => a.table).join(', ')
                : first.items + (first.items === 1 ? ' item' : ' items') + (first.customer ? ' · ' + first.customer : '');
            $('#orderAlertText').text(text);
            $('#orderAlertSub').text(sub);
            $('#orderAlertMini').prop('hidden', true);
            $('#orderAlert').prop('hidden', false);
            flashTitle(text);
        } else {
            $('#orderAlert').prop('hidden', true);
            stopTitle();
            document.title = '(' + alerts.length + ') ' + baseTitle;
            $('#orderMiniText').text(alerts.length > 1 ? alerts.length + ' orders waiting' : first.number + ' · ' + first.table + ' waiting');
            // On the Orders page the pulsing cards already show it.
            $('#orderAlertMini').prop('hidden', !!cfg.onOrdersPage);
        }
    }

    function save() {
        sessionStorage.setItem('mr-notified', JSON.stringify(Array.from(notified).slice(-100)));
        sessionStorage.setItem('mr-muted', JSON.stringify(Array.from(muted).slice(-100)));
        const keep = {}; Object.keys(rangAt).slice(-100).forEach(k => keep[k] = rangAt[k]);
        sessionStorage.setItem('mr-rang-at', JSON.stringify(keep));
    }

    // ------------------------------------------------------------------ polling
    function handle(r) {
        current = r.alerts || [];
        const n = r.active || 0;
        $('[data-orders-count]').text(n).prop('hidden', n === 0);

        if (current.length) {
            const now = Date.now();
            current.forEach(a => {
                if (!notified.has(a.key)) { notified.add(a.key); notify(a); }
                if (!rangAt[a.key]) rangAt[a.key] = now; // new order / new items: start its 15s ring
            });
            if (shouldRing()) startRing(); else stopRing();
            paintAlert();
        } else {
            stopRing();
        }
        save();
        $(document).trigger('mr:orders', [r]);
    }

    function poll() {
        if (stopped) return;
        $.ajax({ url: cfg.pollUrl, dataType: 'json', global: false, cache: false, timeout: 8000 })
            .done(handle)
            .fail(xhr => {
                // Logged out / session expired / restaurant locked: stop quietly.
                if ([401, 403, 419].includes(xhr.status) || (xhr.status === 200 && !xhr.responseJSON)) { stopped = true; clearInterval(pollTimer); stopRing(); }
            });
    }

    window.MRAlerts = { poll: poll };

    $(function () {
        paintSoundButton();

        $('#orderSoundBtn').on('click', function () {
            soundOn = !soundOn;
            localStorage.setItem('mr-order-sound', soundOn ? 'on' : 'off');
            paintSoundButton();
            if (soundOn) {
                audio(); setTimeout(playRing, 120); // test ring = confirmation + unlock
                if (canNotify() && Notification.permission === 'default') Notification.requestPermission();
                toast('Order sound is ON. Keep this page open to hear new orders.');
            } else { stopRing(); toast('Order sound muted.', 'info'); }
        });

        $('#orderSoundUnlock').on('click', function () {
            audio();
            if (canNotify() && Notification.permission === 'default') Notification.requestPermission();
            setTimeout(() => { $(this).prop('hidden', true); if (shouldRing()) { stopRing(); startRing(); } }, 150); // restart so the ring plays right away
        });

        $('#orderAlertMute').on('click', function () {
            current.forEach(a => muted.add(a.key));
            save(); stopRing();
        });

        poll();
        pollTimer = setInterval(poll, POLL_MS);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    });
})(jQuery);
