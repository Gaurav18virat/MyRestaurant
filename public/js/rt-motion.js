/*
 * Customer-page motion & 3D layer (progressive enhancement: without it the pages work and look normal).
 *  - Cloche intro (once per browser session)
 *  - 3D orbit of dishes in the hero areas
 *  - 3D reveal on scroll, 3D tilt + glare on cards, phone-tilt (gyroscope) parallax
 *  - Fly-to-cart when a dish is added, ripple on taps, cart bump
 */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) return;

    var root = document.documentElement;
    root.classList.add('rt-motion');
    var canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // ------------------------------------------------------------------ Cloche intro (once per session)
    function intro() {
        var page = document.querySelector('.rt-page');
        if (!page) return;
        try { if (sessionStorage.getItem('rt-intro')) return; sessionStorage.setItem('rt-intro', '1'); } catch (e) { return; }
        var logo = document.querySelector('.rt-page .logo-wrap img, .rt-page .qx-logo img, .rt-page .order-head img.logo');
        var name = (document.querySelector('.rt-page .hero-title, .rt-page .qx-name, .rt-page .order-head .fw-700') || {}).textContent || '';
        var el = document.createElement('div');
        el.className = 'rt-intro';
        el.setAttribute('aria-hidden', 'true');
        el.style.cssText = page.getAttribute('style') || '';
        el.innerHTML =
            '<div class="rt-intro-stage">' +
            '  <div class="rt-intro-food">' + (logo ? '<img src="' + logo.src + '" alt="">' : '<span>🍲</span>') + '</div>' +
            '  <div class="rt-intro-plate"></div>' +
            '  <div class="rt-intro-cloche"><i></i></div>' +
            '  <div class="rt-intro-steam"><b></b><b></b><b></b></div>' +
            '</div>' +
            '<div class="rt-intro-name"></div>';
        el.querySelector('.rt-intro-name').textContent = name.trim();
        document.body.appendChild(el);
        var done = function () { el.classList.add('out'); setTimeout(function () { el.remove(); }, 500); };
        el.addEventListener('click', done);
        setTimeout(done, 1700);
    }

    // ------------------------------------------------------------------ 3D dish orbit in the heroes
    var DISHES = ['🍕', '🍛', '🍔', '🥗', '🍰', '🥤', '🍜', '🌮'];
    function orbit(host, cls) {
        if (!host || host.querySelector('.rt-orbit')) return;
        var o = document.createElement('div');
        o.className = 'rt-orbit ' + (cls || '');
        o.setAttribute('aria-hidden', 'true');
        var ring = '';
        DISHES.forEach(function (d, i) { ring += '<span style="--i:' + i + '"><b>' + d + '</b></span>'; });
        o.innerHTML = '<div class="rt-orbit-tilt"><div class="rt-orbit-plate"></div><div class="rt-orbit-ring">' + ring + '</div>' +
            '<div class="rt-orbit-bowl">🍲<i></i><i></i><i></i></div></div>';
        host.appendChild(o);
    }

    // ------------------------------------------------------------------ Phone tilt / mouse parallax -> CSS vars
    function parallax() {
        var tx = 0, ty = 0, cx = 0, cy = 0, running = false;
        function loop() {
            cx += (tx - cx) * 0.12; cy += (ty - cy) * 0.12;
            root.style.setProperty('--gry', cx.toFixed(2) + 'deg');
            root.style.setProperty('--grx', cy.toFixed(2) + 'deg');
            if (Math.abs(tx - cx) > 0.01 || Math.abs(ty - cy) > 0.01) requestAnimationFrame(loop); else running = false;
        }
        function set(x, y) {
            tx = Math.max(-1, Math.min(1, x)) * 7; ty = Math.max(-1, Math.min(1, y)) * -7;
            if (!running) { running = true; requestAnimationFrame(loop); }
        }
        root.classList.add('rt-gyro');
        window.addEventListener('deviceorientation', function (e) {
            if (e.gamma == null) return;
            set(e.gamma / 35, (e.beta - 40) / 35);
        }, { passive: true });
        if (canHover) window.addEventListener('mousemove', function (e) {
            set((e.clientX / window.innerWidth - 0.5) * 1.4, (e.clientY / window.innerHeight - 0.5) * 1.4);
        }, { passive: true });
    }

    // ------------------------------------------------------------------ 3D tilt + glare on cards
    var TILT = '.rt-page .o-item, .rt-page .food-card, .rt-page .offer-card, .rt-page .qx-tile, .rt-page .gx-opt, .rt-page .hero-stats .stat';
    function tiltAt(card, x, y, press) {
        var r = card.getBoundingClientRect();
        var px = (x - r.left) / r.width, py = (y - r.top) / r.height;
        var max = card.offsetWidth > 260 ? 5 : 10;
        card.style.transform = 'perspective(800px) rotateX(' + ((0.5 - py) * max).toFixed(2) + 'deg) rotateY(' + ((px - 0.5) * max).toFixed(2) + 'deg)' +
            (press ? ' scale(.98)' : ' translateY(-4px)');
        card.style.setProperty('--glx', (px * 100).toFixed(1) + '%');
        card.style.setProperty('--gly', (py * 100).toFixed(1) + '%');
        card.classList.add('rt-tilting');
    }
    function untilt(card) { card.style.transform = ''; card.classList.remove('rt-tilting'); }
    function tilt() {
        document.addEventListener('pointermove', function (e) {
            if (e.pointerType !== 'mouse') return;
            var c = e.target.closest(TILT);
            document.querySelectorAll('.rt-tilting').forEach(function (o) { if (o !== c) untilt(o); });
            if (c) tiltAt(c, e.clientX, e.clientY, false);
        }, { passive: true });
        document.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'mouse') return;
            var c = e.target.closest(TILT);
            if (c) tiltAt(c, e.clientX, e.clientY, true);
        }, { passive: true });
        ['pointerup', 'pointercancel', 'scroll'].forEach(function (ev) {
            window.addEventListener(ev, function () { document.querySelectorAll('.rt-tilting').forEach(untilt); }, { passive: true, capture: true });
        });
    }

    // ------------------------------------------------------------------ Fly the dish into the cart
    function flyToCart(btn) {
        var item = btn.closest('.o-item, .food-card');
        if (!item) return;
        var src = item.querySelector('.thumb img');
        var from = (src || item.querySelector('.thumb') || btn).getBoundingClientRect();
        var bR = btn.getBoundingClientRect();
        // +1 bubble
        var plus = document.createElement('div');
        plus.className = 'rt-plus1'; plus.textContent = '+1';
        plus.style.left = (bR.left + bR.width / 2) + 'px'; plus.style.top = bR.top + 'px';
        document.body.appendChild(plus);
        setTimeout(function () { plus.remove(); }, 900);

        setTimeout(function () {
            var bag = document.querySelector('#cartBar:not([hidden]) .om-bag, #cartBar:not([hidden])');
            if (!bag || !src || !src.animate) return;
            var to = bag.getBoundingClientRect();
            var ghost = src.cloneNode();
            ghost.className = 'rt-fly';
            var size = Math.min(from.width, 90);
            ghost.style.width = ghost.style.height = size + 'px';
            ghost.style.left = (from.left + from.width / 2 - size / 2) + 'px';
            ghost.style.top = (from.top + from.height / 2 - size / 2) + 'px';
            document.body.appendChild(ghost);
            var dx = to.left + to.width / 2 - (from.left + from.width / 2);
            var dy = to.top + to.height / 2 - (from.top + from.height / 2);
            ghost.animate([
                { transform: 'translate(0,0) scale(1) rotate(0)', opacity: 1 },
                { transform: 'translate(' + dx * 0.45 + 'px,' + (Math.min(dy, 0) * 0.5 - 90) + 'px) scale(.75) rotate(-25deg)', opacity: 1, offset: 0.45 },
                { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.15) rotate(-360deg)', opacity: 0.4 }
            ], { duration: 800, easing: 'cubic-bezier(.45,0,.25,1)' }).onfinish = function () {
                ghost.remove();
                var b = document.querySelector('#cartBar .om-bag');
                if (b) { b.classList.remove('rt-gulp'); void b.offsetWidth; b.classList.add('rt-gulp'); }
            };
        }, 40);
    }

    // ------------------------------------------------------------------ Main
    var REVEAL = [
        '.rt-page .sec-head', '.rt-page .meal-head', '.rt-page .announce',
        '.rt-page .rt-card', '.rt-page .food-card', '.rt-page .offer-card',
        '.rt-page .review-item', '.rt-page .gallery-grid > *',
        '.rt-page .qx-tile', '.rt-page .qx-step', '.rt-page .qx-steps-title', '.rt-page .qx-note',
        '.rt-page .menu-sec > h2', '.rt-page .o-item', '.rt-page .order-steps > *'
    ].join(',');

    function init() {
        intro();
        orbit(document.querySelector('.rt-page .om-hero'), 'in-om');
        orbit(document.querySelector('.rt-page .qx-hero'), 'in-qx');
        orbit(document.querySelector('.rt-page .rt-hero-x .cover'), 'in-cover');
        parallax();
        tilt();

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                e.target.classList.add('rv-in');
            });
        }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });

        // Once revealed, drop the classes so hover / tilt transforms work.
        document.addEventListener('animationend', function (e) {
            var t = e.target;
            if (t.classList && t.classList.contains('rv-in') && e.animationName === 'rtFlip3d') t.classList.remove('rv', 'rv-in');
        });

        var seen = new WeakSet();
        function scan() {
            var groupIndex = new Map();
            document.querySelectorAll(REVEAL).forEach(function (el) {
                if (seen.has(el)) return;
                if (el.closest('.modal')) return;
                seen.add(el);
                var parent = el.parentElement;
                var i = groupIndex.get(parent) || 0;
                groupIndex.set(parent, i + 1);
                el.style.setProperty('--rv-d', Math.min(i, 6) * 80 + 'ms');
                el.classList.add('rv');
                io.observe(el);
            });
        }
        scan();
        new MutationObserver(function (muts) {
            for (var k = 0; k < muts.length; k++) if (muts[k].addedNodes.length) { scan(); break; }
        }).observe(document.body, { childList: true, subtree: true });

        // Ripple on buttons / tiles.
        document.addEventListener('pointerdown', function (ev) {
            var t = ev.target.closest('.rt-page .btn, .rt-page .qx-tile, .rt-page .gx-opt, .rt-page .add-btn, .rt-page .tabbar a, .rt-page .cat-nav a, .rt-page .cart-bar');
            if (!t) return;
            var r = t.getBoundingClientRect();
            var s = document.createElement('span');
            var size = Math.max(r.width, r.height) * 1.4;
            s.className = 'rt-ripple';
            s.style.width = s.style.height = size + 'px';
            s.style.left = (ev.clientX - r.left - size / 2) + 'px';
            s.style.top = (ev.clientY - r.top - size / 2) + 'px';
            if (getComputedStyle(t).position === 'static') t.style.position = 'relative';
            t.classList.add('rt-ripple-host');
            t.appendChild(s);
            setTimeout(function () { s.remove(); }, 650);
        }, { passive: true });

        // Fly-to-cart on ADD / + inside a dish card (not inside the cart sheet).
        window.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-inc]');
            if (b && !b.closest('.modal')) flyToCart(b);
        }, true);

        // Cart badge / total bump whenever its text changes.
        document.querySelectorAll('.rt-page .cart-bar .cnt, .rt-page .cart-bar .amt').forEach(function (el) {
            new MutationObserver(function () {
                el.classList.remove('rt-bump'); void el.offsetWidth; el.classList.add('rt-bump');
            }).observe(el, { childList: true, characterData: true, subtree: true });
        });

        // Soft parallax on the hero cover while scrolling.
        var cover = document.querySelector('.rt-page .rt-hero .cover, .rt-page .qx-cover');
        if (cover) {
            var ticking = false;
            window.addEventListener('scroll', function () {
                if (ticking) return; ticking = true;
                requestAnimationFrame(function () {
                    cover.style.setProperty('--px', (Math.min(window.scrollY, 400) * 0.25) + 'px');
                    ticking = false;
                });
            }, { passive: true });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
