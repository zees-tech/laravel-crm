<?php

namespace Blueraiz\DataGrid\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\DataGrid\Contracts\SavedFilter;

class SavedFilterRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return SavedFilter::class;
    }
}
