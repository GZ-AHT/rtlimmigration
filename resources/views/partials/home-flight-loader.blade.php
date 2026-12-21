<div
    id="rtl-flight-loader"
    style="
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: 24px;
        background: linear-gradient(180deg, #eff5fc 0%, #f7f9fc 55%, #f6f3ee 100%);
        color: #191b20;
        font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        opacity: 1;
        transform: scale(1);
        transition: opacity 0.45s ease-out, transform 0.45s ease-out;
    "
    role="status"
    aria-live="polite"
    aria-label="Loading homepage"
>
    <div
        style="
            position: absolute;
            top: -110px;
            left: 50%;
            width: 520px;
            height: 520px;
            transform: translateX(-50%);
            border-radius: 9999px;
            background: rgba(186, 230, 253, 0.45);
            filter: blur(110px);
            pointer-events: none;
        "
        aria-hidden="true"
    ></div>
    <div
        style="
            position: absolute;
            bottom: -120px;
            right: 25%;
            width: 380px;
            height: 380px;
            border-radius: 9999px;
            background: rgba(215, 25, 32, 0.1);
            filter: blur(110px);
            pointer-events: none;
        "
        aria-hidden="true"
    ></div>

    <svg
        viewBox="0 0 180 70"
        width="120"
        height="47"
        class="rtl-fl-cloud rtl-fl-cloud-1"
        style="position: absolute; top: 14%; left: 6%; width: 120px; height: auto; color: rgba(255, 255, 255, 0.9); pointer-events: none;"
        aria-hidden="true"
    >
        <path fill="#ffffff" d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z" />
    </svg>
    <svg
        viewBox="0 0 180 70"
        width="105"
        height="41"
        class="rtl-fl-cloud rtl-fl-cloud-2"
        style="position: absolute; top: 24%; right: 8%; width: 105px; height: auto; opacity: 0.8; color: #ffffff; pointer-events: none;"
        aria-hidden="true"
    >
        <path fill="#ffffff" d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z" />
    </svg>
    <svg
        viewBox="0 0 180 70"
        width="96"
        height="37"
        class="rtl-fl-cloud rtl-fl-cloud-3"
        style="position: absolute; bottom: 18%; left: 12%; width: 96px; height: auto; opacity: 0.82; color: #ffffff; pointer-events: none;"
        aria-hidden="true"
    >
        <path fill="#ffffff" d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z" />
    </svg>

    <div class="rtl-fl-stage" style="position: relative; width: 360px; height: 120px; transform-origin: center;">
        <svg viewBox="0 0 360 120" width="360" height="120" style="overflow: visible; display: block;" aria-hidden="true">
            <path d="M 24 94 Q 180 6 336 94" fill="none" stroke="rgba(25,27,32,0.12)" stroke-width="2" stroke-dasharray="5 6" />
            <path d="M 24 94 Q 180 6 336 94" fill="none" stroke="#d71920" stroke-width="2.5" stroke-linecap="round" class="rtl-fl-trail" />
            <circle cx="24" cy="94" r="5" fill="#191b20" />
            <circle cx="24" cy="94" r="10" fill="rgba(25,27,32,0.12)" />
            <circle id="rtl-fl-dest" cx="336" cy="94" r="6" fill="#d71920" />
            <circle id="rtl-fl-dest-ring" cx="336" cy="94" r="12" fill="rgba(215,25,32,0.18)" />
        </svg>
        <div
            class="rtl-fl-plane"
            style="
                position: absolute;
                top: 0;
                left: 0;
                width: 36px;
                height: 36px;
                color: #d71920;
                filter: drop-shadow(0 6px 14px rgba(215, 25, 32, 0.35));
                offset-path: path('M 24 94 Q 180 6 336 94');
                offset-distance: 0%;
                offset-rotate: auto 90deg;
                transition: offset-distance 1.1s cubic-bezier(0.22, 1, 0.36, 1);
                pointer-events: none;
            "
            aria-hidden="true"
        >
            <svg viewBox="0 0 24 24" width="36" height="36" fill="#d71920">
                <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5Z" />
            </svg>
        </div>
    </div>

    <p style="margin: 16px 0 0; font-size: 11px; font-weight: 700; letter-spacing: 0.26em; color: #d71920; text-transform: uppercase;">
        RTL Immigration
    </p>
    <p id="rtl-fl-status" style="margin: 6px 0 0; font-size: 18px; font-weight: 600; letter-spacing: -0.01em; color: #191b20; text-align: center;">
        Preparing your global journey…
    </p>
    <div style="margin-top: 16px; width: 192px; height: 4px; overflow: hidden; border-radius: 9999px; background: rgba(25, 27, 32, 0.1);" aria-hidden="true">
        <div class="rtl-fl-bar-fill" style="width: 0%; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #d71920, #ff6b6b); transition: width 1.1s ease-out;"></div>
    </div>
</div>

<script>
    (function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var el = document.getElementById('rtl-flight-loader');
        if (!el) return;

        var shownAt = 0;
        var isShown = false;
        var isDone = false;

        var threshold = setTimeout(function () {
            if (document.readyState === 'complete' || isDone) return;
            isShown = true;
            shownAt = Date.now();
            el.style.display = 'flex';
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    el.classList.add('is-flying');
                });
            });
        }, 300);

        function finish() {
            if (isDone) return;
            isDone = true;
            clearTimeout(threshold);

            if (!isShown) {
                el.remove();
                return;
            }

            var wait = Math.max(0, 1100 - (Date.now() - shownAt));
            setTimeout(function () {
                var status = document.getElementById('rtl-fl-status');
                var dest = document.getElementById('rtl-fl-dest');
                var ring = document.getElementById('rtl-fl-dest-ring');
                if (status) status.textContent = 'Cleared for takeoff';
                if (dest) dest.setAttribute('fill', '#16a34a');
                if (ring) ring.setAttribute('fill', 'rgba(22,163,74,0.22)');

                setTimeout(function () {
                    el.style.pointerEvents = 'none';
                    el.style.opacity = '0';
                    el.style.transform = 'scale(1.02)';
                    setTimeout(function () {
                        el.remove();
                    }, 460);
                }, 260);
            }, wait);
        }

        if (document.readyState === 'complete') {
            finish();
        } else {
            window.addEventListener('load', finish, { once: true });
            setTimeout(finish, 4500);
        }
    })();
</script>
