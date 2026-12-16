<?php

namespace Blueraiz\Attribute\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class AttributeOptionRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\Attribute\Contracts\AttributeOption';
    }
}
