<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Log;

/**
 * Logs security-relevant authentication events to the 'security' log channel.
 *
 * Covers OWASP A09:2021 — Security Logging and Monitoring Failures.
 * Registered via Event::listen() in AppServiceProvider.
 */
class LogAuthenticationEvents
{
    public function handleLogin(Login $event): void
    {
        Log::channel('security')->info('Login successful', [
            'event'   => 'auth.login.success',
            'user_id' => $event->user->getAuthIdentifier(),
            'ip'      => request()->ip(),
            'ua'      => substr((string) request()->userAgent(), 0, 200),
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        Log::channel('security')->warning('Login failed', [
            'event'    => 'auth.login.failure',
            'username' => $event->credentials['email'] ?? 'unknown',
            'ip'       => request()->ip(),
            'ua'       => substr((string) request()->userAgent(), 0, 200),
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        Log::channel('security')->warning('Account locked out — too many attempts', [
            'event' => 'auth.lockout',
            'ip'    => $event->request->ip(),
            'input' => $event->request->input('email', 'unknown'),
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        Log::channel('security')->info('Logout', [
            'event'   => 'auth.logout',
            'user_id' => $event->user?->getAuthIdentifier(),
            'ip'      => request()->ip(),
        ]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        Log::channel('security')->info('Password reset', [
            'event'   => 'auth.password_reset',
            'user_id' => $event->user->getAuthIdentifier(),
            'ip'      => request()->ip(),
        ]);
    }
}
