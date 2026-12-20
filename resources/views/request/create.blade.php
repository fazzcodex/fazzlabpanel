<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permintaan Server — {{ config('app.name', 'FazzLab') }}</title>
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
        .rq-button { padding: 10px 16px; border-radius: 8px; background: #ea580c; color: #fff; font-weight: 600; }
        .rq-button:hover { background: #f97316; }
        .rq-alert-success { border-left: 4px solid #fb923c; background: rgba(249, 115, 22, 0.12); padding: 12px; border-radius: 8px; }
        .rq-alert-error { border-left: 4px solid #f97316; background: rgba(249, 115, 22, 0.08); padding: 12px; border-radius: 8px; }
        option[hidden] { display: none; }
    </style>
</head>
<body class="rq-body min-h-screen bg-neutral-900 font-sans text-neutral-100">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400">FazzLab</p>
                <h1 class="mt-1 text-2xl font-bold">Permintaan Server</h1>
                <p class="mt-1 text-sm text-neutral-400">Ajukan spesifikasi server yang Anda butuhkan. Admin akan meninjaunya.</p>
            </div>
            <a href="{{ route('index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Kembali</a>
        </div>

        @if (session('success'))
            <div class="rq-alert-success mb-5 text-sm">{{ session('success') }}</div>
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

        <form method="POST" action="{{ route('server-request.store') }}" class="rq-card p-6">
            {!! csrf_field() !!}

            <div class="mb-5">
                <label for="name" class="rq-label">Nama Server</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="rq-field" placeholder="Contoh: Minecraft Survival" required>
            </div>

            <div class="mb-5">
                <label for="description" class="rq-label">Deskripsi <span class="text-neutral-500">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" class="rq-field" placeholder="Jelaskan kebutuhan server Anda">{{ old('description') }}</textarea>
            </div>

            <div class="mb-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nest_id" class="rq-label">Nest</label>
                    <select id="nest_id" name="nest_id" class="rq-field" required>
                        <option value="">Pilih nest</option>
                        @foreach ($nests as $nest)
                            <option value="{{ $nest->id }}" {{ old('nest_id') == $nest->id ? 'selected' : '' }}>{{ $nest->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="egg_id" class="rq-label">Egg</label>
                    <select id="egg_id" name="egg_id" class="rq-field" required>
                        <option value="">Pilih egg</option>
                        @foreach ($eggs as $egg)
                            <option value="{{ $egg->id }}" data-nest="{{ $egg->nest_id }}" {{ old('egg_id') == $egg->id ? 'selected' : '' }}>
                                {{ $egg->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-neutral-500">Egg akan otomatis menyesuaikan dengan nest yang dipilih.</p>
                </div>
            </div>

            <div class="mb-6 grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="cpu" class="rq-label">CPU (%)</label>
                    <input type="number" id="cpu" name="cpu" value="{{ old('cpu') }}" min="0" class="rq-field" placeholder="100" required>
                </div>
                <div>
                    <label for="memory" class="rq-label">Memori (MiB)</label>
                    <input type="number" id="memory" name="memory" value="{{ old('memory') }}" min="0" class="rq-field" placeholder="1024" required>
                </div>
                <div>
                    <label for="disk" class="rq-label">Disk (MiB)</label>
                    <input type="number" id="disk" name="disk" value="{{ old('disk') }}" min="0" class="rq-field" placeholder="5120" required>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-orange-500/20 pt-5">
                <p class="text-xs text-neutral-500">Permintaan Anda akan masuk ke antrean admin.</p>
                <button type="submit" class="rq-button">Kirim Permintaan</button>
            </div>
        </form>
    </div>
    <script>
        (function () {
            var nest = document.getElementById('nest_id');
            var egg = document.getElementById('egg_id');

            function filterEggs() {
                Array.prototype.forEach.call(egg.options, function (option) {
                    if (!option.value) {
                        return;
                    }

                    var visible = option.getAttribute('data-nest') === nest.value;
                    option.hidden = !visible;
                    option.disabled = !visible;
                    if (!visible && option.selected) {
                        option.selected = false;
                    }
                });
            }

            nest.addEventListener('change', filterEggs);
            filterEggs();
        })();
    </script>
</body>
</html>
