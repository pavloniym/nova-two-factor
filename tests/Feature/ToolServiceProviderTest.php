<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;
use Pavloniym\NovaTwoFactor\ToolServiceProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;

#[CoversClass(ToolServiceProvider::class)]
final class ToolServiceProviderTest extends TestCase
{
    #[Test]
    public function serving_nova_loads_translations_for_the_current_locale(): void
    {
        // Arrange
        $this->app->setLocale('ru');

        // Act
        event($this->app->make(ServingNova::class));

        // Assert
        $this->assertSame('Код восстановления', Nova::$translations['Recovery Code']);
    }

    #[Test]
    public function boot_keeps_existing_routes_when_the_route_cache_is_present(): void
    {
        // Arrange
        $original = $this->app->bootstrapPath();
        $path = sys_get_temp_dir().'/nova-two-factor-'.Str::uuid();
        $this->app->useBootstrapPath($path);
        $route = Route::getRoutes()->getByName('nova-two-factor.auth');
        try {
            File::ensureDirectoryExists($path.'/cache');
            $cachePath = $this->app->getCachedRoutesPath();
            $this->assertStringStartsWith($path.'/cache/', $cachePath);
            File::put($cachePath, '<?php return [];');
            $this->app->forgetInstance('routes.cached');
            $this->assertTrue($this->app->routesAreCached());

            // Act
            (new ToolServiceProvider($this->app))->boot();

            // Assert
            $this->assertSame($route, Route::getRoutes()->getByName('nova-two-factor.auth'));
        } finally {
            $this->app->useBootstrapPath($original);
            $this->app->forgetInstance('routes.cached');
            File::deleteDirectory($path);
        }
    }
}
