<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controller;

use Illuminate\Support\Facades\Event;
use Pavloniym\NovaTwoFactor\Events\TwoFactorPromptFailed;
use Pavloniym\NovaTwoFactor\Http\Controller\TwoFactorController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFactorController::class)]
final class ToggleTwoFactorTest extends TestCase
{
    /** @return array<string,array{bool}> */
    public static function statuses(): array
    {
        return ['enable' => [true], 'disable' => [false]];
    }

    #[Test]
    #[DataProvider('statuses')]
    public function only_a_freshly_verified_code_can_change_the_status(bool $status): void
    {
        // Arrange
        $user = $this->withTwoFactor(! $status);
        $secret = $user->twoFa->google2fa_secret;
        $otp = chunk_split($this->otp($user), 3, "\u{00a0}");

        // Act
        $result = $this->postJson(self::API.'/toggle', compact('status', 'otp'));

        // Assert
        $result->assertOk()->assertJsonPath('enabled', $status)->assertJsonStructure(['message']);
        $this->assertSame($status, $user->refresh()->twoFaEnabled());
        $this->assertSame($secret, $user->twoFa->google2fa_secret);
        $this->assertTrue($user->twoFaConfirmed());
    }

    #[Test]
    #[DataProvider('statuses')]
    public function an_authenticated_session_cannot_replace_the_code(bool $status): void
    {
        // Arrange
        $user = $this->withTwoFactor(! $status);
        $this->withSession(['google2fa.auth_passed' => true, 'google2fa.auth_time' => now()]);
        Event::fake([TwoFactorPromptFailed::class]);

        // Act
        $missing = $this->postJson(self::API.'/toggle', ['status' => $status]);
        $invalid = $this->postJson(self::API.'/toggle', ['status' => $status, 'otp' => 'invalid']);

        // Assert
        $missing->assertUnprocessable()->assertJsonValidationErrors('otp');
        $invalid->assertUnprocessable()->assertJsonPath('message', 'Incorrect OTP');
        $this->assertSame(! $status, $user->refresh()->twoFaEnabled());
        Event::assertDispatched(TwoFactorPromptFailed::class, fn ($event) => $event->user->is($user));
    }

    #[Test]
    public function an_unconfirmed_setup_cannot_be_enabled_by_toggling(): void
    {
        // Arrange
        $user = $this->withTwoFactor(false, false);

        // Act
        $result = $this->postJson(self::API.'/toggle', ['status' => true, 'otp' => $this->otp($user)]);

        // Assert
        $result->assertNotFound();
        $this->assertFalse($user->refresh()->twoFaEnabled());
    }
}
