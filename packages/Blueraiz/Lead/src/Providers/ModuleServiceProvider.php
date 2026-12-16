<?php

namespace Blueraiz\Lead\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Lead\Models\Lead;
use Blueraiz\Lead\Models\Pipeline;
use Blueraiz\Lead\Models\Product;
use Blueraiz\Lead\Models\Source;
use Blueraiz\Lead\Models\Stage;
use Blueraiz\Lead\Models\Type;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Lead::class,
        Pipeline::class,
        Product::class,
        Source::class,
        Stage::class,
        Type::class,
    ];
}
