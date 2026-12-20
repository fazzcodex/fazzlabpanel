@extends('layouts.admin')

@section('title')
    Tiket #{{ $ticket->id }}
@endsection

@section('content-header')
    <h1>{{ $ticket->subject }}<small>Tiket #{{ $ticket->id }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.tickets') }}">Tiket Bantuan</a></li>
        <li class="active">#{{ $ticket->id }}</li>
    </ol>
@endsection

@section('content')
@php
    $statusLabels = ['open' => 'Terbuka', 'pending' => 'Menunggu', 'closed' => 'Ditutup'];
    $priorityLabels = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi'];
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-body" style="border-left: 4px solid #06b6d4;">
                <h4 class="no-margin" style="color:#0f172a;">{{ $ticket->subject }}</h4>
                <p class="no-margin text-muted">
                    Oleh {{ $ticket->user?->username ?? 'Pengguna' }} &middot;
                    {{ $ticket->user?->email ?? '-' }} &middot;
                    Dibuat {{ $ticket->created_at?->diffForHumans() }}
                </p>
                <p class="no-margin text-muted small" style="margin-top:6px;">
                    Status: <strong>{{ $statusLabels[$ticket->status] ?? $ticket->status }}</strong> &middot;
                    Prioritas: <strong>{{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</strong> &middot;
                    Kategori: <strong>{{ $ticket->category ?: '-' }}</strong>
                </p>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Percakapan</h3>
            </div>
            <div class="box-body">
                @foreach($ticket->messages as $message)
                    <div style="border-left: 4px solid {{ $message->isFromStaff() ? '#06b6d4' : '#ea580c' }}; padding:12px 16px; margin-bottom:14px; background:#f9fafb;">
                        <div style="display:flex;justify-content:space-between;gap:12px;">
                            <strong>{{ $message->isFromStaff() ? 'Admin / Sistem' : ($message->user?->username ?? 'Pengguna') }}</strong>
                            <span class="text-muted small">{{ $message->created_at?->diffForHumans() }}</span>
                        </div>
                        <div style="white-space:pre-line;margin-top:8px;">{!! nl2br(e($message->body)) !!}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Balas Tiket</h3>
            </div>
            <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}">
                <div class="box-body">
                    {!! csrf_field() !!}
                    <div class="form-group">
                        <label for="body" class="control-label">Pesan</label>
                        <textarea id="body" name="body" rows="5" class="form-control" placeholder="Tulis balasan untuk pengguna" required>{{ old('body') }}</textarea>
                        <p class="text-muted small">Balasan dikirim atas nama admin/sistem.</p>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-sm" style="background-color:#ea580c;color:#fff;">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Tutup Tiket</h3>
            </div>
            <div class="box-body">
                <p class="text-muted small">Setelah ditutup, pengguna tidak dapat mengirim balasan lagi.</p>
            </div>
            <div class="box-footer">
                @if($ticket->status !== 'closed')
                    <form method="POST" action="{{ route('admin.tickets.close', $ticket) }}" onsubmit="return confirm('Tutup tiket ini?');">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-sm btn-danger">Tutup Tiket</button>
                    </form>
                @else
                    <span class="label label-default">Tiket sudah ditutup</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
