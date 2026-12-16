<?php

namespace Blueraiz\Attribute\Providers;

use Blueraiz\Attribute\Models\Attribute;
use Blueraiz\Attribute\Models\AttributeOption;
use Blueraiz\Attribute\Models\AttributeValue;
use Blueraiz\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * @var array{
     *  0: class-string<Attribute>,
     *  1: class-string<AttributeOption>,
     *  2: class-string<AttributeValue>
     * }
     */
    protected $models = [
        Attribute::class,
        AttributeOption::class,
        AttributeValue::class,
    ];
}
