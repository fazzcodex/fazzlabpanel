<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — FazzLab</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ea580c">
    <meta name="description" content="FazzLab — panel hosting dan toko server untuk pelajar.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        ink: { 900: '#17100c', 800: '#241a14', 700: '#1f1711' },
                        brand: { 300: '#fdba74', 400: '#fb923c', 500: '#f97316', 600: '#ea580c' },
                    },
                },
            },
        };
    </script>
    <style>
        body {
            background: #17100c;
            color: #f5f5f4;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .auth-shell { overflow-x: hidden; }
        .auth-brand { background: #1f1711; }
        .auth-card {
            background: #241a14;
            border: 2px solid #ea580c;
            border-radius: 0;
            box-shadow: 5px 5px 0 #ea580c;
        }
        .auth-field {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #7c2d12;
            border-radius: 0;
            background: #17100c;
            color: #f5f5f4;
            box-shadow: none;
        }
        .auth-field::placeholder { color: #78716c; }
        .auth-field:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 3px 3px 0 #ea580c;
        }
        .auth-field:disabled { opacity: 0.65; }
        .auth-label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #fdba74;
        }
        .auth-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 12px 18px;
            border: 2px solid #ea580c;
            border-radius: 0;
            background: #ea580c;
            color: #fff;
            font-weight: 700;
            text-align: center;
            box-shadow: 3px 3px 0 #17100c;
            transition: background 150ms ease;
        }
        .auth-button:hover { background: #f97316; }
        .auth-button-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border: 2px solid #ea580c;
            border-radius: 0;
            color: #fdba74;
            font-weight: 600;
            box-shadow: 3px 3px 0 #ea580c;
        }
        .auth-button-secondary:hover { background: rgba(249, 115, 22, 0.12); }
        .auth-alert {
            padding: 12px 14px;
            border-left: 4px solid #ea580c;
            background: rgba(249, 115, 22, 0.1);
            color: #fed7aa;
            font-size: 13px;
            line-height: 1.5;
        }
        .auth-error { margin-top: 6px; font-size: 12px; color: #fca5a5; }
        .auth-link { color: #fdba74; font-weight: 600; text-decoration: none; }
        .auth-link:hover { color: #fb923c; }
    </style>
</head>
<body class="min-h-screen font-sans antialiased">
    <div class="auth-shell min-h-screen">
        <div class="mx-auto flex min-h-screen w-full max-w-screen-2xl flex-col lg:flex-row">
            <section class="auth-brand hidden flex-col justify-between border-b-2 border-brand-600/60 px-8 py-12 lg:flex lg:border-b-0 lg:border-r-2 xl:px-16">
                <div>
                    <div class="flex items-center gap-4">
                        <img src="/assets/svgs/fazzlab.svg" alt="FazzLab" class="block w-32">
                        <span class="h-8 w-0.5 bg-brand-500"></span>
                        <span class="text-xs font-semibold text-brand-400">Panel Server</span>
                    </div>

                    <div class="mt-16 max-w-lg">
                        <h2 class="text-3xl font-bold leading-snug text-stone-50 xl:text-4xl">
                            Server dan domain,<br><span class="text-brand-400">satu panel saja.</span>
                        </h2>
                        <p class="mt-4 text-sm leading-relaxed text-stone-400">
                            Kelola server, domain, dan tagihan FazzLab tanpa perlu berpindah tempat.
                        </p>
                    </div>

                    <ul class="mt-10 max-w-lg space-y-3">
                        @foreach ([
                            'Server dibuat otomatis setelah pembayaran',
                            'Subdomain dan SSL langsung aktif',
                            'Harga mulai Rp5.000 per bulan',
                        ] as $item)
                            <li class="flex items-start gap-3 text-sm text-stone-300">
                                <span class="mt-2 h-2 w-2 flex-none bg-brand-500"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-12 flex items-center gap-3 border-2 border-brand-600/60 px-4 py-3" style="box-shadow: 4px 4px 0 #ea580c;">
                    <span class="h-2.5 w-2.5 flex-none bg-brand-500"></span>
                    <p class="text-xs font-semibold text-stone-200">Sistem berjalan normal</p>
                </div>
            </section>

            <section class="flex w-full flex-1 flex-col items-center justify-center px-5 py-8 sm:px-10 lg:max-w-[640px] lg:py-12">
                <div class="mb-8 flex w-full max-w-[430px] items-center justify-between gap-4 lg:hidden">
                    <img src="/assets/svgs/fazzlab.svg" alt="FazzLab" class="block w-28 flex-none">
                    @unless (request()->is('auth/login'))
                        <a href="/auth/login" class="auth-link text-xs no-underline">&larr; Masuk</a>
                    @endunless
                </div>

                <div class="w-full max-w-[430px]">
                    @if (session('success'))
                        <div class="auth-alert mb-5">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="auth-alert mb-5" style="border-left-color:#ef4444;background:rgba(239,68,68,.10);color:#fecaca;">{{ session('error') }}</div>
                    @endif
                    @yield('content')
                </div>

                <footer class="mt-8 w-full max-w-[430px] text-center text-xs text-stone-500">
                    <p>&copy; {{ date('Y') }} FazzLab &middot; Platform hosting pelajar</p>
                    <p class="mt-2">
                        <a href="/bantuan" class="auth-link no-underline">Bantuan</a>
                    </p>
                </footer>
            </section>
        </div>
    </div>
</body>
</html>
