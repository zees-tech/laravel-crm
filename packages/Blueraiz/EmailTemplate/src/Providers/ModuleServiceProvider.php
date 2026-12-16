<?php

namespace Blueraiz\EmailTemplate\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\EmailTemplate\Models\EmailTemplate;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        EmailTemplate::class,
    ];
}
