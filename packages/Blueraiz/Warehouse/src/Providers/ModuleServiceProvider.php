<?php

namespace Blueraiz\Warehouse\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Warehouse\Models\Location;
use Blueraiz\Warehouse\Models\Warehouse;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Location::class,
        Warehouse::class,
    ];
}
