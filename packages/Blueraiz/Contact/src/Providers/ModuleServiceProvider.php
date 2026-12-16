<?php

namespace Blueraiz\Contact\Providers;

use Blueraiz\Contact\Models\Organization;
use Blueraiz\Contact\Models\Person;
use Blueraiz\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Person::class,
        Organization::class,
    ];
}
