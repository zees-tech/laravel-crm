<?php

namespace Blueraiz\Activity\Providers;

use Blueraiz\Activity\Models\Activity;
use Blueraiz\Activity\Models\File;
use Blueraiz\Activity\Models\Participant;
use Blueraiz\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Activity::class,
        File::class,
        Participant::class,
    ];
}
