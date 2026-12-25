<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controller;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRateLimited;
use Pavloniym\NovaTwoFactor\Events\TwoFactorRecoveryFailed;
use Pavloniym\NovaTwoFactor\Http\Controller\TwoFactorController;
use Pavloniym\NovaTwoFactor\TwoFactorAttempts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFactorController::class)]
#[CoversClass(TwoFactorAttempts::class)]
final class RecoveryTest extends TestCase
{
    #[Test]
    public function recovery_form_uses_the_package_route(): void
    {
        // Arrange
        $this->withTwoFactor();

        // Act
        $result = $this->get(self::API.'/recover');

        // Assert
        $result->assertOk()->assertViewIs('nova-two-factor::recover')->assertSee('name="recovery_code"', false);
    }

    #[Test]
    public function recovery_and_password_reset_have_independent_limits_and_forms_remain_available(): void
    {
        // Arrange
        Config::set('nova-two-factor.attempt_limits', ['recovery' => 1, 'password' => 2]);
        $user = $this->withTwoFactor();
        $user->twoFa->update(['recovery' => Hash::make('single-use')]);
        Event::fake([TwoFactorRateLimited::class, TwoFactorRecoveryFailed::class]);

        // Act
        $this->post(self::API.'/authenticate', ['one_time_password' => 'invalid'])->assertSessionHasErrors();
        $this->post(self::API.'/recover', ['recovery_code' => 'wrong'])->assertSessionHasErrors();
        $this->postJson(self::API.'/clear', ['password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->postJson(self::API.'/clear', ['password' => 'wrong'])->assertJsonValidationErrors('password');
        $blocked = $this->post(self::API.'/recover', ['recovery_code' => 'single-use']);
        $blocked->assertRedirect()->assertHeader('Retry-After')
            ->assertSessionHas('errors', fn ($errors) => $errors->first() === 'Too many attempts!');
        $reset = $this->postJson(self::API.'/clear', ['password' => 'test-password']);

        // Assert
        $reset->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseHas('nova_twofa', ['user_id' => $user->id]);
        $this->get(self::API.'/recover')->assertOk();
        $this->get(self::PAGE.'/clear', ['X-Inertia' => 'true'])->assertOk();
        Event::assertDispatchedTimes(TwoFactorRecoveryFailed::class, 1);
        Event::assertDispatchedTimes(TwoFactorRateLimited::class, 2);
    }

    #[Test]
    public function recovery_rejects_an_invalid_code_and_consumes_a_valid_code(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        $user->twoFa->update(['recovery' => Hash::make('single-use')]);
        $this->withSession(['google2fa.auth_passed' => true]);
        Event::fake([TwoFactorRecoveryFailed::class]);

        // Act
        $failed = $this->post(self::API.'/recover', ['recovery_code' => 'wrong']);
        $failed->assertRedirect()->assertSessionHas('errors', fn ($errors) => $errors->first() === 'Incorrect recovery code !');
        $this->assertDatabaseHas('nova_twofa', ['user_id' => $user->id]);
        $success = $this->post(self::API.'/recover', ['recovery_code' => 'single-use']);
        $this->actingAs($user->fresh());
        $retry = $this->post(self::API.'/recover', ['recovery_code' => 'single-use']);
        $retry->assertRedirect()->assertSessionHas('errors', fn ($errors) => $errors->first() === 'Incorrect recovery code !');

        // Assert
        $success->assertRedirect('/nova')->assertSessionMissing('google2fa.auth_passed');
        $this->assertDatabaseMissing('nova_twofa', ['user_id' => $user->id]);
        Event::assertDispatchedTimes(TwoFactorRecoveryFailed::class, 2);
    }

    #[Test]
    public function reset_requires_the_current_password_and_removes_only_the_signed_in_users_factor(): void
    {
        // Arrange
        $other = $this->withTwoFactor();
        $user = $this->withTwoFactor();
        $this->withSession(['google2fa.auth_passed' => true]);

        // Act
        $page = $this->get(self::PAGE.'/clear', ['X-Inertia' => 'true']);
        $invalid = $this->postJson(self::API.'/clear', ['password' => 'wrong']);
        $this->assertDatabaseCount('nova_twofa', 2);
        $reset = $this->postJson(self::API.'/clear', ['password' => 'test-password', 'user_id' => $other->id]);

        // Assert
        $page->assertOk()->assertJsonPath('component', 'NovaTwoFactor.Clear');
        $invalid->assertUnprocessable()->assertJsonValidationErrors('password');
        $reset->assertOk()->assertJsonStructure(['message'])->assertSessionMissing('google2fa.auth_passed');
        $this->assertDatabaseMissing('nova_twofa', ['user_id' => $user->id]);
        $this->assertDatabaseHas('nova_twofa', ['user_id' => $other->id]);
    }

    #[Test]
    public function legacy_credentials_survive_login_and_remain_valid_for_recovery(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        $secret = 'JBSWY3DPEHPK3PXP';
        $recovery = 'DEMO-1234-ABCD-EFGH';
        $hash = Hash::make($recovery);
        $user->twoFa->update(['google2fa_secret' => $secret, 'recovery' => $hash]);

        // Act
        $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)])
            ->assertRedirect('/nova')->assertSessionHas('2fa.logged_at');
        $stored = $user->twoFa()->firstOrFail();
        $recovered = $this->post(self::API.'/recover', ['recovery_code' => $recovery]);

        // Assert
        $this->assertSame($secret, $stored->google2fa_secret);
        $this->assertSame($hash, $stored->recovery);
        $recovered->assertRedirect('/nova');
        $this->assertDatabaseMissing('nova_twofa', ['user_id' => $user->id]);
    }
}
