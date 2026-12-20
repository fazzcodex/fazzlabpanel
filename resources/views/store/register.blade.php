@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('content')
    <div class="auth-card p-6 sm:p-8">
        <p class="mb-2 text-xs font-semibold text-brand-400">Mulai sekarang</p>
        <h1 class="text-3xl font-bold leading-tight tracking-tight text-stone-50 sm:text-4xl">Buat akun FazzLab</h1>
        <p class="mt-3 text-sm leading-relaxed text-stone-400">
            Daftar gratis, verifikasi email, lalu pilih paket server yang sesuai kebutuhan Anda.
        </p>

        @if (!($registrationOpen ?? true))
            <div class="auth-alert mt-6">
                Pendaftaran sedang ditutup. Silakan coba lagi nanti atau hubungi admin jika Anda memiliki kode undangan.
            </div>
            <a href="/" class="auth-button-secondary mt-6">Kembali ke Beranda</a>
        @else
            @if ($errors->any())
                <div class="auth-alert mt-6">
                    <p class="font-semibold">Periksa kembali data Anda:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="username" class="auth-label">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}"
                        class="auth-field" placeholder="misalnya: pelajar_kreatif" autocomplete="username" required>
                    @error('username')
                        <p class="auth-error">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-stone-500">Huruf kecil, angka, tanda hubung, dan titik.</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="auth-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                        class="auth-field" placeholder="nama@contoh.com" autocomplete="email" required>
                    @error('email')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="auth-label">Kata Sandi</label>
                    <input id="password" name="password" type="password"
                        class="auth-field" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                    @error('password')
                        <p class="auth-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="auth-label">Ulangi Kata Sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                        class="auth-field" placeholder="Ulangi kata sandi" autocomplete="new-password" required>
                </div>

                <label class="flex items-start gap-3 text-sm text-stone-300">
                    <input type="checkbox" name="terms" value="1" class="mt-1 h-4 w-4 accent-orange-500" {{ old('terms') ? 'checked' : '' }} required>
                    <span>Saya menyetujui syarat dan ketentuan serta kebijakan penggunaan FazzLab.</span>
                </label>
                @error('terms')
                    <p class="auth-error">{{ $message }}</p>
                @enderror

                @include('partials.turnstile')

                <button type="submit" class="auth-button">Daftar Sekarang</button>
            </form>

            <div class="mt-6 border-t border-brand-500/15 pt-5 text-center text-sm text-stone-400">
                Sudah punya akun?
                <a href="/auth/login" class="auth-link">Masuk di sini</a>
            </div>
        @endif
    </div>
@endsection
