<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Menolak email sekali pakai dan domain tanpa server email. */
class DeliverableEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return;
        }
        $domain = strtolower(substr(strrchr($value, '@'), 1));

        foreach (config('registration.disposable_domains') as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                $fail('Email sekali pakai tidak bisa digunakan.');

                return;
            }
        }

        if (config('registration.check_dns') && function_exists('checkdnsrr') && ! $this->acceptsMail($domain)) {
            $fail('Domain email tidak ditemukan. Periksa kembali penulisannya.');
        }
    }

    private function acceptsMail(string $domain): bool
    {
        $host = $domain . '.';

        return checkdnsrr($host, 'MX') || checkdnsrr($host, 'A') || checkdnsrr($host, 'AAAA');
    }
}
