<?php

namespace Pavloniym\NovaTwoFactor\Http\Controller;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Pavloniym\NovaTwoFactor\Events\TwoFactorAuthenticated;
use Pavloniym\NovaTwoFactor\Events\TwoFactorAuthenticationFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorConfirmationFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorPromptFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorPromptVerified;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRateLimited;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRecoveryFailed;
use Pavloniym\NovaTwoFactor\Helpers\NovaUser;
use Pavloniym\NovaTwoFactor\NovaTwoFactor;
use Pavloniym\NovaTwoFactor\TwoFaAuthenticator;
use PragmaRX\Google2FA\Google2FA as G2fa;
use PragmaRX\Google2FAQRCode\Google2FA;
use PragmaRX\Google2FAQRCode\QRCode\Bacon;

class TwoFactorController
{
    use NovaUser;

    public function register()
    {
        $user = $this->novaUser();

        // Lock the user because there is no 2FA row to lock on the first visit.
        $twoFa = $user->getConnection()->transaction(static function () use ($user) {
            $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());

            return $user->twoFa()->first() ?? $user->twoFa()->create([
                'google2fa_secret' => (new G2fa)->generateSecretKey(32),
            ]);
        });

        $user->setRelation('twoFa', $twoFa);

        if ($twoFa->confirmed) {
            return $this->settings();
        }

        $secret = $twoFa->google2fa_secret;
        $company = config('app.name');
        $email = $user->email ?: (string) $user->getAuthIdentifier();
        $isSvg = config('nova-two-factor.use_offline_qr');

        if ($isSvg) {
            $qrCodeService = new Bacon(new SvgImageBackEnd);
            $url = (new Google2FA($qrCodeService))->getQRCodeInline($company, $email, $secret, 250);
        } else {
            $url = $this->getOnlineQrCode($company, $email, $secret);
        }

        return inertia('NovaTwoFactor.Register', [
            'qr_url' => $url,
            'secret' => $secret,
            'svg' => $isSvg,
        ]);
    }

    public function settings()
    {
        return inertia('NovaTwoFactor.Settings', [
            'enabled' => $this->novaUser()->twoFaEnabled(),
        ]);
    }

    private function generateRecoveryCode(): string
    {
        $recoveryKey = strtoupper(Str::random(16));
        $recoveryKey = str_split($recoveryKey, 4);
        $recoveryKey = implode('-', $recoveryKey);

        return $recoveryKey;
    }

    public function verifyOtp(Request $request)
    {
        $user = $this->novaUser();

        try {
            $request->validate([
                'otp' => 'required|string',
            ]);
        } catch (ValidationException $exception) {
            event(new TwoFactorConfirmationFailed($user));

            throw $exception;
        }

        $request->merge(['one_time_password' => $request->input('otp')]);

        $recovery = $user->twoFa()->getConnection()->transaction(function () use ($user, $request): ?string {
            $twoFa = $user->twoFa()->lockForUpdate()->first();
            $user->setRelation('twoFa', $twoFa);
            $authenticator = app(TwoFaAuthenticator::class)->boot($request);

            if (! $twoFa || $twoFa->confirmed || ! $authenticator->isValidOtp()) {
                return null;
            }

            $recovery = $this->generateRecoveryCode();
            $twoFa->recovery = bcrypt($recovery);
            $twoFa->confirmed = true;
            $twoFa->google2fa_enable = true;
            $twoFa->save();

            return $recovery;
        });

        if ($recovery === null) {
            event(new TwoFactorConfirmationFailed($user));

            return response()->json([
                'message' => __('Invalid OTP !. Please try again'),
            ], 422);
        }

        return response()->json([
            'message' => __('2FA security successfully activated !'),
            'recovery' => $recovery,
            'url' => '/nova-two-factor/settings',
        ])->header('Cache-Control', 'no-store');
    }

    public function toggle2Fa(Request $request)
    {
        $request->validate([
            'status' => 'required|boolean',
            'otp' => 'required|string',
        ]);

        $user = $this->novaUser();
        $status = $request->boolean('status');
        $request->merge(['one_time_password' => $request->input('otp')]);

        $verified = $user->twoFa()->getConnection()->transaction(static function () use ($user, $request, $status): bool {
            $twoFa = $user->twoFa()->lockForUpdate()->first();
            abort_unless($twoFa?->confirmed, 404);
            $user->setRelation('twoFa', $twoFa);

            if (!app(TwoFaAuthenticator::class)->boot($request)->isValidOtp()) {
                return false;
            }

            $twoFa->google2fa_enable = $status;
            $twoFa->save();

            return true;
        });

        if (!$verified) {
            event(new TwoFactorPromptFailed($user));

            return response()->json(['message' => __('Incorrect OTP')], 422);
        }

        return response()->json([
            'enabled' => $status,
            'message' => $status ? __('2FA feature enabled!') : __('2FA feature disabled !'),
        ]);
    }

    public function getOnlineQrCode($company, $holder, $secret, $size = 500)
    {

        $url = rawurlencode((new Google2FA)->getQRCodeUrl($company, $holder, $secret));

        return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$url}";

    }

    public function authenticate(Request $request)
    {
        $user = $this->novaUser();

        if (config('nova-two-factor.enable_max_attempts')) {
            $throttleKey = 'nova-two-factor:authenticate:' . $user->id;
            $attempts = config('nova-two-factor.max_attempts_per_minute');

            if (RateLimiter::tooManyAttempts($throttleKey, $attempts)) {
                event(new TwoFactorRateLimited($user));

                return back()->withErrors([__('Too many attempts!')]);
            }

            RateLimiter::hit($throttleKey);
        }

        $authenticator = app(TwoFaAuthenticator::class)->boot($request);

        if ($user->twoFaEnabled() && $authenticator->isValidOtp()) {
            if (isset($throttleKey)) {
                RateLimiter::clear($throttleKey);
            }

            session()->put('2fa.logged_at', now());
            session()->put('2fa.prompt', false);

            event(new TwoFactorAuthenticated($user));

            return redirect()->intended(config('nova.path'));
        }

        event(new TwoFactorAuthenticationFailed($user));

        return back()->withErrors([__('Incorrect OTP !')]);
    }

    public function recover(Request $request)
    {
        if ($request->isMethod('get')) {
            return view('nova-two-factor::recover');
        }

        $user = $this->novaUser();
        $twoFa = $user->twoFa;

        if ($twoFa && Hash::check($request->get('recovery_code'), $twoFa->recovery)) {
            $twoFa->delete();
            app(TwoFaAuthenticator::class)->boot($request)->logout();

            return redirect()->to(config('nova.path'));
        }

        event(new TwoFactorRecoveryFailed($user));

        return back()->withErrors([__('Incorrect recovery code !')]);
    }

    public function validatePrompt(Request $request)
    {
        $user = $this->novaUser();
        $authenticator = app(TwoFaAuthenticator::class)->boot($request);

        if ($user->twoFaEnabled() && $authenticator->isValidOtp()) {
            NovaTwoFactor::setLastPromptTime();

            event(new TwoFactorPromptVerified($user));

            return response()->json([
                // 'goto' => session()->get('url.intended')
            ]);
        }

        event(new TwoFactorPromptFailed($user));

        return response()->json([
            'message' => __('Incorrect OTP'),
        ], 422);
    }

    public function clear(Request $request)
    {
        if ($request->isMethod('get')) {
            return inertia('NovaTwoFactor.Clear');
        }

        $request->validate([
            'password' => 'required|current_password:' . config('nova.guard'),
        ]);

        app(TwoFaAuthenticator::class)->logout();

        $this->novaUser()->twoFa?->delete();

        return response()->json(['message' => __('Two FA settings has been cleared')]);
    }
}
