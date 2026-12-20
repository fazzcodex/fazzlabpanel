@extends('store.layout')

@section('title', 'Blueprint Server')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold text-stone-50 sm:text-3xl">Blueprint Server</h1>
        <p class="mt-2 text-sm text-stone-400">Simpan konfigurasi server dan pakai kembali sekali klik.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="fs-card p-6 lg:col-span-2">
            <h2 class="mb-5 text-sm font-bold text-brand-300">Daftar Blueprint</h2>
            @if ($blueprints->isEmpty())
                <p class="text-sm text-stone-400">Belum ada blueprint. Simpan konfigurasi server pertamamu di samping.</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($blueprints as $blueprint)
                        <div class="rounded-xl border border-brand-500/20 bg-ink-900/60 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-stone-100">{{ $blueprint->name }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ $blueprint->egg?->name ?? 'Egg tidak tersedia' }}</p>
                                </div>
                                @if ($blueprint->is_official)
                                    <span class="flex-none rounded bg-brand-500/15 px-2 py-1 text-[10px] font-bold text-brand-300">RESMI</span>
                                @endif
                            </div>
                            @if ($blueprint->description)
                                <p class="mt-3 text-xs leading-relaxed text-stone-400">{{ $blueprint->description }}</p>
                            @endif
                            @if ($blueprint->user_id === auth()->id())
                                <form method="POST" action="{{ route('fazz.blueprints.destroy', $blueprint) }}" class="mt-4" onsubmit="return confirm('Hapus blueprint ini?')">
                                    @csrf
                                    <button type="submit" class="text-xs text-stone-500 hover:text-red-400">Hapus</button>
                                </form>
                            @endif
                            @if ($canDeploy && $blueprint->egg)
                                <form method="POST" action="{{ route('fazz.blueprints.deploy', $blueprint) }}" class="mt-4">
                                    @csrf
                                    <button type="submit" class="fs-button w-full text-xs">Pakai Blueprint</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="fs-card h-fit p-6">
            <h2 class="mb-5 text-sm font-bold text-brand-300">Simpan dari Server</h2>
            @if ($servers->isEmpty())
                <p class="text-sm text-stone-400">Belum ada server aktif.</p>
            @else
                <form method="POST" action="{{ route('fazz.blueprints.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="fs-label" for="server_id">Server Sumber</label>
                        <select id="server_id" name="server_id" class="fs-field" required>
                            @foreach ($servers as $server)
                                <option value="{{ $server->id }}">{{ $server->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="fs-label" for="name">Nama Blueprint</label>
                        <input id="name" name="name" class="fs-field" maxlength="100" required>
                    </div>
                    <div>
                        <label class="fs-label" for="description">Deskripsi</label>
                        <input id="description" name="description" class="fs-field" maxlength="255">
                    </div>
                    <p class="text-xs leading-relaxed text-stone-500">Nilai variabel sensitif seperti token dan password tidak ikut disimpan.</p>
                    <button type="submit" class="fs-button w-full">Simpan Blueprint</button>
                </form>
            @endif
        </div>
    </div>
@endsection
