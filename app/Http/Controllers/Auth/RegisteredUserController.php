<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\DeliverableEmail;
use App\Services\RegistrationGuard;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, RegistrationGuard $guard): RedirectResponse
    {
        $guard->checkBot($request);
        $guard->checkLimit($request);

        $request->validate([
            'name' => ['required', 'string', 'max:100', 'not_regex:#https?:|www\.|://|[<>]#i'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, new DeliverableEmail],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], ['name.not_regex' => 'Nama tidak boleh berisi tautan atau simbol < >.']);

        $guard->checkTurnstile($request);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $guard->recordSuccess($request);
        event(new Registered($user)); // memicu sendEmailVerificationNotification() → kirim OTP

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
