<?php

use App\Http\Controllers\Admin\AssemblyController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BusinessPartnerController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CredentialController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryReceiptController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\InventoryCsvController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StockTransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarehouseDashboardController;
use App\Http\Controllers\Admin\WarehouseLocationController;
use App\Mail\MyTestEmail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('admin.dashboard');
    }

    return view('welcome');
})->name('home');

Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('admin.dashboard');
    }

    return view('welcome');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'username' => 'required',
        'password' => 'required',
    ]);

    $loginField = filter_var($credentials['username'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

    if (Auth::attempt([$loginField => $credentials['username'], 'password' => $credentials['password']], $request->boolean('remember'))) {
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))->with('status', 'Authentication successful! Welcome, '.Auth::user()->name);
    }

    return back()->withErrors([
        'username' => 'Authentication error: Invalid credentials provided. Please verify your email/username and password.',
    ])->withInput($request->only('username'));
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);

    $status = Password::sendResetLink(
        $request->only('email')
    );

    return $status === Password::RESET_LINK_SENT
        ? back()->with('status', __($status))
        : back()->withErrors(['email' => __($status)]);
})->name('password.email');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email'),
    ]);
})->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:8|confirmed',
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        }
    );

    return $status === Password::PASSWORD_RESET
        ? redirect()->route('login')->with('status', __($status))
        : back()->withErrors(['email' => __($status)]);
})->name('password.update');

Route::get('/confirm-password', function () {
    return view('auth.confirm-password');
})->middleware('auth')->name('password.confirm');

Route::post('/confirm-password', function (Request $request) {
    $request->validate([
        'password' => ['required', 'current_password'],
    ]);

    $request->session()->put('auth.password_confirmed_at', time());

    return redirect()->intended(route('admin.settings.security'));
})->middleware(['auth', 'throttle:6,1'])->name('password.confirm.store');

Route::get('/email/verify', function () {
    return redirect()->route('admin.settings.profile');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('admin.settings.profile')->with('status', 'Your email address has been verified.');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return redirect()->route('admin.settings.profile')->with('status', 'Your email address is already verified.');
    }

    if (! $request->user()->trySendEmailVerificationNotification()) {
        return redirect()->route('admin.settings.profile')->withErrors([
            'email' => 'Unable to send the verification email. Please check the mail server configuration in .env and review storage/logs/laravel.log.',
        ]);
    }

    return redirect()->route('admin.settings.profile')->with('status', 'A verification email has been sent.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');



require __DIR__.'/admin.php';
require __DIR__.'/setup.php';
require __DIR__.'/test.php';
require __DIR__.'/assembly.php';
require __DIR__.'/inventory.php';