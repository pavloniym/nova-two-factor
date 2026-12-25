<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controller;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Pavloniym\NovaTwoFactor\Events\TwoFactorConfirmationFailed;
use Pavloniym\NovaTwoFactor\Http\Controller\TwoFactorController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\Commons\TestCase;

#[CoversClass(TwoFactorController::class)]
final class TwoFactorControllerTest extends TestCase
{
    #[Test]
    public function registration_reuses_the_same_secret_until_confirmed(): void
    {
        // Arrange
        $user = $this->signIn();

        // Act
        $page = $this->get(self::PAGE, ['X-Inertia' => 'true']);
        $again = $this->get(self::API.'/register', ['X-Inertia' => 'true']);

        // Assert
        $page->assertOk()->assertJsonPath('component', 'NovaTwoFactor.Register')->assertJsonPath('props.svg', true);
        $this->assertStringContainsString('<svg', $page->json('props.qr_url'));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $page->json('props.secret'));
        $this->assertSame($user->twoFa->google2fa_secret, $page->json('props.secret'));
        $again->assertJsonPath('props.secret', $page->json('props.secret'));
        $this->assertDatabaseCount('nova_twofa', 1);
    }

    #[Test]
    public function activation_returns_a_recovery_code_once_and_stores_only_its_hash(): void
    {
        // Arrange
        $user = $this->signIn();
        $page = $this->get(self::PAGE, ['X-Inertia' => 'true'])->assertOk();
        $payload = ['otp' => (new Google2FA)->getCurrentOtp($page->json('props.secret'))];

        // Act
        $result = $this->postJson(self::API.'/confirm', $payload);
        $retry = $this->postJson(self::API.'/confirm', $payload);

        // Assert
        $result->assertOk()->assertJsonPath('url', '/nova-two-factor/settings')
            ->assertJsonStructure(['message', 'recovery'])->assertHeader('Cache-Control', 'no-store, private');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}(-[A-Z0-9]{4}){3}$/', $result->json('recovery'));
        $this->assertTrue(Hash::check($result->json('recovery'), $user->refresh()->twoFa->recovery));
        $this->assertTrue($user->twoFaConfirmed());
        $this->assertTrue($user->twoFaEnabled());
        $retry->assertUnprocessable()->assertJsonMissingPath('recovery');
    }

    #[Test]
    public function online_qr_uses_the_identifier_when_email_is_missing(): void
    {
        // Arrange
        Config::set('nova-two-factor.use_offline_qr', false);
        Config::set('app.name', 'Nova & Co');
        $user = $this->signIn();
        $user->email = null;

        // Act
        $result = $this->get(self::PAGE, ['X-Inertia' => 'true']);

        // Assert
        $result->assertOk()->assertJsonPath('props.svg', false);
        $url = parse_url($result->json('props.qr_url'));
        $this->assertSame('api.qrserver.com', $url['host']);
        parse_str($url['query'], $query);
        $this->assertSame('500x500', $query['size']);
        $uri = parse_url($query['data']);
        parse_str($uri['query'], $params);
        $this->assertSame('otpauth', $uri['scheme']);
        $this->assertStringEndsWith(':'.$user->getKey(), urldecode($uri['path']));
        $this->assertSame('Nova & Co', $params['issuer']);
        $this->assertSame($result->json('props.secret'), $params['secret']);
    }

    #[Test]
    public function confirmed_users_see_settings_without_their_secret(): void
    {
        // Arrange
        $this->withTwoFactor(false);

        // Act
        $page = $this->get(self::PAGE, ['X-Inertia' => 'true']);

        // Assert
        $page->assertOk()->assertJsonPath('component', 'NovaTwoFactor.Settings')
            ->assertJsonPath('props.enabled', false)->assertJsonMissingPath('props.secret');
    }

    #[Test]
    public function malformed_and_incorrect_confirmation_codes_are_reported_and_do_not_activate(): void
    {
        // Arrange
        Event::fake([TwoFactorConfirmationFailed::class]);
        $user = $this->withTwoFactor(false, false);

        // Act
        $malformed = $this->postJson(self::API.'/confirm', ['otp' => 123]);
        $invalid = $this->postJson(self::API.'/confirm', ['otp' => 'invalid']);

        // Assert
        $malformed->assertUnprocessable()->assertJsonValidationErrors('otp');
        $invalid->assertUnprocessable()->assertJsonMissingPath('recovery');
        $this->assertFalse($user->refresh()->twoFaConfirmed());
        $this->assertNull($user->twoFa->recovery);
        Event::assertDispatchedTimes(TwoFactorConfirmationFailed::class, 2);
    }

    #[Test]
    public function confirmation_requires_an_existing_registration(): void
    {
        // Arrange
        $this->signIn();

        // Act
        $result = $this->postJson(self::API.'/confirm', ['otp' => '123456']);

        // Assert
        $result->assertUnprocessable()->assertJsonMissingPath('recovery');
        $this->assertDatabaseCount('nova_twofa', 0);
    }
}
