@extends('layouts.auth')

@section('title', 'Cek Email Anda')

@section('content')
    <div class="auth-card p-6 sm:p-8">
        <div class="mb-5 flex h-12 w-12 items-center justify-center border-2 border-brand-500 bg-brand-500/10 text-brand-300" style="box-shadow: 3px 3px 0 #ea580c;">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <path d="m3 7 9 6 9-6" />
            </svg>
        </div>
        @if ($errors->any())
            <div class="auth-alert mt-6">
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="mb-2 text-xs font-semibold text-brand-400">Verifikasi akun</p>
        <h1 class="text-3xl font-bold leading-tight tracking-tight text-stone-50">Cek kotak masuk email Anda</h1>
        <p class="mt-3 text-sm leading-relaxed text-stone-300">
            Akun Anda sudah dibuat. Kami mengirim tautan verifikasi
            @if (!empty($maskedEmail))
                ke <strong class="text-brand-300">{{ $maskedEmail }}</strong>
            @else
                ke email yang Anda daftarkan
            @endif
            . Silakan buka tautan tersebut dalam waktu 24 jam untuk mengaktifkan akun dan mulai memesan server.
        </p>

        <form method="POST" action="{{ route('register.verify.resend') }}" class="mt-6 border-2 border-brand-600/60 p-4" style="box-shadow: 3px 3px 0 #ea580c;">
            @csrf
            <label for="resend-email" class="auth-label">Email tidak muncul? Kirim ulang</label>
            @include('partials.turnstile')
            <div class="flex flex-col gap-3 sm:flex-row">
                <input id="resend-email" type="email" name="email" value="{{ old('email', $email ?? '') }}"
                    class="auth-field flex-1" placeholder="nama@contoh.com" autocomplete="email" required>
                <button type="submit" class="auth-button sm:w-auto">Kirim Ulang</button>
            </div>
            <p class="mt-2 text-xs text-stone-400">Jangan lupa cek folder spam/sampah. Maksimal 5 kali per 10 menit.</p>
        </form>

        <p class="mt-5 text-sm leading-relaxed text-stone-400">
            Jika tetap tidak ada, silakan hubungi admin FazzLab melalui halaman
            <a href="/tickets" class="auth-link">Tiket Bantuan</a>.
        </p>
        <div class="mt-7 flex flex-col gap-3 sm:flex-row">
            <a href="/pricing" class="auth-button w-full sm:w-auto sm:flex-1">Lihat Harga Paket</a>
            <a href="/auth/login" class="auth-button-secondary w-full sm:w-auto">Halaman Masuk</a>
        </div>
        <div class="mt-6 border-t border-brand-500/15 pt-5 text-center text-sm text-stone-400">
            Sudah verifikasi? <a href="/auth/login" class="auth-link">Masuk ke panel</a>
        </div>
    </div>
@endsection
