<?php

namespace Blueraiz\DataTransfer\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\DataTransfer\Contracts\ImportBatch;

class ImportBatchRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ImportBatch::class;
    }
}
