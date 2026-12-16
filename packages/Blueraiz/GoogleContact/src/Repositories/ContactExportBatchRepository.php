<?php

namespace Blueraiz\GoogleContact\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\GoogleContact\Contracts\ContactExportBatch;

class ContactExportBatchRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ContactExportBatch::class;
    }
}
