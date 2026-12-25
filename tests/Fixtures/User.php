<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Pavloniym\NovaTwoFactor\ProtectWith2FA;

final class User extends Authenticatable
{
    use HasFactory;
    use ProtectWith2FA;

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
