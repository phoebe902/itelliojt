<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Overview' }} · IntelliOJT</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
        <x-sidebar />

        {{-- Dim the page behind the menu on small screens --}}
        <div x-cloak x-show="navOpen" x-transition.opacity @click="navOpen = false" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <x-topbar />

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <x-hub-tabs />

                {{ $slot }}
            </main>
        </div>
    </div>
    <x-ui-feedback />

    {{-- Filter forms (GET forms with a search box) apply themselves: typing searches after a short pause, and dropdowns/dates apply on change --}}
    <script>
        (function () {
            const KEY = 'autofilter:' + location.pathname;
            const forms = [...document.querySelectorAll('form[method="GET" i], form:not([method])')]
                .filter(f => f.querySelector('input[type="search"][name]'));

            forms.forEach(form => {
                let timer;
                const go = () => {
                    const box = form.querySelector('input[type="search"][name]');
                    try { sessionStorage.setItem(KEY, JSON.stringify({ name: box.name, pos: box.selectionStart })); } catch (e) {}
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                };
                form.addEventListener('input', e => {
                    if (e.target.matches('input[type="search"]')) { clearTimeout(timer); timer = setTimeout(go, 400); }
                });
                form.addEventListener('change', e => {
                    if (e.target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) go();
                });
                form.addEventListener('submit', () => clearTimeout(timer));
                // The submit button is no longer needed (Enter still works)
                form.querySelectorAll('button:not([type="button"]):not([data-keep]), button[type="submit"]:not([data-keep])').forEach(b => b.classList.add('hidden'));
            });

            // After the page reloads with the results, put the cursor back where the person was typing
            try {
                const saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
                sessionStorage.removeItem(KEY);
                if (saved) {
                    const box = document.querySelector('input[type="search"][name="' + saved.name + '"]');
                    if (box) { box.focus(); const n = Math.min(saved.pos ?? box.value.length, box.value.length); box.setSelectionRange(n, n); }
                }
            } catch (e) {}
        })();
    </script>
</body>
</html>