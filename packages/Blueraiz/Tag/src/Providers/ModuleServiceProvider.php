<?php

namespace Blueraiz\Tag\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Tag\Models\Tag;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Tag::class,
    ];
}
