<?php

namespace Blueraiz\Tenancy\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Tenancy\Models\OwnerOrg;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        OwnerOrg::class,
    ];
}
