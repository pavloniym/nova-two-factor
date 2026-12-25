<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Pavloniym\NovaTwoFactor\Http\Middleware\TwoFa;
use Pavloniym\NovaTwoFactor\NovaTwoFactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(TwoFa::class)]
#[CoversClass(NovaTwoFactor::class)]
final class TwoFaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware(['web', TwoFa::class])->get('/nova/secure', fn () => 'protected');
    }

    #[Test]
    public function the_challenge_is_skipped_when_protection_is_absent_or_disabled(): void
    {
        // Arrange
        $this->signIn();

        // Act
        $absent = $this->get('/nova/secure');
        $this->withTwoFactor(false);
        $disabled = $this->get('/nova/secure');

        // Assert
        $absent->assertContent('protected');
        $disabled->assertContent('protected');
    }

    #[Test]
    public function configured_exceptions_and_the_global_switch_bypass_the_challenge(): void
    {
        // Arrange
        $this->withTwoFactor();
        Config::set('nova-two-factor.except_routes', ['nova/secure']);

        // Act
        $excluded = $this->get('/nova/secure');
        Config::set('nova-two-factor.except_routes', []);
        Config::set('nova-two-factor.enabled', false);
        $disabled = $this->get('/nova/secure');

        // Assert
        $excluded->assertContent('protected');
        $disabled->assertContent('protected');
    }

    #[Test]
    public function protected_routes_require_a_successful_challenge(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        Route::middlewareGroup('nova', ['web', TwoFa::class]);

        // Act
        $challenge = $this->get('/nova/secure');
        $unverified = $this->get('/nova/secure?one_time_password='.$this->otp($user));
        $login = $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)]);
        $after = $this->get('/nova/secure');

        // Assert
        $challenge->assertOk()->assertSee('name="one_time_password"', false)->assertDontSee('protected');
        $unverified->assertViewIs('nova-two-factor::sign-in');
        $login->assertRedirect('/nova');
        $after->assertContent('protected');
    }

    #[Test]
    public function matching_urls_prompt_again_after_the_timeout(): void
    {
        // Arrange
        $user = $this->withTwoFactor();
        Config::set('nova-two-factor.reauthorize_urls', ['sec*']);
        $this->freezeTime();
        $this->post(self::API.'/authenticate', ['one_time_password' => $this->otp($user)])->assertRedirect();

        // Act
        NovaTwoFactor::setLastPromptTime();
        $this->travel(4)->minutes();
        $before = $this->get('/nova/secure');
        $this->travel(1)->minute();
        $expired = $this->get('/nova/secure', ['X-Inertia' => 'true']);

        // Assert
        $before->assertContent('protected');
        $expired->assertOk()->assertJsonPath('component', 'NovaTwoFactor.Prompt')
            ->assertJsonPath('props.referer', url('/nova/secure'));
    }
}
