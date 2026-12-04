<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Perlindungan spam pada form pendaftaran. */
class RegistrationGuard
{
    public static function formToken(): string
    {
        return Crypt::encryptString('register|' . now()->timestamp);
    }

    /** Jebakan bot: kolom tersembunyi harus kosong dan form tidak boleh diisi secepat kilat. */
    public function checkBot(Request $request): void
    {
        try {
            [$type, $time] = explode('|', Crypt::decryptString((string) $request->string('form_token')));
            $age = $type === 'register' ? now()->timestamp - (int) $time : -1;
        } catch (Throwable) {
            $age = -1;
        }

        if ($request->filled('website') || $age < config('registration.min_seconds') || $age > 86400) {
            $this->fail('Pendaftaran gagal diproses. Muat ulang halaman lalu coba lagi.');
        }
    }

    public function checkLimit(Request $request): void
    {
        foreach ($this->limits($request) as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
                $this->fail("Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam {$minutes} menit.");
            }
        }
    }

    public function recordSuccess(Request $request): void
    {
        foreach ($this->limits($request) as [$key, , $seconds]) {
            RateLimiter::hit($key, $seconds);
        }
    }

    /** Cloudflare Turnstile; hanya aktif bila kedua kunci diisi di .env. */
    public function checkTurnstile(Request $request): void
    {
        if (! self::turnstileEnabled()) {
            return;
        }

        try {
            $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => (string) $request->string('cf-turnstile-response'),
                'remoteip' => $request->ip(),
            ])->json('success') === true;
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        if (! $ok) {
            $this->fail('Verifikasi keamanan gagal. Coba lagi.');
        }
    }

    public static function turnstileEnabled(): bool
    {
        return config('services.turnstile.site_key') && config('services.turnstile.secret_key');
    }

    private function limits(Request $request): array
    {
        $ip = $request->ip();

        return [
            ["register-10m:{$ip}", config('registration.max_per_10_minutes'), 600],
            ["register-day:{$ip}", config('registration.max_per_day'), 86400],
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['register' => $message]);
    }
}
