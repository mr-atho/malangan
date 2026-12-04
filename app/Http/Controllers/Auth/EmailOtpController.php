<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class EmailOtpController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('home'));
        }
        return view('auth.verify-otp');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['otp' => 'required|digits:6']);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('home'));
        }

        $key = 'otp-verify:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return back()->withErrors(['otp' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit."]);
        }

        if (! $user->isOtpValid($request->otp)) {
            RateLimiter::hit($key, 600);

            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        RateLimiter::clear($key);
        $user->markEmailAsVerifiedAndClearOtp();

        return redirect()->route('home')->with('success', 'Email berhasil diverifikasi! Selamat datang di malangan.com.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('home'));
        }

        // Throttle: 1 menit per resend
        if ($user->otp_expires_at && $user->otp_expires_at->isAfter(now()->addMinutes(9))) {
            return back()->withErrors(['otp' => 'Tunggu sebentar sebelum meminta kode baru.']);
        }

        $user->generateAndSendOtp();

        return back()->with('success', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
