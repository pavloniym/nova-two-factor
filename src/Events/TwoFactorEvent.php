<?php

namespace Pavloniym\NovaTwoFactor\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;

abstract class TwoFactorEvent
{
    use SerializesModels;

    public Authenticatable $user;

    public function __construct(Authenticatable $user)
    {
        // The loaded twoFa relation contains the secret and the recovery code hash.
        $this->user = $user instanceof Model ? $user->withoutRelations() : $user;
    }
}
