<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;

/** Pembeli yang akunnya dibuatkan admin membuat password pertamanya di sini. */
class AccountSetupController extends Controller
{
    public function show(Request $request, User $user)
    {
        $this->ensureValid($request, $user);

        return view('auth.account-setup', ['user' => $user]);
    }

    public function store(Request $request, User $user)
    {
        $this->ensureValid($request, $user);
        $request->validate(['password' => ['required', 'confirmed', Rules\Password::defaults()]]);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ]);
        // Tautan sampai lewat email, jadi alamatnya sudah terbukti milik pembeli.
        $user->email_verified_at ??= now();
        $user->save();
        event(new PasswordReset($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('orders.index')->with('success', 'Password tersimpan. Selamat datang di malangan.com!');
    }

    private function ensureValid(Request $request, User $user): void
    {
        $valid = hash_equals(AccountInviteNotification::fingerprint($user), (string) $request->query('h'));
        abort_unless($valid && ! $user->isAdmin(), 403, 'Tautan sudah dipakai atau tidak berlaku. Gunakan "Lupa password" di halaman masuk.');
    }
}
