<?php

namespace Blueraiz\Lead\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class StageRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\Lead\Contracts\Stage';
    }
}
