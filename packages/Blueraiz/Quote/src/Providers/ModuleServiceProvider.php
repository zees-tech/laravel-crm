<?php

namespace Blueraiz\Quote\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Quote\Models\Quote;
use Blueraiz\Quote\Models\QuoteItem;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Quote::class,
        QuoteItem::class,
    ];
}
