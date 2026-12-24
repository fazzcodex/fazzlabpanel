<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat {{ $egg->name }} — {{ config('app.name', 'FazzLab') }}</title>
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
        .rq-badge { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 4px 10px; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .rq-badge-vps { background: rgba(249, 115, 22, 0.18); color: #fdba74; border: 1px solid rgba(249, 115, 22, 0.45); }
        .rq-badge-general { background: rgba(168, 162, 158, 0.12); color: #d6d3d1; border: 1px solid rgba(168, 162, 158, 0.3); }
        .rq-price-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 5px 0; font-size: 13px; }
        .rq-price-row span:last-child { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="rq-body min-h-screen bg-neutral-900 font-sans text-neutral-100">
    <div class="mx-auto max-w-5xl px-4 py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400">Marketplace</p>
                <h1 class="mt-1 text-2xl font-bold">Buat {{ $egg->name }}</h1>
                <p class="mt-1 max-w-2xl text-sm text-neutral-400">{{ $egg->description ?: 'Atur spesifikasi server sesuai kebutuhan. Harga dihitung otomatis dari CPU, RAM, dan disk.' }}</p>
                <div class="mt-3">
                    <span class="rq-badge {{ $quote['tier'] === 'vps' ? 'rq-badge-vps' : 'rq-badge-general' }}">
                        Kelas {{ $quote['tier_label'] }}{{ $quote['tier'] === 'vps' ? ' · harga premium' : '' }}
                    </span>
                </div>
            </div>
            <a href="{{ route('marketplace.index') }}" class="rounded border border-orange-500/40 px-3 py-2 text-sm text-orange-300 hover:bg-orange-500/10">Kembali</a>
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

        <form method="POST" action="{{ route('marketplace.store', $egg) }}" class="grid gap-6 lg:grid-cols-3">
            {!! csrf_field() !!}

            @if (!empty($template))
                <input type="hidden" name="template" value="{{ $template }}">
                <div class="rq-alert-success mb-5 text-xs">
                    <span class="font-semibold text-orange-300">Template aktif:</span>
                    {{ str_replace('-', ' ', $template) }} — spesifikasi sudah diisi otomatis.
                </div>
            @endif

            <div class="rq-card p-6 lg:col-span-2">
                <div class="mb-5">
                    <label for="name" class="rq-label">Nama Server</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="rq-field" placeholder="Contoh: Bot WhatsApp Produksi" required>
                </div>

                <div class="mb-5">
                    <label for="description" class="rq-label">Deskripsi <span class="text-neutral-500">(opsional)</span></label>
                    <textarea id="description" name="description" rows="3" class="rq-field" placeholder="Jelaskan kebutuhan server Anda">{{ old('description') }}</textarea>
                </div>

                <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-orange-300">Spesifikasi Resource</h2>
                <div class="rq-grid mb-6">
                    <div>
                        <label for="cpu" class="rq-label">CPU (%)</label>
                        <input type="number" id="cpu" name="cpu" value="{{ old('cpu', $defaultSpec['cpu']) }}" min="{{ $pricingConfig['limits']['cpu']['min'] ?? 50 }}" max="{{ $pricingConfig['limits']['cpu']['max'] ?? 1600 }}" step="10" class="rq-field" required>
                        <p class="rq-muted mt-1" data-range="cpu"></p>
                    </div>
                    <div>
                        <label for="memory" class="rq-label">Memori (MiB)</label>
                        <input type="number" id="memory" name="memory" value="{{ old('memory', $defaultSpec['memory']) }}" min="{{ $pricingConfig['limits']['memory']['min'] ?? 512 }}" max="{{ $pricingConfig['limits']['memory']['max'] ?? 16384 }}" step="128" class="rq-field" required>
                        <p class="rq-muted mt-1" data-range="memory"></p>
                    </div>
                    <div>
                        <label for="disk" class="rq-label">Disk (MiB)</label>
                        <input type="number" id="disk" name="disk" value="{{ old('disk', $defaultSpec['disk']) }}" min="{{ $pricingConfig['limits']['disk']['min'] ?? 1024 }}" max="{{ $pricingConfig['limits']['disk']['max'] ?? 102400 }}" step="256" class="rq-field" required>
                        <p class="rq-muted mt-1" data-range="disk"></p>
                    </div>
                    <div>
                        <label for="swap" class="rq-label">Swap (MiB)</label>
                        <input type="number" id="swap" name="swap" value="{{ old('swap', $defaultSpec['swap']) }}" min="{{ $pricingConfig['limits']['swap']['min'] ?? -1 }}" max="{{ $pricingConfig['limits']['swap']['max'] ?? 16384 }}" class="rq-field" required>
                        <p class="rq-muted mt-1">Isi 0 untuk tanpa swap, -1 untuk tanpa batas.</p>
                    </div>
                    <div>
                        <label for="io" class="rq-label">I/O (10-1000)</label>
                        <input type="number" id="io" name="io" value="{{ old('io', $defaultSpec['io']) }}" min="{{ $pricingConfig['limits']['io']['min'] ?? 10 }}" max="{{ $pricingConfig['limits']['io']['max'] ?? 1000 }}" class="rq-field" required>
                        <p class="rq-muted mt-1">Batas bandwidth disk relatif.</p>
                    </div>
                </div>

                <div class="rq-alert-success mb-6 text-xs">
                    <span class="font-semibold text-orange-300">Docker image:</span>
                    <code class="break-all">{{ $image ?? '-' }}</code>
                    <p class="rq-muted mt-1">Node dan alokasi dipilih otomatis oleh panel saat provisioning.</p>
                </div>

                @if ($variables->isNotEmpty())
                    <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-orange-300">Variabel Egg</h2>
                    @foreach ($variables as $variable)
                        <div class="mb-5">
                            <label for="var-{{ $variable->id }}" class="rq-label">{{ $variable->name }}</label>
                            @if ($variable->user_editable)
                                <input type="text" id="var-{{ $variable->id }}"
                                       name="environment[{{ $variable->env_variable }}]"
                                       value="{{ old('environment.' . $variable->env_variable, $variable->default_value) }}"
                                       class="rq-field" {{ $variable->required ? 'required' : '' }}>
                            @else
                                <input type="text" id="var-{{ $variable->id }}" value="{{ $variable->default_value }}" class="rq-field" disabled>
                                <p class="rq-muted mt-1">Nilai ini ditentukan oleh template.</p>
                            @endif
                            @if ($variable->description)
                                <p class="rq-muted mt-1">{{ $variable->description }}</p>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            <aside class="lg:col-span-1">
                <div class="rq-card sticky top-6 p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-orange-300">Estimasi Harga</h2>
                    <p class="mt-1 text-xs text-neutral-500">Harga final dihitung dari spesifikasi saat pesanan dibuat.</p>

                    <div class="mt-4 rounded-lg border border-orange-500/25 bg-neutral-900/60 p-4">
                        <p class="text-[11px] uppercase tracking-wide text-neutral-400">Total / {{ $quote['duration_days'] }} hari</p>
                        <p class="mt-1 text-2xl font-extrabold text-orange-300" id="price-total">Rp{{ number_format($quote['price'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[11px] text-neutral-500" id="price-tier">{{ $quote['tier_label'] }} · pengali x{{ $quote['multiplier'] }}</p>
                    </div>

                    <div class="mt-4" id="price-breakdown">
                        <div class="rq-price-row"><span class="text-neutral-400">CPU</span><span class="text-neutral-200" id="price-cpu">-</span></div>
                        <div class="rq-price-row"><span class="text-neutral-400">RAM</span><span class="text-neutral-200" id="price-memory">-</span></div>
                        <div class="rq-price-row"><span class="text-neutral-400">Disk</span><span class="text-neutral-200" id="price-disk">-</span></div>
                        <div class="rq-price-row border-t border-orange-500/15 pt-2"><span class="text-neutral-400">Subtotal resource</span><span class="text-neutral-200" id="price-base">-</span></div>
                        <div class="rq-price-row"><span class="text-neutral-400">Pengali kelas</span><span class="text-neutral-200" id="price-multiplier">-</span></div>
                    </div>

                    @if ($walletEnabled && $walletBalance > 0)
                        <label class="mt-4 flex items-start gap-2 rounded-lg border border-orange-500/25 bg-neutral-900/60 p-3 text-xs text-neutral-300">
                            <input type="checkbox" name="use_wallet" value="1" class="mt-0.5 h-4 w-4 accent-orange-500" @checked(old('use_wallet'))>
                            <span>
                                <strong class="text-orange-300">Bayar pakai saldo</strong><br>
                                Saldo tersedia: <strong>Rp{{ number_format($walletBalance, 0, ',', '.') }}</strong>
                            </span>
                        </label>
                    @endif

                    <button type="submit" class="rq-button mt-5 w-full">Buat Pesanan</button>
                    <p class="mt-3 text-center text-[11px] leading-relaxed text-neutral-500">
                        Server dipasang otomatis setelah pembayaran terverifikasi.
                        Perpanjangan berikutnya mengikuti durasi {{ $quote['duration_days'] }} hari.
                    </p>
                </div>
            </aside>
        </form>
    </div>

    <script>
        (function () {
            const config = @json($pricingConfig);
            const eggTiers = config.egg_tiers || {};
            const tier = eggTiers[{{ (int) $egg->id }}] || { tier: 'general', label: 'Umum', multiplier: 1 };
            const rates = config.rates || {};
            const limits = config.limits || {};
            const minimum = Number(config.minimum_price || 0);
            const roundTo = Math.max(1, Number(config.round_to || 1));
            const fields = {};
            ['cpu', 'memory', 'disk'].forEach(function (key) {
                fields[key] = document.getElementById(key);
            });

            const outputs = {
                cpu: document.getElementById('price-cpu'),
                memory: document.getElementById('price-memory'),
                disk: document.getElementById('price-disk'),
                base: document.getElementById('price-base'),
                multiplier: document.getElementById('price-multiplier'),
                total: document.getElementById('price-total'),
                tier: document.getElementById('price-tier'),
            };

            const rateFor = function (key, fallback) {
                const value = Number(rates[key]);
                return Number.isFinite(value) ? value : fallback;
            };

            const format = function (value) {
                return 'Rp' + Math.round(value).toLocaleString('id-ID');
            };

            const readNumber = function (element, fallback) {
                const value = Number(element ? element.value : fallback);
                return Number.isFinite(value) ? value : fallback;
            };

            const update = function () {
                const cpu = Math.max(0, readNumber(fields.cpu, 0));
                const memory = Math.max(0, readNumber(fields.memory, 0));
                const disk = Math.max(0, readNumber(fields.disk, 0));

                const cpuAmount = cpu * rateFor('cpu_per_percent', 20);
                const memoryAmount = memory * rateFor('memory_per_mb', 2);
                const diskAmount = disk * rateFor('disk_per_mb', 0.1);
                const base = cpuAmount + memoryAmount + diskAmount;
                const multiplier = Number(tier.multiplier || 1);
                const subtotal = base * multiplier;
                const tierMinimum = Math.ceil((minimum * multiplier) / roundTo) * roundTo;
                const total = Math.max(tierMinimum, Math.ceil(subtotal / roundTo) * roundTo);

                if (outputs.cpu) outputs.cpu.textContent = format(cpuAmount);
                if (outputs.memory) outputs.memory.textContent = format(memoryAmount);
                if (outputs.disk) outputs.disk.textContent = format(diskAmount);
                if (outputs.base) outputs.base.textContent = format(base);
                if (outputs.multiplier) outputs.multiplier.textContent = 'x' + multiplier;
                if (outputs.total) outputs.total.textContent = format(total);
                if (outputs.tier) outputs.tier.textContent = (tier.label || 'Umum') + ' · pengali x' + multiplier;
            };

            ['cpu', 'memory', 'disk'].forEach(function (key) {
                const element = fields[key];
                if (!element) return;
                element.addEventListener('input', update);
                element.addEventListener('change', update);
            });

            document.querySelectorAll('[data-range]').forEach(function (element) {
                const key = element.getAttribute('data-range');
                const range = limits[key] || {};
                if (range.min !== undefined && range.max !== undefined) {
                    element.textContent = 'Min ' + Number(range.min).toLocaleString('id-ID') + ' · Maks ' + Number(range.max).toLocaleString('id-ID');
                }
            });

            update();
        })();
    </script>
</body>
</html>
