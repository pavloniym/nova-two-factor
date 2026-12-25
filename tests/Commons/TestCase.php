<?php

declare(strict_types=1);

namespace Tests\Commons;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Nova\Nova;
use Orchestra\Testbench\TestCase as Testbench;
use Pavloniym\NovaTwoFactor\NovaTwoFactor;
use Pavloniym\NovaTwoFactor\ToolServiceProvider;
use PragmaRX\Google2FA\Google2FA;
use PragmaRX\Google2FALaravel\ServiceProvider as Google2FAServiceProvider;
use Tests\Fixtures\User;

abstract class TestCase extends Testbench
{
    protected const API = '/nova-vendor/nova-two-factor';

    protected const PAGE = '/nova/nova-two-factor';

    protected function getPackageProviders($app): array
    {
        return [InertiaServiceProvider::class, Google2FAServiceProvider::class, ToolServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Nova' => Nova::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'auth.providers.users.model' => User::class,
            'database.default' => 'testing',
            'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'hashing.bcrypt.rounds' => 4,
            'nova.guard' => 'web',
            'nova.path' => '/nova',
            'nova-two-factor.connection_name' => 'testing',
            'nova-two-factor.user_model' => User::class,
            'nova-two-factor.enabled' => true,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMix();
        Nova::$tools = [new NovaTwoFactor];
        Route::middlewareGroup('nova', ['web']);
        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password');
            $table->timestamps();
        });
        require_once __DIR__.'/../../database/migrations/2018_12_31_095425_create_nova_twofa_table.php';
        (new \CreateNovaTwoFaTable)->up();
    }

    protected function tearDown(): void
    {
        Nova::$tools = Nova::$scripts = Nova::$styles = Nova::$translations = [];
        parent::tearDown();
    }

    protected function signIn(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        return $user;
    }

    protected function withTwoFactor(bool $enabled = true, bool $confirmed = true): User
    {
        $user = $this->signIn();
        $factor = $user->twoFa()->make(['google2fa_secret' => (new Google2FA)->generateSecretKey()]);
        $factor->confirmed = $confirmed;
        $factor->google2fa_enable = $enabled;
        $factor->save();

        return $user->load('twoFa');
    }

    protected function otp(User $user): string
    {
        return (new Google2FA)->getCurrentOtp($user->twoFa->google2fa_secret);
    }
}
