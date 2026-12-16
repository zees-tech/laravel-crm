<?php

namespace Blueraiz\DataTransfer\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\DataTransfer\Contracts\Import;

class ImportRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Import::class;
    }
}
