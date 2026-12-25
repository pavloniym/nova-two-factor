<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Pavloniym\NovaTwoFactor\ToolServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

// This integration suite also exercises the standalone config and route files.
final class PackageRoutesTest extends TestCase
{
    #[Test]
    public function boot_registers_the_tool_routes_and_publication_groups(): void
    {
        // Arrange
        $provider = ToolServiceProvider::class;

        // Act
        $config = $provider::pathsToPublish($provider, 'nova-two-factor.config');

        // Assert
        $this->assertSame([config_path('nova-two-factor.php')], array_values($config));
        $this->assertNotEmpty($provider::pathsToPublish($provider, 'migrations'));
        $this->assertNotEmpty($provider::pathsToPublish($provider, 'translations'));
        $this->assertSame(self::API.'/recover', route('nova-two-factor.recover', [], false));
        $this->assertSame(self::API.'/authenticate', route('nova-two-factor.auth', [], false));
        $this->assertSame(self::API.'/auth-otp', route('nova-two-factor.auth-form', [], false));
        $this->assertSame(5, config('nova-two-factor.reauthorize_timeout'));
        $this->assertTrue(config('nova-two-factor.enable_max_attempts'));
        $this->assertSame(3, config('nova-two-factor.max_attempts_per_minute'));
    }
}
