<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'SANTOSo') }}</title>

    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="/icons/favicon-32.png?v=2">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0e2859">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SANTOSo">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

    <style>
        @font-face{font-family:"Cormorant Garamond";font-style:normal;font-weight:700;font-display:swap;src:url("/fonts/cormorant-garamond-latin-700-normal.woff2") format("woff2")}
        /* Layar pembuka berlogo (muncul sekali per sesi) */
        #splash{position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:22px;background:radial-gradient(ellipse at 50% 38%,#1a4290 0%,#0e2859 55%,#0a1d45 100%);color:#fff;transition:opacity .5s ease,visibility .5s;animation:sp-paksa .5s ease 4.5s forwards}
        #splash.selesai{opacity:0;visibility:hidden}
        #splash .sp-wrap{position:relative;width:96px;height:122px;overflow:hidden;animation:sp-masuk .9s cubic-bezier(.2,.8,.2,1) both}
        #splash .sp-mark{width:100%;height:100%;display:block;filter:drop-shadow(0 8px 22px rgba(0,0,0,.35))}
        #splash .sp-kilau{position:absolute;inset:0;background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.75) 50%,transparent 65%);transform:translateX(-120%);animation:sp-kilau 1s ease .9s forwards;mix-blend-mode:overlay}
        #splash .sp-kata{font-family:'Cormorant Garamond',Georgia,'Times New Roman',serif;font-weight:700;font-size:34px;letter-spacing:.14em;line-height:1;display:flex}
        #splash .sp-kata span{opacity:0;transform:translateY(10px);animation:sp-huruf .6s ease forwards}
        #splash .sp-kata .o{text-transform:none}
        #splash .sp-sub{font-family:Inter,system-ui,sans-serif;font-size:10px;letter-spacing:.32em;text-transform:uppercase;color:#d6e0f5;opacity:0;animation:sp-huruf .7s ease 1.35s forwards}
        #splash .sp-garis{width:46px;height:2px;border-radius:2px;background:#d79a1e;transform:scaleX(0);animation:sp-garis .6s ease 1.15s forwards}
        @keyframes sp-masuk{from{opacity:0;transform:scale(.72) translateY(8px)}to{opacity:1;transform:none}}
        @keyframes sp-kilau{to{transform:translateX(120%)}}
        @keyframes sp-huruf{to{opacity:1;transform:none}}
        @keyframes sp-garis{to{transform:scaleX(1)}}
        @keyframes sp-paksa{to{opacity:0;visibility:hidden}}
        @media (prefers-reduced-motion:reduce){#splash *{animation-duration:.01s!important;animation-delay:0s!important}}
    </style>

    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased">
    <div id="splash" role="presentation">
        <div class="sp-wrap"><svg class="sp-mark" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="216 134 592 756"><path fill="#ffffff" fill-rule="evenodd" d="M221.0 557.8 L220.5 558.8 L220.5 669.0 L221.0 677.2 L223.2 689.5 L228.0 703.8 L234.5 716.5 L242.8 728.0 L254.2 739.5 L266.8 748.5 L466.2 863.8 L468.5 864.2 L477.8 854.5 L485.2 845.5 L500.5 823.8 L510.5 804.2 L514.5 793.2 L516.8 784.8 L518.5 772.5 L518.5 763.2 L516.5 749.8 L514.0 741.8 L510.5 734.0 L506.5 727.2 L502.0 721.2 L488.2 707.5 L480.0 701.2 L470.8 695.5 L231.5 563.0ZM220.8 291.0 L220.5 405.2 L222.0 422.8 L225.0 436.8 L232.0 456.8 L241.0 473.5 L252.5 489.2 L266.8 503.5 L276.5 511.2 L284.2 516.5 L514.2 644.0 L530.8 654.0 L548.0 666.8 L562.8 681.0 L573.0 693.8 L577.5 700.8 L582.0 709.5 L585.8 719.2 L588.8 731.2 L590.0 741.2 L590.0 753.8 L589.0 762.8 L586.8 773.5 L581.0 790.8 L571.8 809.8 L561.0 826.8 L553.0 837.8 L534.0 860.0 L518.8 875.8 L509.2 884.2 L508.8 885.5 L521.8 878.5 L709.0 770.5 L720.2 762.8 L732.8 751.2 L740.8 741.5 L746.8 732.2 L752.0 721.8 L756.0 711.2 L759.8 697.0 L761.5 684.8 L762.2 672.5 L762.0 658.5 L760.8 646.2 L758.0 632.5 L754.8 621.8 L750.8 612.0 L744.5 600.0 L738.2 590.5 L730.8 581.2 L721.0 571.5 L710.5 563.0 L696.2 554.2 L645.5 526.5 L222.0 290.8ZM358.8 137.8 L360.0 152.5 L363.2 166.8 L367.0 177.8 L373.0 189.8 L380.2 200.2 L388.8 209.5 L396.2 215.5 L402.8 219.8 L410.5 223.5 L411.0 224.5 L401.5 227.5 L389.0 232.8 L380.5 237.2 L368.5 245.0 L358.0 252.8 L344.8 264.2 L333.8 275.2 L326.0 284.0 L326.0 285.0 L344.5 282.8 L361.5 282.5 L370.5 283.0 L378.0 284.2 L370.2 291.8 L360.2 303.5 L352.2 315.8 L347.2 325.8 L520.8 422.5 L522.5 422.0 L528.5 413.0 L540.0 398.5 L554.5 383.8 L571.0 370.2 L587.2 360.0 L607.8 350.2 L616.8 347.0 L628.8 343.8 L651.0 340.0 L672.8 339.8 L673.2 340.2 L663.5 343.0 L651.8 347.0 L634.0 355.0 L619.0 364.2 L605.0 375.8 L599.0 382.0 L591.0 392.0 L582.2 406.2 L575.0 423.2 L570.0 441.5 L569.0 447.5 L569.8 449.8 L643.5 491.0 L648.5 493.2 L648.5 492.2 L638.8 473.2 L633.0 457.5 L629.0 438.2 L628.5 421.0 L630.8 407.5 L636.0 394.2 L639.8 388.0 L643.5 383.2 L653.0 374.2 L661.0 368.8 L668.5 364.8 L677.0 361.2 L688.5 357.8 L702.8 355.0 L714.0 353.8 L727.5 353.8 L735.5 355.0 L742.0 357.0 L748.8 360.5 L754.2 364.8 L760.2 371.5 L764.0 378.0 L767.2 386.5 L770.2 402.2 L771.8 401.2 L778.8 392.0 L788.5 376.2 L794.0 365.2 L798.8 352.8 L801.8 340.8 L803.2 327.2 L802.8 315.8 L800.5 305.0 L797.5 296.8 L792.8 288.0 L786.5 279.8 L778.2 271.5 L769.8 264.8 L760.2 258.8 L749.0 253.0 L737.8 248.2 L722.2 243.0 L709.2 239.8 L708.0 238.5 L704.8 230.5 L698.5 218.8 L690.0 206.8 L684.5 200.5 L676.0 192.5 L669.2 187.2 L660.0 181.5 L648.5 176.0 L633.8 171.0 L615.0 167.0 L591.2 164.0 L570.2 162.8 L542.5 162.2 L463.8 164.2 L449.8 163.8 L429.2 161.8 L408.8 158.0 L387.8 151.8 L374.0 146.0 L360.0 137.8ZM538.5 237.5 L543.2 236.0 L562.8 234.0 L583.8 235.2 L600.8 239.0 L621.8 246.8 L634.0 250.5 L649.5 253.8 L663.2 254.8 L663.5 255.5 L660.8 257.5 L649.0 262.8 L636.8 265.8 L630.8 266.2 L623.2 273.5 L615.5 277.8 L607.0 279.8 L600.2 279.5 L589.8 276.0 L584.5 272.5 L580.8 269.0 L575.0 261.0 L573.0 256.8 L570.5 248.8 L569.8 248.0 L557.5 243.0 L540.5 238.5Z"/></svg><div class="sp-kilau"></div></div>
        <div class="sp-kata"><span style="animation-delay:0.55s">S</span><span style="animation-delay:0.63s">A</span><span style="animation-delay:0.71s">N</span><span style="animation-delay:0.79s">T</span><span style="animation-delay:0.87s">O</span><span style="animation-delay:0.95s">S</span><span class=o style="animation-delay:1.03s">o</span></div>
        <div class="sp-garis"></div>
        <div class="sp-sub">SMA Negeri 1 Turen</div>
    </div>
    <script>
        (function () {
            var el = document.getElementById('splash');
            var sudah = false;
            try { sudah = sessionStorage.getItem('santoso_splash') === '1'; } catch (e) {}
            if (sudah) { el.parentNode.removeChild(el); return; }
            try { sessionStorage.setItem('santoso_splash', '1'); } catch (e) {}
            var mulai = Date.now();
            function tutup() {
                var sisa = Math.max(0, 2000 - (Date.now() - mulai));
                setTimeout(function () {
                    el.classList.add('selesai');
                    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 600);
                }, sisa);
            }
            if (document.readyState === 'complete') tutup(); else window.addEventListener('load', tutup);
        })();
    </script>
    @inertia
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>
</body>
</html>
