<?php

namespace Blueraiz\NoAuth\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\NoAuth\Contracts\NoAuthIdentity;

class NoAuthIdentityRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return NoAuthIdentity::class;
    }
}
