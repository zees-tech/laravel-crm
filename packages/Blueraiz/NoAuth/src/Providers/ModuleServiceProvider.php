<?php

namespace Blueraiz\NoAuth\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\NoAuth\Models\NoAuthIdentity;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        NoAuthIdentity::class,
    ];
}
