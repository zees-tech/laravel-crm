<?php

namespace Blueraiz\Core\Providers;

use Blueraiz\Core\Models\CoreConfig;
use Blueraiz\Core\Models\Country;
use Blueraiz\Core\Models\CountryState;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        CoreConfig::class,
        Country::class,
        CountryState::class,
    ];
}
