<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiket #{{ $ticket->id }} — {{ config('app.name', 'FazzLab') }}</title>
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
        .rq-chip { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body class="rq-body min-h-screen bg-neutral-900 font-sans text-neutral-100">
    @php
        $statusLabels = ['open' => 'Terbuka', 'pending' => 'Menunggu', 'closed' => 'Ditutup'];
        $priorityLabels = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi'];
    @endphp
    <div class="mx-auto max-w-3xl px-4 py-10">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400">Tiket Bantuan</p>
                <h1 class="mt-1 text-2xl font-bold">{{ $ticket->subject }}</h1>
                <p class="rq-muted mt-1">#{{ $ticket->id }} &middot; dibuat {{ $ticket->created_at?->diffForHumans() }}</p>
            </div>
            <a href="{{ route('tickets.index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Kembali</a>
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

        <div class="rq-card mb-6 flex flex-wrap gap-3 p-4 text-sm">
            <div>
                <span class="text-neutral-400">Status:</span>
                <span class="rq-chip ml-1" style="background:rgba(249,115,22,0.10);color:#fb923c;">{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
            </div>
            <div>
                <span class="text-neutral-400">Prioritas:</span>
                <span class="rq-chip ml-1" style="background:rgba(249,115,22,0.16);color:#fdba74;">{{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</span>
            </div>
            <div>
                <span class="text-neutral-400">Kategori:</span>
                <span class="ml-1">{{ $ticket->category ?: '-' }}</span>
            </div>
        </div>

        <h2 class="mb-3 text-base font-semibold">Percakapan</h2>
        @foreach ($ticket->messages as $message)
            <article class="rq-card mb-4 p-5" @if ($message->isFromStaff()) style="border-left:4px solid #fb923c;" @endif>
                <div class="mb-2 flex items-center justify-between">
                    <strong class="text-sm text-orange-300">
                        {{ $message->isFromStaff() ? 'Admin / Sistem' : ($message->user ? $message->user->username : 'Pengguna') }}
                    </strong>
                    <span class="rq-muted">{{ $message->created_at?->diffForHumans() }}</span>
                </div>
                <div class="whitespace-pre-line text-sm leading-relaxed">{!! nl2br(e($message->body)) !!}</div>
            </article>
        @endforeach

        @if ($ticket->status === 'closed')
            <div class="rq-alert-error text-sm">Tiket ini sudah ditutup. Silakan buat tiket baru bila membutuhkan bantuan lagi.</div>
        @else
            <form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="rq-card p-6">
                {!! csrf_field() !!}
                <label for="body" class="rq-label">Balasan</label>
                <textarea id="body" name="body" rows="4" class="rq-field" placeholder="Tulis balasan Anda" required>{{ old('body') }}</textarea>
                @include('partials.turnstile')
                <div class="mt-4 text-right">
                    <button type="submit" class="rq-button">Kirim Balasan</button>
                </div>
            </form>
        @endif
    </div>
</body>
</html>
