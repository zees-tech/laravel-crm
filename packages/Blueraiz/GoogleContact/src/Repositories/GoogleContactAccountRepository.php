<?php

namespace Blueraiz\GoogleContact\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\GoogleContact\Contracts\GoogleContactAccount;

class GoogleContactAccountRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return GoogleContactAccount::class;
    }
}
