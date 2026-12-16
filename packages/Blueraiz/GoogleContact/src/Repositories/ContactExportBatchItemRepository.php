<?php

namespace Blueraiz\GoogleContact\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\GoogleContact\Contracts\ContactExportBatchItem;

class ContactExportBatchItemRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ContactExportBatchItem::class;
    }
}
