<?php

namespace Blueraiz\Core\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Prettus\Repository\Traits\CacheableRepository;

class CountryStateRepository extends Repository
{
    use CacheableRepository;

    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\Core\Contracts\CountryState';
    }
}
