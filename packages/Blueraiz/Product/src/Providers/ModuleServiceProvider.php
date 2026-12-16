<?php

namespace Blueraiz\Product\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Product\Models\Product;
use Blueraiz\Product\Models\ProductInventory;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Product::class,
        ProductInventory::class,
    ];
}
