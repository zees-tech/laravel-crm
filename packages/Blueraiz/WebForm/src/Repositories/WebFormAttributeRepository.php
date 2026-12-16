<?php

namespace Blueraiz\WebForm\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class WebFormAttributeRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\WebForm\Contracts\WebFormAttribute';
    }
}
