<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Pavloniym\NovaTwoFactor\Models\TwoFa;
use Pavloniym\NovaTwoFactor\ProtectWith2FA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFa::class)]
#[CoversTrait(ProtectWith2FA::class)]
final class TwoFaTest extends TestCase
{
    #[Test]
    public function it_uses_the_configured_user_and_preserves_unencrypted_secrets_by_default(): void
    {
        // Arrange
        $user = $this->withTwoFactor(false);
        $factor = $user->twoFa;

        // Act
        $owner = $factor->user;

        // Assert
        $this->assertTrue($owner->is($user));
        $this->assertTrue($owner->twoFaConfirmed());
        $this->assertFalse($owner->twoFaEnabled());
        $this->assertSame($factor->getRawOriginal('google2fa_secret'), $factor->google2fa_secret);
        $this->assertSame('testing', $factor->getConnectionName());
    }

    #[Test]
    public function encrypted_secrets_round_trip_and_null_remains_null(): void
    {
        // Arrange
        Config::set('nova-two-factor.encrypt_google2fa_secrets', true);
        Config::set('nova-two-factor.connection_name', null);
        $user = $this->signIn();

        // Act
        $factor = $user->twoFa()->create(['google2fa_secret' => 'demo'])->refresh();
        $stored = $factor->getRawOriginal('google2fa_secret');

        // Assert
        $this->assertSame(config('database.default'), $factor->getConnectionName());
        $this->assertSame('demo', Crypt::decrypt($stored));
        $this->assertSame('demo', $factor->google2fa_secret);
        $factor->update(['google2fa_secret' => null]);
        $this->assertNull($factor->refresh()->google2fa_secret);
        $this->assertNull($factor->getRawOriginal('google2fa_secret'));
    }
}
