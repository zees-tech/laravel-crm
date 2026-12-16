<?php

namespace Blueraiz\GoogleContact\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\GoogleContact\Models\ContactExportBatch;
use Blueraiz\GoogleContact\Models\ContactExportBatchItem;
use Blueraiz\GoogleContact\Models\GoogleContactAccount;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        GoogleContactAccount::class,
        ContactExportBatch::class,
        ContactExportBatchItem::class,
    ];
}
