<?php

namespace Blueraiz\DataGrid\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\DataGrid\Models\SavedFilter;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        SavedFilter::class,
    ];
}
