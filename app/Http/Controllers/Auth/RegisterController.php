<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Pterodactyl\Models\StoreSetting;
use Pterodactyl\Models\User;
use Pterodactyl\Rules\Username;
use Pterodactyl\Http\Controllers\Controller;

class RegisterController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran publik.
     */
    public function show()
    {
        $registrationOpen = $this->settingBoolean('registration_open', true);

        if (!$registrationOpen) {
            abort(response()->view('store.register', [
                'registrationOpen' => false,
            ], 403));
        }

        return view('store.register', ['registrationOpen' => true]);
    }

    /**
     * Buat akun baru dan kirim tautan verifikasi email bila diperlukan.
     */
    public function store(Request $request)
    {
        $usernameRules = ['required', 'string', 'max:191', Rule::unique('users', 'username')];

        if (class_exists(Username::class)) {
            $usernameRules[] = new Username();
        }

        $validated = $request->validate([
            'username' => $usernameRules,
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'accepted',
        ], [
            'username.unique' => 'Username ini sudah digunakan.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'terms.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
        ], [
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'terms' => 'Syarat dan ketentuan',
        ]);

        $languages = array_keys((new User())->getAvailableLanguages());
        $defaultLanguage = (string) config('app.locale', 'en');
        if (!in_array($defaultLanguage, $languages, true)) {
            $defaultLanguage = 'en';
        }
        $language = in_array('id', $languages, true) ? 'id' : $defaultLanguage;

        $attributes = [
            'uuid' => (string) Str::uuid(),
            'username' => $validated['username'],
            'email' => $validated['email'],
            'name_first' => 'Pelanggan',
            'name_last' => 'FazzLab',
            'password' => Hash::make($validated['password']),
            'language' => $language,
            'root_admin' => false,
            'store_locked' => true,
            'max_servers' => null,
            'cpu_limit' => null,
            'memory_limit' => null,
            'disk_limit' => null,
            // Verifikasi memakai URL bertanda tangan, jadi tidak ada token yang disimpan.
            'email_verified_at' => null,
            'email_verification_token' => null,
        ];

        if (!$this->settingBoolean('require_email_verification', true)) {
            $attributes['email_verified_at'] = now();
        }

        $user = new User();
        $user->forceFill($attributes)->save();

        if ($this->settingBoolean('require_email_verification', true)) {
            $mailSent = $this->sendVerificationMail($user);
            $redirect = redirect()->route('register.notice')->with('verify_email', $user->email);

            return $mailSent
                ? $redirect->with('success', 'Akun berhasil dibuat. Email verifikasi sudah dikirim.')
                : $redirect->with('error', 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Silakan kirim ulang atau hubungi admin FazzLab.');
        }

        $user->forceFill(['email_verification_token' => null])->save();
        Auth::login($user);

        return redirect('/')->with('success', 'Akun berhasil dibuat. Selamat datang di FazzLab.');
    }

    /**
     * Verifikasi email melalui tautan bertanda tangan yang berlaku 24 jam.
     */
    public function verify(Request $request, User $user, string $hash)
    {
        $invalid = redirect()->route('register.notice')
            ->with('verify_email', $user->email)
            ->with('error', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.');

        if (!$request->hasValidSignature()) {
            return $invalid;
        }

        if (!hash_equals(sha1($user->email), (string) $hash)) {
            return $invalid;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_token' => null,
        ])->save();

        Auth::login($user);

        return redirect('/')->with('success', 'Email berhasil diverifikasi. Selamat berbelanja di FazzLab.');
    }

    /**
     * Kirim ulang tautan verifikasi dari halaman "Cek Email Anda".
     */
    public function resend(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ], [
            'email' => 'Email',
        ]);

        $redirect = redirect()->route('register.notice')->with('verify_email', $validated['email']);
        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null) {
            return $redirect->with('error', 'Email tersebut belum terdaftar. Silakan daftar terlebih dahulu.');
        }

        if ($user->email_verified_at !== null) {
            return $redirect->with('success', 'Email ini sudah terverifikasi. Silakan masuk ke panel.');
        }

        return $this->sendVerificationMail($user)
            ? $redirect->with('success', 'Email verifikasi dikirim ulang. Silakan cek kotak masuk dan folder spam.')
            : $redirect->with('error', 'Email verifikasi gagal dikirim. Periksa konfigurasi SMTP atau hubungi admin FazzLab.');
    }

    /**
     * Halaman informasi setelah pendaftaran.
     */
    public function notice()
    {
        $email = (string) session('verify_email', '');

        return view('store.verify-notice', [
            'email' => $email,
            'maskedEmail' => $this->maskEmail($email),
        ]);
    }

    /**
     * Kirim tautan verifikasi. Mengembalikan false bila SMTP menolak/gagal.
     */
    private function sendVerificationMail(User $user): bool
    {
        $url = URL::temporarySignedRoute('register.verify', now()->addDay(), [
            'user' => $user->id,
            'hash' => sha1($user->email),
        ]);

        try {
            Mail::send('emails.store.verify', [
                'user' => $user,
                'url' => $url,
                'appName' => config('app.name'),
            ], function ($message) use ($user) {
                $message->to($user->email, $user->username)
                    ->subject('Verifikasi email FazzLab');
            });

            return true;
        } catch (Throwable $exception) {
            // Jangan tulis alamat email, isi pesan, atau tautan ke dalam log.
            Log::warning('Gagal mengirim email verifikasi FazzLab untuk pengguna #' . $user->id, [
                'exception' => get_class($exception),
            ]);

            return false;
        }
    }

    /**
     * Sembunyikan sebagian alamat email untuk ditampilkan di halaman notice.
     */
    private function maskEmail(string $email): string
    {
        if ($email === '' || !str_contains($email, '@')) {
            return '';
        }

        [$local, $domain] = explode('@', $email, 2);
        $first = substr($local, 0, 1);
        $last = substr($local, -1);
        $stars = strlen($local) > 2 ? str_repeat('*', min(5, strlen($local) - 2)) : '*';

        return $first . $stars . $last . '@' . $domain;
    }

    /**
     * Baca pengaturan boolean dari toko dengan nilai bawaan yang aman.
     */
    private function settingBoolean(string $key, bool $default): bool
    {
        $value = StoreSetting::value($key, $default);

        return filter_var($value === null ? $default : $value, FILTER_VALIDATE_BOOLEAN);
    }
}
