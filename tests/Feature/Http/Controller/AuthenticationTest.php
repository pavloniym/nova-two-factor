<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controller;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Pavloniym\NovaTwoFactor\Events\TwoFactorAuthenticated;
use Pavloniym\NovaTwoFactor\Events\TwoFactorAuthenticationFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorConfirmationFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorPromptFailed;
use Pavloniym\NovaTwoFactor\Events\TwoFactorPromptVerified;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRateLimited;
use Pavloniym\NovaTwoFactor\Http\Controller\TwoFactorController;
use Pavloniym\NovaTwoFactor\TwoFactorAttempts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFactorController::class)]
#[CoversClass(TwoFactorAttempts::class)]
final class AuthenticationTest extends TestCase
{
    #[Test]
    public function valid_login_clears_attempts_and_redirects_to_the_intended_page(): void
    {
        // Arrange
        Config::set('nova-two-factor.enable_max_attempts', true);
        $user = $this->withTwoFactor();
        $this->withSession(['url.intended' => '/nova/dashboard']);
        Event::fake([TwoFactorAuthenticated::class]);

        // Act
        $result = $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)]);

        // Assert
        $result->assertRedirect('/nova/dashboard')->assertSessionHas('2fa.logged_at')
            ->assertSessionHas('2fa.prompt', false)->assertSessionHas('google2fa.auth_passed', true);
        $this->assertSame(0, RateLimiter::attempts('nova-two-factor:authenticate:'.$user->id));
        Event::assertDispatched(TwoFactorAuthenticated::class, fn ($event) => $event->user->is($user));
    }

    #[Test]
    public function the_attempt_limit_is_per_user_and_expires_after_one_minute(): void
    {
        // Arrange
        Config::set('nova-two-factor.enable_max_attempts', true);
        Config::set('nova-two-factor.max_attempts_per_minute', 1);
        $user = $this->withTwoFactor();
        Event::fake([TwoFactorAuthenticationFailed::class, TwoFactorRateLimited::class]);

        // Act
        $failed = $this->post(self::API.'/authenticate', ['one_time_password' => 'invalid']);
        $failed->assertRedirect()->assertSessionHas('errors', fn ($errors) => $errors->first() === 'Incorrect OTP !');
        $limited = $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)]);
        $limited->assertRedirect()->assertSessionHas('errors', fn ($errors) => $errors->first() === 'Too many attempts!');
        $other = $this->withTwoFactor();
        $allowed = $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($other)]);
        $this->travel(61)->seconds();
        $this->actingAs($user);
        $retry = $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)]);

        // Assert
        $allowed->assertRedirect('/nova');
        $retry->assertRedirect('/nova');
        Event::assertDispatchedTimes(TwoFactorAuthenticationFailed::class, 1);
        Event::assertDispatched(TwoFactorRateLimited::class, fn ($event) => $event->user->is($user));
    }

    #[Test]
    public function otp_verification_shares_one_limit_across_actions(): void
    {
        // Arrange
        $this->freezeTime();
        Config::set('nova-two-factor.enable_max_attempts', true);
        Config::set('nova-two-factor.attempt_limits.otp', 2);
        $user = $this->withTwoFactor();
        Event::fake([TwoFactorRateLimited::class, TwoFactorConfirmationFailed::class, TwoFactorPromptFailed::class]);

        // Act
        $this->postJson(self::API.'/toggle', ['status' => false, 'otp' => 'invalid'])->assertUnprocessable();
        $this->post(self::API.'/authenticate', ['one_time_password' => 'invalid'])->assertSessionHasErrors();
        $otp = $this->otp($user);
        $prompt = $this->postJson(self::API.'/validatePrompt', ['one_time_password' => $otp]);
        $toggle = $this->postJson(self::API.'/toggle', ['status' => false, 'otp' => $otp]);
        $confirmation = $this->postJson(self::API.'/confirm', ['otp' => $otp]);

        // Assert
        foreach ([$prompt, $toggle, $confirmation] as $response) {
            $response->assertTooManyRequests()->assertHeader('Retry-After', '60')
                ->assertExactJson(['message' => 'Too many attempts!']);
        }
        $this->assertTrue($user->refresh()->twoFaEnabled());
        $this->assertFalse(session()->has('2fa.prompt_at'));
        Event::assertDispatchedTimes(TwoFactorRateLimited::class, 3);
        Event::assertDispatchedTimes(TwoFactorPromptFailed::class, 1);
        Event::assertNotDispatched(TwoFactorConfirmationFailed::class);
    }

    #[Test]
    public function successful_verification_resets_the_otp_limit(): void
    {
        // Arrange
        Config::set('nova-two-factor.enable_max_attempts', true);
        Config::set('nova-two-factor.max_attempts_per_minute', 1);
        $user = $this->withTwoFactor(false, false);
        $otp = $this->otp($user);

        // Act
        $this->postJson(self::API.'/confirm', ['otp' => $otp])->assertOk();
        $this->postJson(self::API.'/validatePrompt', ['one_time_password' => $otp])->assertOk();
        $this->postJson(self::API.'/toggle', ['status' => false, 'otp' => $otp])->assertOk();

        // Assert
        $this->assertSame(0, RateLimiter::attempts('nova-two-factor:authenticate:'.$user->id));
    }

    #[Test]
    public function the_prompt_timestamp_changes_only_after_a_correct_otp(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        Event::fake([TwoFactorPromptVerified::class, TwoFactorPromptFailed::class]);

        // Act
        $invalid = $this->postJson(self::API.'/validatePrompt', ['one_time_password' => 'invalid']);
        $invalid->assertSessionMissing('2fa.prompt_at');
        $valid = $this->postJson(self::API.'/validatePrompt', ['one_time_password' => $this->otp($user)]);

        // Assert
        $invalid->assertUnprocessable()->assertJsonPath('message', 'Incorrect OTP');
        $valid->assertOk()->assertExactJson([])->assertSessionHas('2fa.prompt_at');
        Event::assertDispatchedTimes(TwoFactorPromptFailed::class, 1);
        Event::assertDispatchedTimes(TwoFactorPromptVerified::class, 1);
    }

    #[Test]
    public function disabled_protection_cannot_create_a_verified_session_or_prompt_time(): void
    {
        // Arrange
        $user = $this->withTwoFactor(false);
        $payload = ['one_time_password' => $this->otp($user)];
        Event::fake([TwoFactorAuthenticated::class, TwoFactorPromptVerified::class]);

        // Act
        $login = $this->post(self::API.'/authenticate', $payload);
        $prompt = $this->postJson(self::API.'/validatePrompt', $payload);

        // Assert
        $login->assertRedirect()->assertSessionMissing('2fa.logged_at');
        $prompt->assertUnprocessable()->assertSessionMissing('2fa.prompt_at');
        Event::assertNotDispatched(TwoFactorAuthenticated::class);
        Event::assertNotDispatched(TwoFactorPromptVerified::class);
    }

    #[Test]
    public function login_errors_are_rendered_on_the_challenge_form(): void
    {
        // Arrange
        Config::set('nova-two-factor.enable_max_attempts', false);
        $user = $this->withTwoFactor();
        $this->from(self::API.'/auth-otp');

        // Act
        $login = $this->post(self::API.'/authenticate', []);
        $form = $this->get(self::API.'/auth-otp');

        // Assert
        $this->assertSame(0, RateLimiter::attempts('nova-two-factor:authenticate:'.$user->id));
        $login->assertRedirect(self::API.'/auth-otp');
        $form->assertOk()->assertViewIs('nova-two-factor::sign-in')->assertSee('Incorrect OTP !')
            ->assertSee(route('nova-two-factor.recover'))->assertSee('autocomplete="one-time-code"', false);
    }
}
