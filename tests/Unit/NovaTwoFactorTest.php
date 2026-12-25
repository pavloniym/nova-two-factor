<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\Config;
use Laravel\Nova\Nova;
use Pavloniym\NovaTwoFactor\NovaTwoFactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(NovaTwoFactor::class)]
final class NovaTwoFactorTest extends TestCase
{
    #[Test]
    public function the_tool_registers_the_compiled_assets(): void
    {
        // Arrange
        $tool = new NovaTwoFactor;

        // Act
        $tool->boot();

        // Assert
        $this->assertSame('nova-two-factor', Nova::$scripts[0]->name());
        $this->assertSame('nova-two-factor', Nova::$styles[0]->name());
        $this->assertFileExists(Nova::$scripts[0]->path());
        $this->assertFileExists(Nova::$styles[0]->path());
    }

    #[Test]
    public function the_menu_item_honours_the_sidebar_configuration(): void
    {
        // Arrange
        $tool = new NovaTwoFactor;
        Config::set('nova-two-factor.menu_text', 'Security');

        // Act
        $menu = $tool->menu(request());
        Config::set('nova-two-factor.showin_sidebar', false);

        // Assert
        $this->assertSame('Security', $menu->name);
        $this->assertSame('/nova-two-factor', $menu->path);
        $this->assertNull($tool->menu(request()));
    }

    #[Test]
    public function the_initial_prompt_is_due_only_on_configured_paths(): void
    {
        // Arrange
        $this->freezeTime();
        Config::set('nova-two-factor.reauthorize_urls', ['settings/*']);

        // Act
        $due = NovaTwoFactor::promptEnabled(\Illuminate\Http\Request::create('/nova/settings/profile'));
        $outside = NovaTwoFactor::promptEnabled(\Illuminate\Http\Request::create('/settings/profile'));

        // Assert
        $this->assertTrue($due);
        $this->assertFalse($outside);
        $this->assertFalse(session()->has('2fa.prompt_at'));
    }
}
