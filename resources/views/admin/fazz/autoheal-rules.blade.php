@extends('layouts.admin')

@section('title', 'Autoheal per Egg')

@section('content-header')
    <div class="fazz-page-heading">
        <h1>Autoheal per Egg<small>Aturan bawaan: restart setelah N kali offline, cooldown, batas restart, snapshot, dan notifikasi Telegram.</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.index') }}">Admin</a></li>
            <li><a href="{{ route('admin.store') }}">Toko</a></li>
            <li class="active">Autoheal per Egg</li>
        </ol>
    </div>
@endsection

@section('content')
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Aturan Bawaan</h3>
            <p class="help-block">Server tanpa pengaturan sendiri otomatis mengikuti aturan egg aktif. Pengaturan manual di panel server selalu menang.</p>
        </div>
        <div class="box-body">
            @forelse ($rules as $rule)
                <form method="POST" action="{{ route('admin.fazz.autoheal-rules.update', $rule) }}" class="fazz-rule-card">
                    @csrf @method('PATCH')
                    <div class="fazz-rule-head">
                        <strong>{{ $rule->name ?? ('Egg #' . $rule->egg_id) }}</strong>
                        @include('admin.store.partials.toggle', ['name' => 'enabled', 'label' => 'Aktifkan aturan', 'checked' => $rule->enabled])
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <label>Offline berturut-turut</label>
                            <input type="number" class="form-control" name="failure_threshold" min="1" max="20" value="{{ $rule->failure_threshold }}">
                        </div>
                        <div class="col-md-3">
                            <label>Cooldown (menit)</label>
                            <input type="number" class="form-control" name="cooldown_minutes" min="1" max="120" value="{{ $rule->cooldown_minutes }}">
                        </div>
                        <div class="col-md-3">
                            <label>Batas restart</label>
                            <input type="number" class="form-control" name="restart_limit" min="1" max="50" value="{{ $rule->restart_limit }}">
                        </div>
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-sm fazz-primary btn-block">Simpan Aturan</button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">@include('admin.store.partials.toggle', ['name' => 'notify_telegram', 'checked' => $rule->notify_telegram, 'label' => 'Notifikasi Telegram, email & WhatsApp'])</div>
                        <div class="col-md-6">@include('admin.store.partials.toggle', ['name' => 'auto_snapshot', 'checked' => $rule->auto_snapshot, 'label' => 'Snapshot sebelum restart'])</div>
                    </div>
                </form>
            @empty
                <p class="text-muted">Belum ada egg. Sync Egg/Nest dari Update Center untuk mengisi aturan.</p>
            @endforelse
        </div>
    </div>

    <style>
        .fazz-rule-card { border: 2px solid var(--fazz-accent, #ea580c); padding: 16px; margin-bottom: 16px; }
        .fazz-rule-head { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-bottom: 12px; }
    </style>
@endsection
