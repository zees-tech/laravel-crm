<?php

namespace Blueraiz\DataTransfer\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\DataTransfer\Models\Import;
use Blueraiz\DataTransfer\Models\ImportBatch;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Define models to map with repository interfaces.
     *
     * @var array
     */
    protected $models = [
        Import::class,
        ImportBatch::class,
    ];
}
