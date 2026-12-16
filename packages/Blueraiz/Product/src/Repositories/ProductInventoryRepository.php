<?php

namespace Blueraiz\Product\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class ProductInventoryRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\Product\Contracts\ProductInventory';
    }
}
