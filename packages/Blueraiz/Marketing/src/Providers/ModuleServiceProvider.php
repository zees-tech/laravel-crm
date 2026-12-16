<?php

namespace Blueraiz\Marketing\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Marketing\Models\Campaign;
use Blueraiz\Marketing\Models\Event;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Define the module's array.
     *
     * @var array
     */
    protected $models = [
        Event::class,
        Campaign::class,
    ];
}
