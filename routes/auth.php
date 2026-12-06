<?php

use App\Http\Controllers\Auth\AccountSetupController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailOtpController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

// Akun yang dibuatkan admin: tautan bertanda tangan dari email undangan.
Route::middleware(['signed', 'throttle:10,1'])->group(function () {
    Route::get('akun/aktifkan/{user}', [AccountSetupController::class, 'show'])->name('account.setup');
    Route::post('akun/aktifkan/{user}', [AccountSetupController::class, 'store'])->name('account.setup.store');
});

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:20,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    // OTP email verification (menggantikan link-based verification)
    Route::get('email/verify', [EmailOtpController::class, 'show'])->name('verification.notice');
    Route::post('email/verify/otp', [EmailOtpController::class, 'verify'])->name('verification.otp.verify');
    Route::post('email/verify/otp/resend', [EmailOtpController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('verification.otp.resend');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
