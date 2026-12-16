<?php

namespace Blueraiz\Admin\Providers;

use Blueraiz\Admin\Models\Notification;
use Blueraiz\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Notification::class,
    ];
}
