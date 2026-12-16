<?php

use Blueraiz\Admin\Providers\ModuleServiceProvider as AdminModuleServiceProvider;
use Blueraiz\Attribute\Providers\ModuleServiceProvider as AttributeModuleServiceProvider;
use Blueraiz\Automation\Providers\ModuleServiceProvider as AutomationModuleServiceProvider;
use Blueraiz\Contact\Providers\ModuleServiceProvider as ContactModuleServiceProvider;
use Blueraiz\Core\Providers\ModuleServiceProvider as CoreModuleServiceProvider;
use Blueraiz\DataGrid\Providers\ModuleServiceProvider as DataGridModuleServiceProvider;
use Blueraiz\DataTransfer\Providers\ModuleServiceProvider as DataTransferModuleServiceProvider;
use Blueraiz\Email\Providers\ModuleServiceProvider as EmailModuleServiceProvider;
use Blueraiz\EmailTemplate\Providers\ModuleServiceProvider as EmailTemplateModuleServiceProvider;
use Blueraiz\Lead\Providers\ModuleServiceProvider as LeadModuleServiceProvider;
use Blueraiz\Product\Providers\ModuleServiceProvider as ProductModuleServiceProvider;
use Blueraiz\Quote\Providers\ModuleServiceProvider as QuoteModuleServiceProvider;
use Blueraiz\Tag\Providers\ModuleServiceProvider as TagModuleServiceProvider;
use Blueraiz\User\Providers\ModuleServiceProvider as UserModuleServiceProvider;
use Blueraiz\Warehouse\Providers\ModuleServiceProvider as WarehouseModuleServiceProvider;
use Blueraiz\WebForm\Providers\ModuleServiceProvider as WebFormModuleServiceProvider;

return [
    'modules' => [
        DataTransferModuleServiceProvider::class,
        AdminModuleServiceProvider::class,
        AttributeModuleServiceProvider::class,
        AutomationModuleServiceProvider::class,
        ContactModuleServiceProvider::class,
        CoreModuleServiceProvider::class,
        DataGridModuleServiceProvider::class,
        EmailTemplateModuleServiceProvider::class,
        EmailModuleServiceProvider::class,
        LeadModuleServiceProvider::class,
        ProductModuleServiceProvider::class,
        QuoteModuleServiceProvider::class,
        TagModuleServiceProvider::class,
        UserModuleServiceProvider::class,
        WarehouseModuleServiceProvider::class,
        WebFormModuleServiceProvider::class,
        DataTransferModuleServiceProvider::class,
    ],

    'register_route_models' => true,
];
