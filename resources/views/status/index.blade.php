<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Layanan — FazzLab</title>
    <meta name="theme-color" content="#ea580c">
    <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
            colors: { ink: { 900:'#17100c', 800:'#241a14' }, brand: { 300:'#fdba74', 400:'#fb923c', 500:'#f97316', 600:'#ea580c' } },
        } } };
    </script>
    <style>
        body { background: #17100c; color: #f5f5f4; }
        .st-card { background: #241a14; border: 2px solid #ea580c; box-shadow: 4px 4px 0 #ea580c; }
        .st-field { width: 100%; padding: 10px 12px; border: 2px solid #7c2d12; background: #17100c; color: #f5f5f4; }
        .st-field:focus { outline: none; border-color: #f97316; }
        .st-button { padding: 10px 16px; border: 2px solid #ea580c; background: #ea580c; color: #fff; font-weight: 700; }
        .st-timeline { border-left: 2px solid #ea580c; padding-left: 16px; }
        .st-timeline li { position: relative; padding: 0 0 16px 0; }
        .st-timeline li:last-child { padding-bottom: 0; }
        .st-timeline li::before { content: ''; position: absolute; left: -21px; top: 3px; width: 8px; height: 8px; background: #f97316; }
    </style>
</head>
<body class="min-h-screen font-sans antialiased">
    <div class="mx-auto max-w-4xl px-5 py-12">
        <a href="/pricing" class="text-xs font-semibold text-brand-400 no-underline">&larr; FazzLab</a>

        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-stone-50">Status Layanan</h1>
                <p class="mt-2 text-sm text-stone-400">Kondisi panel, server, domain, dan pembayaran FazzLab.</p>
            </div>
            @php
                $label = match ($overall) { 'operational' => 'Semua sistem normal', 'degraded' => 'Gangguan sebagian', default => 'Gangguan berlangsung' };
                $color = match ($overall) { 'operational' => '#fdba74', 'degraded' => '#fbbf24', default => '#f87171' };
            @endphp
            <div class="st-card flex items-center gap-3 px-4 py-3">
                <span class="h-2.5 w-2.5" style="background: {{ $color }}"></span>
                <span class="text-sm font-semibold" style="color: {{ $color }}">{{ $label }}</span>
            </div>
        </div>

        <section class="st-card mt-10 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-brand-300">Uptime 30 hari terakhir</h2>
                <span class="text-xs text-stone-500">Per hari: hijau = normal, kuning = terganggu, merah = mati</span>
            </div>
            <div class="mt-5 flex items-end gap-[3px]" aria-label="Riwayat uptime 30 hari">
                @foreach ($uptimeHistory as $day)
                    <div class="group relative flex-1" title="{{ $day['day'] }}: {{ $day['status'] === 'operational' ? 'Normal' : ($day['status'] === 'degraded' ? 'Terganggu' : 'Mati') }}">
                        <div class="h-10 w-full" style="background: {{ $day['status'] === 'operational' ? '#22c55e' : ($day['status'] === 'degraded' ? '#fbbf24' : '#f87171') }}"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-[10px] text-stone-600">
                <span>{{ $uptimeHistory[0]['day'] ?? '' }}</span>
                <span>Hari ini</span>
            </div>
        </section>

        <section class="st-card mt-10 p-6">
            <h2 class="text-sm font-bold text-brand-300">Komponen</h2>
            <ul class="mt-5 divide-y divide-brand-500/20">
                @foreach ($checks as $check)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-stone-100">{{ $check->name }}</p>
                            <p class="text-xs text-stone-500">{{ $check->category }} @if ($check->response_ms !== null) &middot; {{ $check->response_ms }} ms @endif</p>
                        </div>
                        <span class="text-xs font-semibold uppercase" style="color: {{ $check->status === 'operational' ? '#fdba74' : ($check->status === 'degraded' ? '#fbbf24' : '#f87171') }}">
                            {{ $check->status === 'operational' ? 'Normal' : ($check->status === 'degraded' ? 'Gangguan' : 'Matikan') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mt-10">
            <h2 class="mb-5 text-sm font-bold text-brand-300">Riwayat Insiden &amp; Timeline</h2>
            @forelse ($incidents as $incident)
                @php
                    $severityColor = match ($incident->severity) { 'critical' => '#f87171', 'major' => '#fbbf24', default => '#fdba74' };
                    $updates = $timelines[$incident->id] ?? collect();
                @endphp
                <div class="st-card mb-4 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-stone-100">{{ $incident->title }}</p>
                        <span class="text-xs text-stone-500">{{ $incident->started_at?->format('d M Y H:i') }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                        <span class="font-semibold uppercase" style="color: {{ $severityColor }}">{{ $incident->severity }}</span>
                        <span class="text-stone-500">Status: {{ strtoupper($incident->status) }}</span>
                        @if ($incident->affected)
                            <span class="text-stone-500">Terdampak: {{ $incident->affected }}</span>
                        @endif
                        @if ($incident->check)
                            <span class="text-stone-500">Komponen: {{ $incident->check->name }}</span>
                        @endif
                        @if ($incident->resolved_at)
                            <span class="text-brand-300">Selesai {{ $incident->resolved_at->format('d M Y H:i') }}</span>
                        @endif
                    </div>
                    @if ($incident->description)
                        <p class="mt-2 text-sm text-stone-400">{{ $incident->description }}</p>
                    @endif

                    @if ($updates->isNotEmpty())
                        <ol class="st-timeline mt-4">
                            @foreach ($updates as $update)
                                <li>
                                    <p class="text-[11px] font-bold uppercase text-brand-400">
                                        {{ strtoupper($update->status) }} &middot; {{ $update->created_at?->format('d M Y H:i') }}
                                    </p>
                                    @if ($update->body)
                                        <p class="mt-1 text-sm text-stone-300">{{ $update->body }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @empty
                <p class="text-sm text-stone-500">Belum ada insiden tercatat.</p>
            @endforelse
        </section>

        @if (session('success'))
            <div class="st-card mt-8 p-4 text-sm text-brand-300">{{ session('success') }}</div>
        @endif

        <section class="st-card mt-10 p-6">
            <h2 class="text-sm font-bold text-brand-300">Langganan Notifikasi</h2>
            <p class="mt-1 text-xs text-stone-400">Dapatkan kabar bila ada gangguan.</p>
            @error('cf-turnstile-response')
                <p class="mt-3 text-xs text-red-400">{{ $message }}</p>
            @enderror
            <form method="POST" action="{{ route('status.subscribe') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                @csrf
                <input name="email" type="email" required placeholder="nama@email.com" class="st-field sm:flex-1">
                <input name="telegram_chat_id" placeholder="Chat ID Telegram (opsional)" class="st-field sm:w-64">
                @include('partials.turnstile')
                <button type="submit" class="st-button">Berlangganan</button>
            </form>
        </section>

        <p class="mt-10 text-center text-xs text-stone-600">&copy; {{ date('Y') }} FazzLab</p>
    </div>
</body>
</html>
