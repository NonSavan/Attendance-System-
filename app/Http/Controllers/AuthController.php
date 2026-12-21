<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_LOCK_SECONDS = 600;

    private const MIN_PASSWORD_LENGTH = 6;

    public function showLogin(Request $request)
    {
        $user = $request->user();
        if ($user && $user->active) {
            return redirect()->route($this->homeRoute($user));
        }

        return Inertia::render('Login');
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            return $this->fail($request, 'BAD_CREDENTIALS', 'Username/email and password are required.', 422);
        }

        $throttleKey = 'login:'.strtolower($username);
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            return $this->fail(
                $request,
                'RATE_LIMITED',
                'Too many failed attempts. Try again in a few minutes.',
                429
            );
        }

        $user = User::whereRaw('LOWER(username) = ?', [strtolower($username)])
            ->orWhereRaw('LOWER(email) = ?', [strtolower($username)])
            ->first();

        if (! $user || ! $user->active || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::LOGIN_LOCK_SECONDS);
            if ($request->is('api/*')) {
                return $this->fail($request, 'BAD_CREDENTIALS', 'Incorrect username/email or password.', 401);
            }

            return back()->withErrors([
                'username' => 'Incorrect username/email or password.',
            ])->onlyInput('username');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'token' => $request->session()->getId(),
                'user' => $user->fresh()->toPublicArray(),
            ]);
        }

        return redirect()->intended(route($this->homeRoute($user)));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('login');
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json(array_merge($user->toPublicArray(), [
            'user_id' => $user->id,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ]));
    }

    public function changePassword(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $current = (string) $request->input('current_password', '');
        $next = trim((string) $request->input('new_password', ''));

        if (! Hash::check($current, $user->password)) {
            throw new AppException('BAD_CREDENTIALS', 'Current password is incorrect.', 422);
        }
        if (strlen($next) < self::MIN_PASSWORD_LENGTH) {
            throw new AppException('VALIDATION', 'New password must be at least '.self::MIN_PASSWORD_LENGTH.' characters.', 422);
        }

        $user->password = $next; // hashed by the model cast
        $user->save();

        // Invalidate every session for this user (including other devices),
        // then issue a fresh session for the current browser.
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'changed' => true,
            'token' => $request->session()->getId(),
            'user' => $user->fresh()->toPublicArray(),
        ]);
    }

    private function homeRoute(User $user): string
    {
        return $user->isStudent() ? 'my-attendance' : 'dashboard';
    }

    private function fail(Request $request, string $code, string $message, int $status)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['code' => $code, 'message' => $message], $status);
        }

        return back()->withErrors(['username' => $message])->onlyInput('username');
    }
}
