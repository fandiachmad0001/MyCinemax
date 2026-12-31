/* Liquid metaball background: blob cairan mengikuti pointer (mouse/sentuhan)
   dengan spring lag, dan bergerak mandiri mengikuti loop saat idle.
   Digambar pada resolusi internal kecil lalu diskalakan CSS agar murah
   sekaligus terlihat cair. Warna mengikuti data-theme (night/light). */
(function () {
    var canvas = document.getElementById('liquid-canvas');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');

    var mqReduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var mqCoarse = window.matchMedia('(pointer: coarse)');

    var W = 0, H = 0, blobs = [], rafId = null, lastFrame = 0;
    var pointer = { x: -9999, y: -9999, last: 0, down: false, boost: 0 };

    function palette() {
        var light = document.documentElement.dataset.theme === 'light';
        return light
            ? { alpha: 0.13, boost: 0.18, colors: ['146,124,92', '105,102,96', '170,143,105'] }
            : { alpha: 0.20, boost: 0.28, colors: ['129,140,248', '45,212,191', '167,139,250'] };
    }

    function resize() {
        var coarse = mqCoarse.matches;
        var targetW = Math.round(Math.min(coarse ? 360 : 560, window.innerWidth * (coarse ? 0.6 : 0.45)));
        canvas.width = Math.max(160, targetW);
        canvas.height = Math.max(120, Math.round(canvas.width * (window.innerHeight / Math.max(1, window.innerWidth))));
        W = canvas.width; H = canvas.height;
        seedBlobs();
        if (mqReduced.matches) draw(performance.now());
    }

    function seedBlobs() {
        var count = mqCoarse.matches ? 4 : 7;
        blobs = [];
        for (var i = 0; i < count; i++) {
            var t = i / count;
            blobs.push({
                x: W * (0.2 + 0.6 * t),
                y: H * (0.3 + 0.4 * Math.sin(i * 1.7)),
                vx: 0, vy: 0,
                rFrac: 0.13 + (i % 3) * 0.035,
                stiffness: 0.018 + (i % 4) * 0.008,
                orbit: 26 + (i % 3) * 20,
                phase: i * 1.37
            });
        }
    }

    function idleTarget(blob, now) {
        var t = now * 0.00016;
        return {
            x: W * 0.5 + Math.sin(t + blob.phase) * W * 0.34 + Math.sin(t * 0.37 + blob.phase * 2) * W * 0.08,
            y: H * 0.5 + Math.cos(t * 0.83 + blob.phase) * H * 0.30
        };
    }

    function step(now) {
        var following = now - pointer.last < 3000 && pointer.x > -9998;
        for (var i = 0; i < blobs.length; i++) {
            var b = blobs[i], tx, ty;
            if (following) {
                tx = pointer.x + Math.cos(now * 0.001 + b.phase) * b.orbit;
                ty = pointer.y + Math.sin(now * 0.0013 + b.phase) * b.orbit;
            } else {
                var idle = idleTarget(b, now);
                tx = idle.x; ty = idle.y;
            }
            b.vx += (tx - b.x) * b.stiffness;
            b.vy += (ty - b.y) * b.stiffness;
            b.vx *= 0.82; b.vy *= 0.82;
            b.x += b.vx; b.y += b.vy;
        }
        pointer.boost += ((pointer.down ? 1 : 0) - pointer.boost) * 0.08;
    }

    function draw(now) {
        var pal = palette();
        ctx.clearRect(0, 0, W, H);
        for (var i = 0; i < blobs.length; i++) {
            var b = blobs[i];
            var r = (W * b.rFrac) * (1 + 0.10 * Math.sin(now * 0.001 + b.phase) + pointer.boost * 0.35);
            var grad = ctx.createRadialGradient(b.x, b.y, 0, b.x, b.y, r);
            var c = pal.colors[i % pal.colors.length];
            var a = pal.alpha + pointer.boost * pal.boost * 0.25;
            grad.addColorStop(0, 'rgba(' + c + ',' + a + ')');
            grad.addColorStop(0.55, 'rgba(' + c + ',' + (a * 0.55) + ')');
            grad.addColorStop(1, 'rgba(' + c + ',0)');
            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(b.x, b.y, r, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function frame(now) {
        rafId = requestAnimationFrame(frame);
        if (mqCoarse.matches && now - lastFrame < 33) return; /* ~30 fps di mobile */
        lastFrame = now;
        step(now);
        draw(now);
    }

    function start() {
        if (mqReduced.matches || rafId !== null) return;
        rafId = requestAnimationFrame(frame);
    }
    function stop() {
        if (rafId !== null) cancelAnimationFrame(rafId);
        rafId = null;
    }

    window.addEventListener('pointermove', function (e) {
        pointer.x = (e.clientX / Math.max(1, window.innerWidth)) * W;
        pointer.y = (e.clientY / Math.max(1, window.innerHeight)) * H;
        pointer.last = performance.now();
    }, { passive: true });
    window.addEventListener('pointerdown', function () { pointer.down = true; }, { passive: true });
    window.addEventListener('pointerup', function () { pointer.down = false; }, { passive: true });
    window.addEventListener('pointercancel', function () { pointer.down = false; }, { passive: true });

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(resize, 150);
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop(); else start();
    });

    if (mqReduced.addEventListener) {
        mqReduced.addEventListener('change', function () {
            if (mqReduced.matches) { stop(); draw(performance.now()); } else { start(); }
        });
    }

    /* Warna mengikuti pergantian tema DaisyUI */
    new MutationObserver(function () {
        if (mqReduced.matches) draw(performance.now());
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    resize();
    start();
})();
