<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use Illuminate\Auth\GenericUser;
use Pavloniym\NovaTwoFactor\Events\TwoFactorAuthenticated;
use Pavloniym\NovaTwoFactor\Events\TwoFactorEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFactorEvent::class)]
final class TwoFactorEventTest extends TestCase
{
    #[Test]
    public function events_strip_the_factor_relation_without_mutating_the_signed_in_user(): void
    {
        // Arrange
        $user = $this->withTwoFactor();

        // Act
        $event = new TwoFactorAuthenticated($user);

        // Assert
        $this->assertTrue($event->user->is($user));
        $this->assertSame([], $event->user->getRelations());
        $this->assertTrue($user->relationLoaded('twoFa'));
        $this->assertStringNotContainsString($user->twoFa->google2fa_secret, serialize($event));
    }

    #[Test]
    public function events_accept_non_eloquent_authenticatables(): void
    {
        // Arrange
        $user = new GenericUser(['id' => 42]);

        // Act
        $event = new TwoFactorAuthenticated($user);

        // Assert
        $this->assertSame($user, $event->user);
    }
}
