<?php

declare(strict_types=1);

namespace Tests\Unit;

use Exception;
use Illuminate\Http\Request;
use Pavloniym\NovaTwoFactor\TwoFaAuthenticator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFaAuthenticator::class)]
final class TwoFaAuthenticatorTest extends TestCase
{
    private function authenticator(mixed $otp): TwoFaAuthenticator
    {
        $request = Request::create('/nova', 'POST', ['one_time_password' => $otp]);
        $request->setLaravelSession(session()->driver());

        return app(TwoFaAuthenticator::class)->boot($request);
    }

    #[Test]
    public function grouped_codes_use_the_authenticated_users_secret_and_start_a_session(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        $otp = implode(" \u{00a0}", str_split($this->otp($user), 3));

        // Act
        $valid = $this->authenticator($otp)->isValidOtp();

        // Assert
        $this->assertTrue($valid);
        $this->assertTrue($this->authenticator(null)->isAuthenticated());
        $this->assertFalse($this->authenticator(null)->isValidOtp());
    }

    /** @return array<string,array{mixed}> */
    public static function invalidCodes(): array
    {
        return ['missing' => [null], 'array' => [['123456']], 'integer' => [123456], 'spaces' => ['  '], 'short' => ['123']];
    }

    #[Test]
    #[DataProvider('invalidCodes')]
    public function it_rejects_malformed_codes(mixed $input): void
    {
        // Arrange
        $this->withTwoFactor();

        // Act
        $valid = $this->authenticator($input)->isValidOtp();

        // Assert
        $this->assertFalse($valid);
        $this->assertFalse($this->authenticator(null)->isAuthenticated());
    }

    #[Test]
    public function it_refuses_to_verify_without_a_secret(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        $user->twoFa->google2fa_secret = null;

        // Act & Assert
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Secret key cannot be empty.');
        $this->authenticator('123456')->isValidOtp();
    }
}
