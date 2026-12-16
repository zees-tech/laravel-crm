<?php

namespace Blueraiz\Automation\Providers;

use Blueraiz\Automation\Models\Webhook;
use Blueraiz\Automation\Models\Workflow;
use Blueraiz\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Define the modals to map with this module.
     *
     * @var array
     */
    protected $models = [
        Workflow::class,
        Webhook::class,
    ];
}
