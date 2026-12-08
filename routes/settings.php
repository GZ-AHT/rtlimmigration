<?php

use App\Http\Controllers\Settings\AvatarController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SignatureController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Profile photo: everyone manages their own.
    Route::get('avatars/{user}', [AvatarController::class, 'show'])->withTrashed()->name('avatar.show');
    Route::post('settings/avatar', [AvatarController::class, 'store'])->middleware('throttle:20,1')->name('avatar.store');
    Route::delete('settings/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    // The user's own receipt signature (students and Accounts).
    Route::get('settings/signature', [SignatureController::class, 'show'])->name('signature.show');
    Route::post('settings/signature', [SignatureController::class, 'store'])->middleware('throttle:20,1')->name('signature.store');
    Route::patch('settings/signature', [SignatureController::class, 'update'])->name('signature.update');
    Route::delete('settings/signature', [SignatureController::class, 'destroy'])->name('signature.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
