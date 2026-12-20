<?php

namespace Pterodactyl\Http\Middleware;

use Throwable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VerifyTurnstile
{
    /**
     * Verifikasi token Cloudflare Turnstile pada formulir publik.
     * Jika secret belum diisi, middleware dilewati sementara.
     */
    public function handle(Request $request, Closure $next)
    {
        $secret = (string) config('services.turnstile.secret_key');

        if ($secret === '') {
            return $next($request);
        }

        $token = (string) $request->input('cf-turnstile-response', '');

        if ($token === '') {
            return $this->reject($request, 'Verifikasi keamanan wajib dilakukan. Silakan coba lagi.');
        }

        try {
            $response = Http::asForm()->timeout(10)->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]
            );

            if (!$response->successful() || $response->json('success') !== true) {
                $codes = $response->json('error-codes', []);
                Log::warning('Turnstile menolak permintaan.', [
                    'codes' => is_array($codes) ? $codes : [],
                ]);

                return $this->reject($request, 'Verifikasi keamanan gagal. Silakan coba lagi.');
            }
        } catch (Throwable $exception) {
            // Jangan simpan token Turnstile ke dalam log.
            Log::warning('Turnstile tidak dapat diverifikasi.', [
                'exception' => get_class($exception),
            ]);

            return $this->reject($request, 'Verifikasi keamanan sementara tidak tersedia. Silakan coba lagi.');
        }

        return $next($request);
    }

    /**
     * Kembalikan ke halaman sebelumnya dengan pesan error yang aman.
     */
    private function reject(Request $request, string $message)
    {
        return back()
            ->withErrors(['cf-turnstile-response' => $message])
            ->withInput($request->except([
                '_token',
                'password',
                'password_confirmation',
                'cf-turnstile-response',
            ]));
    }
}
