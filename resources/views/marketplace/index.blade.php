<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marketplace Server — {{ config('app.name', 'FazzLab') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'] },
                    colors: {
                        neutral: { 800: '#241a14', 900: '#17100c' },
                        cyan: { 300: '#fdba74', 400: '#fb923c', 500: '#f97316', 600: '#ea580c' },
                        orange: { 400: '#fb923c', 500: '#f97316', 600: '#ea580c' },
                    },
                },
            },
        };
    </script>
    <style>
        body.rq-body { background: #17100c; color: #e7e5e4; font-family: 'Plus Jakarta Sans', sans-serif; }
        .rq-card { background: #241a14; border: 1px solid rgba(249, 115, 22, 0.25); border-radius: 12px; }
        .rq-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #fdba74; }
        .rq-field { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid rgba(251, 146, 60, 0.35); background: #17100c; color: #f5f5f4; }
        .rq-field:focus { outline: none; border-color: #fb923c; box-shadow: 0 0 0 2px rgba(249, 115, 22, 0.18); }
        .rq-button { display: inline-block; padding: 10px 16px; border-radius: 8px; background: #ea580c; color: #fff; font-weight: 600; text-align: center; }
        .rq-button:hover { background: #f97316; }
        .rq-alert-success { border-left: 4px solid #fb923c; background: rgba(249, 115, 22, 0.12); padding: 12px; border-radius: 8px; }
        .rq-alert-error { border-left: 4px solid #f97316; background: rgba(249, 115, 22, 0.08); padding: 12px; border-radius: 8px; }
        .rq-muted { color: #a8a29e; font-size: 13px; }
        .rq-grid { display: grid; gap: 16px; }
        @media (min-width: 640px) { .rq-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .rq-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    </style>
</head>
<body class="rq-body min-h-screen bg-neutral-900 font-sans text-neutral-100">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400">FazzLab</p>
                <h1 class="mt-1 text-2xl font-bold">Marketplace Server</h1>
                <p class="mt-1 text-sm text-neutral-400">Pilih template, atur spesifikasi, lalu bayar sesuai resource yang dipakai. Egg VPS memiliki harga premium.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('tickets.index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Tiket Saya</a>
                <a href="{{ route('index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Kembali</a>
            </div>
        </div>

        @if (session('success'))
            <div class="rq-alert-success mb-5 text-sm">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="rq-alert-error mb-5 text-sm">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="rq-alert-error mb-5 text-sm">
                <strong>Periksa kembali isian Anda:</strong>
                <ul class="mt-2 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('marketplace.index') }}" class="rq-card mb-8 flex flex-wrap items-end gap-4 p-4">
            <div class="min-w-48 flex-1">
                <label for="nest_id" class="rq-label">Filter Nest</label>
                <select id="nest_id" name="nest_id" class="rq-field">
                    <option value="">Semua nest</option>
                    @foreach ($nests as $nest)
                        <option value="{{ $nest->id }}" {{ (string) $nestFilter === (string) $nest->id ? 'selected' : '' }}>{{ $nest->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rq-button">Terapkan</button>
        </form>

        @forelse ($eggs as $group)
            @php
                $first = $group->first();
                $nest = $first ? $first->nest : null;
            @endphp
            <section class="mb-8">
                <h2 class="mb-3 text-lg font-semibold text-orange-300">{{ $nest ? $nest->name : 'Nest #' . $first->nest_id }}</h2>
                <div class="rq-grid">
                    @foreach ($group as $egg)
                        @php
                            $images = is_array($egg->docker_images) ? $egg->docker_images : [];
                            $image = null;
                            foreach ($images as $candidate) {
                                if (is_string($candidate) && trim($candidate) !== '') {
                                    $image = trim($candidate);
                                    break;
                                }
                            }
                            if ($image === null) {
                                $legacy = $egg->getAttribute('docker_image');
                                $image = is_string($legacy) && trim($legacy) !== '' ? trim($legacy) : '-';
                            }
                        @endphp
                        @php
                            $quote = $quotes[$egg->id] ?? null;
                        @endphp
                        <article class="rq-card flex flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-semibold">{{ $egg->name }}</h3>
                                @if ($quote)
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $quote['tier'] === 'vps' ? 'border-orange-500/50 bg-orange-500/15 text-orange-300' : 'border-neutral-500/40 bg-neutral-500/10 text-neutral-300' }}">
                                        {{ $quote['tier_label'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="rq-muted mt-2 flex-1">{{ $egg->description ?: 'Tidak ada deskripsi untuk template ini.' }}</p>
                            <dl class="mt-4 space-y-1 text-xs text-neutral-400">
                                <div>
                                    <dt class="inline font-semibold text-orange-300">Docker image:</dt>
                                    <dd class="inline break-all"><code>{{ $image }}</code></dd>
                                </div>
                                <div>
                                    <dt class="inline font-semibold text-orange-300">Nest:</dt>
                                    <dd class="inline">{{ $nest ? $nest->name : '-' }}</dd>
                                </div>
                            </dl>
                            @if ($quote)
                                <div class="mt-4 border-t border-orange-500/15 pt-3">
                                    <p class="text-[11px] uppercase tracking-wide text-neutral-500">Mulai dari</p>
                                    <p class="text-lg font-extrabold text-orange-300">Rp{{ number_format($quote['price'], 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-neutral-500">{{ $quote['duration_days'] }} hari · CPU {{ number_format($defaultSpec['cpu'] ?? 100) }}% · RAM {{ number_format($defaultSpec['memory'] ?? 1024) }} MiB</p>
                                </div>
                            @endif
                            <a href="{{ route('marketplace.create', $egg) }}" class="rq-button mt-5">Atur &amp; Pesan</a>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rq-card p-8 text-center">
                <p class="text-sm text-neutral-400">Belum ada template yang bisa dipasang saat ini.</p>
                <a href="{{ route('index') }}" class="rq-button mt-4">Kembali ke dashboard</a>
            </div>
        @endforelse
    </div>
</body>
</html>
