<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — FazzLab</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        ink: { 900: '#17100c', 800: '#241a14', 700: '#33251b' },
                        brand: { 300: '#fdba74', 400: '#fb923c', 500: '#f97316', 600: '#ea580c' },
                    },
                },
            },
        };
    </script>
    <style>
        body { background: #17100c; color: #f5f5f4; font-family: 'Plus Jakarta Sans', sans-serif; }
        .fs-card { background: #241a14; border: 1px solid rgba(249, 115, 22, 0.25); border-radius: 16px; }
        .fs-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #fdba74; }
        .fs-field { width: 100%; padding: 11px 13px; border-radius: 10px; border: 1px solid rgba(251, 146, 60, 0.35); background: #17100c; color: #f5f5f4; }
        .fs-field:focus { outline: none; border-color: #fb923c; box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.16); }
        .fs-button { display: inline-block; padding: 11px 18px; border-radius: 10px; background: #ea580c; color: #fff; font-weight: 700; text-align: center; }
        .fs-button:hover { background: #f97316; }
        .fs-button-secondary { display: inline-block; padding: 10px 16px; border-radius: 10px; border: 1px solid rgba(251, 146, 60, 0.4); color: #fdba74; font-weight: 600; text-align: center; }
        .fs-button-secondary:hover { background: rgba(249, 115, 22, 0.12); }
        .fs-alert-success { border-left: 4px solid #fdba74; background: rgba(249, 115, 22, 0.12); padding: 12px 16px; border-radius: 10px; }
        .fs-alert-warning { border-left: 4px solid #fb923c; background: rgba(251, 146, 60, 0.10); padding: 12px 16px; border-radius: 10px; }
        .fs-alert-error { border-left: 4px solid #f97316; background: rgba(249, 115, 22, 0.08); padding: 12px 16px; border-radius: 10px; }
        .fs-code { background: #17100c; border: 1px dashed rgba(253, 186, 116, 0.5); border-radius: 10px; padding: 10px 14px; letter-spacing: 0.08em; }
        @media print {
            body { background: #fff; color: #111; }
            .fs-no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased">
    @php
        $navLink = static fn (bool $active): string => $active
            ? 'rounded-lg px-3 py-2 bg-brand-500/15 font-semibold text-brand-300'
            : 'rounded-lg px-3 py-2 text-stone-300 hover:bg-brand-500/10 hover:text-brand-300';
    @endphp
    <header class="fs-no-print border-b border-brand-500/20 bg-ink-900/90">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4">
            <div class="flex items-center gap-3">
                <a href="/" class="text-lg font-extrabold tracking-tight text-brand-300">FazzLab<span class="text-stone-400">.</span></a>
                <span class="hidden border-l border-brand-500/30 pl-3 text-xs text-stone-500 sm:inline">Toko Server</span>
            </div>
            <nav aria-label="Navigasi toko" class="hidden items-center gap-1 text-sm lg:flex lg:gap-3">
                <a href="/" class="{{ $navLink(false) }}">Dashboard</a>
                <a href="/pricing" class="{{ $navLink(request()->is('pricing')) }}">Paket &amp; Harga</a>
                <a href="/giveaway" class="{{ $navLink(request()->is('giveaway*')) }}">Giveaway</a>
                @auth
                    <a href="/marketplace" class="{{ $navLink(request()->is('marketplace*')) }}">Rakit Server</a>
                    <a href="/orders" class="{{ $navLink(request()->is('orders*')) }}">Pesanan Saya</a>
                    <a href="/wallet" class="{{ $navLink(request()->is('wallet*')) }}">Saldo</a>
                    <a href="/billing" class="{{ $navLink(request()->is('billing*')) }}">Tagihan</a>
                    <a href="/pindah-vps" class="{{ $navLink(request()->is('pindah-vps*')) }}">Pindah VPS</a>
                    <a href="/blueprints" class="{{ $navLink(request()->is('blueprints*')) }}">Blueprint</a>
                    <a href="/timeline" class="{{ $navLink(request()->is('timeline*')) }}">Aktivitas</a>
                    <a href="/payment-methods" class="{{ $navLink(request()->is('payment-methods*')) }}">Metode Bayar</a>
                    <a href="/tickets" class="{{ $navLink(request()->is('tickets*')) }}">Tiket</a>
                @endauth
                <a href="/status" class="{{ $navLink(request()->is('status*')) }}">Status</a>
                <a href="/bantuan" class="{{ $navLink(request()->is('bantuan*')) }}">Bantuan</a>
            </nav>
            <div class="hidden items-center gap-2 text-sm lg:flex">
                @auth
                    <a href="/" class="fs-button-secondary text-xs">Kembali ke Dashboard →</a>
                @else
                    <a href="/auth/login" class="rounded-lg px-3 py-2 text-stone-300 hover:text-brand-300">Masuk</a>
                    <a href="/register" class="fs-button text-xs">Daftar</a>
                @endauth
            </div>
            <button id="fs-nav-toggle" type="button" aria-label="Buka menu navigasi" aria-controls="fs-nav-drawer" aria-expanded="false"
                class="rounded-lg border border-brand-500/30 p-2 text-brand-300 transition-colors hover:bg-brand-500/10 lg:hidden">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>
    </header>

    <div id="fs-nav-backdrop" class="fs-no-print pointer-events-none fixed inset-0 z-40 bg-black/60 opacity-0 transition-opacity duration-200" aria-hidden="true"></div>

    <aside id="fs-nav-drawer" role="dialog" aria-modal="true" aria-label="Menu navigasi"
        class="fs-no-print fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-brand-500/30 bg-ink-800 p-5 shadow-2xl transition-transform duration-200">
        <div class="flex items-center justify-between border-b border-brand-500/20 pb-4">
            <div>
                <p class="text-lg font-extrabold text-brand-300">FazzLab<span class="text-stone-400">.</span></p>
                <p class="mt-0.5 text-xs text-stone-500">Toko Server</p>
            </div>
            <button id="fs-nav-close" type="button" aria-label="Tutup menu navigasi"
                class="rounded-lg p-2 text-stone-400 transition-colors hover:bg-brand-500/10 hover:text-brand-300">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        </div>

        @auth
            <p class="mt-5 truncate text-xs text-stone-500">Masuk sebagai <span class="text-stone-300">{{ Auth::user()->username }}</span></p>
        @endauth

        <nav aria-label="Navigasi toko (drawer)" class="mt-3 flex flex-col gap-1 text-sm">
            <a href="/" class="block {{ $navLink(false) }}">Dashboard</a>
            <a href="/pricing" class="block {{ $navLink(request()->is('pricing')) }}">Paket &amp; Harga</a>
            <a href="/giveaway" class="block {{ $navLink(request()->is('giveaway*')) }}">Giveaway</a>
            @auth
                <a href="/marketplace" class="block {{ $navLink(request()->is('marketplace*')) }}">Rakit Server</a>
                <a href="/orders" class="block {{ $navLink(request()->is('orders*')) }}">Pesanan Saya</a>
                <a href="/wallet" class="block {{ $navLink(request()->is('wallet*')) }}">Saldo</a>
                <a href="/billing" class="block {{ $navLink(request()->is('billing*')) }}">Tagihan</a>
                <a href="/pindah-vps" class="block {{ $navLink(request()->is('pindah-vps*')) }}">Pindah VPS</a>
                <a href="/blueprints" class="block {{ $navLink(request()->is('blueprints*')) }}">Blueprint</a>
                <a href="/timeline" class="block {{ $navLink(request()->is('timeline*')) }}">Aktivitas</a>
                <a href="/payment-methods" class="block {{ $navLink(request()->is('payment-methods*')) }}">Metode Bayar</a>
                <a href="/tickets" class="block {{ $navLink(request()->is('tickets*')) }}">Tiket</a>
            @endauth
            <a href="/status" class="block {{ $navLink(request()->is('status*')) }}">Status</a>
            <a href="/bantuan" class="block {{ $navLink(request()->is('bantuan*')) }}">Bantuan</a>
        </nav>

        <div class="mt-auto border-t border-brand-500/20 pt-4 text-sm">
            @auth
                <a href="/" class="fs-button-secondary block text-center text-xs">Kembali ke Dashboard →</a>
            @else
                <a href="/auth/login" class="block rounded-lg px-3 py-2 text-center text-stone-300 hover:text-brand-300">Masuk</a>
                <a href="/register" class="fs-button mt-2 block text-center text-xs">Daftar</a>
            @endauth
        </div>
    </aside>

    <main class="min-h-screen px-4 py-10">
        <div class="mx-auto max-w-6xl">
            @if (session('success'))
                <div class="fs-alert-success mb-6 text-sm">{{ session('success') }}</div>
            @endif

            @if (session('warning'))
                <div class="fs-alert-warning mb-6 text-sm">{{ session('warning') }}</div>
            @endif

            @if (session('error'))
                <div class="fs-alert-error mb-6 text-sm">{{ session('error') }}</div>
            @endif

            @if (session('info'))
                <div class="fs-alert-success mb-6 text-sm">{{ session('info') }}</div>
            @endif

            @if ($errors->any())
                <div class="fs-alert-error mb-6 text-sm">
                    <strong>Periksa kembali isian Anda:</strong>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="fs-no-print border-t border-brand-500/20 px-4 py-6 text-center text-xs text-stone-500">
        © {{ date('Y') }} FazzLab — server terjangkau untuk pelajar dan hobbyist.
    </footer>

    <script>
        (() => {
            const toggle = document.getElementById('fs-nav-toggle');
            const drawer = document.getElementById('fs-nav-drawer');
            const backdrop = document.getElementById('fs-nav-backdrop');
            const close = document.getElementById('fs-nav-close');

            if (!toggle || !drawer || !backdrop || !close) {
                return;
            }

            const setOpen = (open) => {
                drawer.classList.toggle('translate-x-0', open);
                drawer.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('opacity-100', open);
                backdrop.classList.toggle('opacity-0', !open);
                backdrop.classList.toggle('pointer-events-auto', open);
                backdrop.classList.toggle('pointer-events-none', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', open);

                if (open) {
                    close.focus();
                }
            };

            toggle.addEventListener('click', () => setOpen(true));
            close.addEventListener('click', () => {
                setOpen(false);
                toggle.focus();
            });
            backdrop.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                    setOpen(false);
                    toggle.focus();
                }
            });
            drawer.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setOpen(false));
            });
        })();
    </script>
</body>
</html>
