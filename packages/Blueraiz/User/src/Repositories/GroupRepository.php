<?php

namespace Blueraiz\User\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class GroupRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\User\Contracts\Group';
    }
}
