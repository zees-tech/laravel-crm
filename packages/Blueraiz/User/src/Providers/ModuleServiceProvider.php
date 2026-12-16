<?php

namespace Blueraiz\User\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\User\Models\Group;
use Blueraiz\User\Models\Role;
use Blueraiz\User\Models\User;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Group::class,
        Role::class,
        User::class,
    ];
}
