<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiket Bantuan — {{ config('app.name', 'FazzLab') }}</title>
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
        .rq-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; border-bottom: 1px solid rgba(249, 115, 22, 0.15); }
        .rq-row:last-child { border-bottom: 0; }
        @media (min-width: 640px) { .rq-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; } }
    </style>
</head>
<body class="rq-body min-h-screen bg-neutral-900 font-sans text-neutral-100">
    @php
        $statusLabels = ['open' => 'Terbuka', 'pending' => 'Menunggu', 'closed' => 'Ditutup'];
        $priorityLabels = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi'];
    @endphp
    <div class="mx-auto max-w-4xl px-4 py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400">FazzLab</p>
                <h1 class="mt-1 text-2xl font-bold">Tiket Bantuan</h1>
                <p class="mt-1 text-sm text-neutral-400">Lihat riwayat tiket dan kirim pertanyaan baru.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('marketplace.index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Marketplace</a>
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

        <form method="GET" action="{{ route('tickets.index') }}" class="rq-card mb-6 flex flex-wrap items-end gap-4 p-4">
            <div class="min-w-48 flex-1">
                <label for="status" class="rq-label">Filter Status</label>
                <select id="status" name="status" class="rq-field">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value)
                        <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $statusLabels[$value] ?? $value }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rq-button">Terapkan</button>
        </form>

        <div class="rq-card mb-8 p-6">
            <h2 class="mb-4 text-lg font-semibold">Buat Tiket Baru</h2>
            <form method="POST" action="{{ route('tickets.store') }}">
                {!! csrf_field() !!}
                <div class="mb-5">
                    <label for="subject" class="rq-label">Subjek</label>
                    <input type="text" id="subject" name="subject" value="{{ old('subject') }}" class="rq-field" placeholder="Contoh: Server tidak bisa start" required>
                </div>
                <div class="rq-form-grid mb-5">
                    <div>
                        <label for="category" class="rq-label">Kategori <span class="text-neutral-500">(opsional)</span></label>
                        <input type="text" id="category" name="category" value="{{ old('category') }}" class="rq-field" placeholder="Contoh: Server">
                    </div>
                    <div>
                        <label for="priority" class="rq-label">Prioritas</label>
                        <select id="priority" name="priority" class="rq-field" required>
                            @foreach ($priorityLabels as $value => $label)
                                <option value="{{ $value }}" {{ old('priority', 'normal') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-5">
                    <label for="body" class="rq-label">Pesan</label>
                    <textarea id="body" name="body" rows="5" class="rq-field" placeholder="Jelaskan masalah Anda">{{ old('body') }}</textarea>
                </div>
                @include('partials.turnstile')
                <button type="submit" class="rq-button">Kirim Tiket</button>
            </form>
        </div>

        <div class="rq-card overflow-hidden">
            <div class="border-b border-orange-500/20 px-5 py-4">
                <h2 class="text-lg font-semibold">Tiket Saya</h2>
            </div>
            @forelse ($tickets as $ticket)
                <div class="rq-row">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('tickets.view', $ticket) }}" class="font-semibold text-orange-300 hover:underline">{{ $ticket->subject }}</a>
                        <p class="rq-muted mt-1">
                            #{{ $ticket->id }} &middot;
                            {{ $ticket->category ?: 'Tanpa kategori' }} &middot;
                            {{ $ticket->messages_count }} pesan &middot;
                            {{ $ticket->created_at?->diffForHumans() }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rq-chip" style="background:rgba(249,115,22,0.16);color:#fdba74;">{{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</span>
                        <span class="rq-chip" style="background:rgba(249,115,22,0.10);color:#fb923c;">{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-neutral-400">Belum ada tiket yang cocok dengan filter ini.</div>
            @endforelse
        </div>

        @if ($tickets->hasPages())
            <div class="mt-5">{{ $tickets->links() }}</div>
        @endif
    </div>
</body>
</html>
