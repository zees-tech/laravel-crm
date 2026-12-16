<?php

namespace Blueraiz\WebForm\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\WebForm\Models\WebForm;
use Blueraiz\WebForm\Models\WebFormAttribute;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        WebForm::class,
        WebFormAttribute::class,
    ];
}
