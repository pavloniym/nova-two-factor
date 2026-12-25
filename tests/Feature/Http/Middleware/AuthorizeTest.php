<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use Laravel\Nova\Nova;
use Pavloniym\NovaTwoFactor\Http\Middleware\Authorize;
use Pavloniym\NovaTwoFactor\NovaTwoFactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(Authorize::class)]
final class AuthorizeTest extends TestCase
{
    #[Test]
    public function guests_are_sent_to_the_nova_login(): void
    {
        // Arrange
        $endpoint = self::API.'/confirm';

        // Act
        $response = $this->postJson($endpoint);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('redirect', '/nova/login');
    }

    #[Test]
    public function the_tool_must_be_registered_and_visible_to_the_user(): void
    {
        // Arrange
        $user = $this->signIn();
        Nova::$tools = [];

        // Act
        $absent = $this->getJson(self::PAGE.'/settings');
        Nova::tools([(new NovaTwoFactor)->canSee(fn () => false)]);
        $denied = $this->getJson(self::PAGE.'/settings');
        Nova::$tools = [(new NovaTwoFactor)->canSee(fn ($request) => $request->user()->is($user))];
        $allowed = $this->get(self::PAGE.'/settings', ['X-Inertia' => 'true']);

        // Assert
        $absent->assertForbidden();
        $denied->assertForbidden();
        $allowed->assertOk()->assertJsonPath('props.enabled', false);
    }
}
