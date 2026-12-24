<?php

namespace Visanduma\NovaTwoFactor\Http\Controller;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA as G2fa;
use PragmaRX\Google2FAQRCode\Google2FA;
use PragmaRX\Google2FAQRCode\QRCode\Bacon;
use Visanduma\NovaTwoFactor\Helpers\NovaUser;
use Visanduma\NovaTwoFactor\NovaTwoFactor;
use Visanduma\NovaTwoFactor\TwoFaAuthenticator;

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
                'google2fa_secret' => (new G2fa)->generateSecretKey(),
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
        $request->validate([
            'otp' => 'required|string',
        ]);

        $request->merge(['one_time_password' => $request->input('otp')]);
        $user = $this->novaUser();

        return $user->twoFa()->getConnection()->transaction(function () use ($user, $request) {
            $twoFa = $user->twoFa()->lockForUpdate()->first();
            $user->setRelation('twoFa', $twoFa);
            $authenticator = app(TwoFaAuthenticator::class)->boot($request);

            if (! $twoFa || $twoFa->confirmed || ! $authenticator->isValidOtp()) {
                return response()->json([
                    'message' => __('Invalid OTP !. Please try again'),
                ], 422);
            }

            $recovery = $this->generateRecoveryCode();
            $twoFa->recovery = bcrypt($recovery);
            $twoFa->confirmed = true;
            $twoFa->google2fa_enable = true;
            $twoFa->save();

            return response()->json([
                'message' => __('2FA security successfully activated !'),
                'recovery' => $recovery,
                'url' => '/nova-two-factor/settings',
            ])->header('Cache-Control', 'no-store');
        });
    }

    public function toggle2Fa(Request $request)
    {
        $status = $request->get('status', false);
        $twoFa = $this->novaUser()->twoFa;
        abort_unless($twoFa?->confirmed, 404);

        $twoFa->google2fa_enable = $status;
        $twoFa->save();

        return response()->json([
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
        if (config('nova-two-factor.enable_max_attempts')) {
            $throttleKey = 'nova-two-factor:authenticate:' . $this->novaUser()->id;
            $attempts = config('nova-two-factor.max_attempts_per_minute');

            if (RateLimiter::tooManyAttempts($throttleKey, $attempts)) {
                return back()->withErrors([__('Too many attempts!')]);
            }

            RateLimiter::hit($throttleKey);
        }

        $authenticator = app(TwoFaAuthenticator::class)->boot($request);

        if ($this->novaUser()->twoFaEnabled() && $authenticator->isValidOtp()) {
            if (isset($throttleKey)) {
                RateLimiter::clear($throttleKey);
            }

            session()->put('2fa.logged_at', now());
            session()->put('2fa.prompt', false);

            return redirect()->intended(config('nova.path'));
        }

        return back()->withErrors([__('Incorrect OTP !')]);
    }

    public function recover(Request $request)
    {
        if ($request->isMethod('get')) {
            return view('nova-two-factor::recover');
        }

        $twoFa = $this->novaUser()->twoFa;

        if ($twoFa && Hash::check($request->get('recovery_code'), $twoFa->recovery)) {
            $twoFa->delete();
            app(TwoFaAuthenticator::class)->boot($request)->logout();

            return redirect()->to(config('nova.path'));
        } else {
            return back()->withErrors([__('Incorrect recovery code !')]);
        }
    }

    public function validatePrompt(Request $request)
    {
        $authenticator = app(TwoFaAuthenticator::class)->boot($request);

        if ($this->novaUser()->twoFaEnabled() && $authenticator->isValidOtp()) {

            NovaTwoFactor::setLastPromptTime();

            return response()->json([
                // 'goto' => session()->get('url.intended')
            ]);
        }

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
