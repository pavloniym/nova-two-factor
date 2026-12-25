<?php

namespace Pavloniym\NovaTwoFactor;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRateLimited;

final class TwoFactorAttempts
{
    private function __construct(private string $key) {}

    public static function start(Request $request, Authenticatable $user, string $credential = 'otp'): ?self
    {
        if (! config('nova-two-factor.enable_max_attempts')) {
            return null;
        }

        // Keep the sign-in counter across upgrades.
        $bucket = $credential === 'otp' ? 'authenticate' : $credential;
        $key = 'nova-two-factor:'.$bucket.':'.$user->getAuthIdentifier();
        $limit = config("nova-two-factor.attempt_limits.{$credential}")
            ?? config('nova-two-factor.max_attempts_per_minute');

        if (RateLimiter::hit($key) <= $limit) {
            return new self($key);
        }

        event(new TwoFactorRateLimited($user));

        $message = __('Too many attempts!');
        $response = $request->expectsJson() || $request->isJson()
            ? response()->json(['message' => $message], 429)
            : back()->withErrors([$message]);

        throw new HttpResponseException($response->header('Retry-After', RateLimiter::availableIn($key)));
    }

    public function clear(): void
    {
        RateLimiter::clear($this->key);
    }
}
