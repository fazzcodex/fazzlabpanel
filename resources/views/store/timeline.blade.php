@extends('store.layout')

@section('title', 'Timeline Aktivitas')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold text-stone-50 sm:text-3xl">Timeline Aktivitas</h1>
        <p class="mt-2 text-sm text-stone-400">Semua aktivitas akun dalam satu halaman.</p>
    </div>

    <div class="fs-card p-6">
        @if (empty($items))
            <p class="text-sm text-stone-400">Belum ada aktivitas.</p>
        @else
            <ol class="relative border-l border-brand-500/30 pl-6">
                @foreach ($items as $item)
                    <li class="mb-7 last:mb-0">
                        <span class="absolute -left-2 mt-1.5 h-3 w-3 bg-brand-500"></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-semibold text-stone-100">{{ $item['title'] }}</p>
                            <time class="text-xs text-stone-500">{{ $item['date']?->format('d M Y H:i') }}</time>
                        </div>
                        @if ($item['description'])
                            <p class="mt-1 text-sm text-stone-400">{{ $item['description'] }}</p>
                        @endif
                        <p class="mt-1 text-[10px] uppercase tracking-wide text-brand-400/70">{{ $item['type'] }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
@endsection
