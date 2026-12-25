<?php

use App\Providers\AppServiceProvider;
use Barryvdh\DomPDF\ServiceProvider;
use Blueraiz\Activity\Providers\ActivityServiceProvider;
use Blueraiz\Admin\Providers\AdminServiceProvider;
use Blueraiz\Attribute\Providers\AttributeServiceProvider;
use Blueraiz\Automation\Providers\WorkflowServiceProvider;
use Blueraiz\Contact\Providers\ContactServiceProvider;
use Blueraiz\Core\Providers\CoreServiceProvider;
use Blueraiz\DataGrid\Providers\DataGridServiceProvider;
use Blueraiz\DataTransfer\Providers\DataTransferServiceProvider;
use Blueraiz\Email\Providers\EmailServiceProvider;
use Blueraiz\EmailTemplate\Providers\EmailTemplateServiceProvider;
use Blueraiz\GoogleContact\Providers\GoogleContactServiceProvider;
use Blueraiz\Hub\Providers\HubServiceProvider;
use Blueraiz\Installer\Providers\InstallerServiceProvider;
use Blueraiz\Lead\Providers\LeadServiceProvider;
use Blueraiz\Marketing\Providers\MarketingServiceProvider;
use Blueraiz\NoAuth\Providers\NoAuthServiceProvider;
use Blueraiz\Product\Providers\ProductServiceProvider;
use Blueraiz\Quote\Providers\QuoteServiceProvider;
use Blueraiz\Tag\Providers\TagServiceProvider;
use Blueraiz\Tenancy\Providers\TenancyServiceProvider;
use Blueraiz\User\Providers\UserServiceProvider;
use Blueraiz\Warehouse\Providers\WarehouseServiceProvider;
use Blueraiz\WebForm\Providers\WebFormServiceProvider;
use Konekt\Concord\ConcordServiceProvider;
use Prettus\Repository\Providers\RepositoryServiceProvider;

return [
    /*
     * Package Service Providers...
     */
    ServiceProvider::class,
    ConcordServiceProvider::class,
    RepositoryServiceProvider::class,

    /*
     * Application Service Providers...
     */
    AppServiceProvider::class,

    /*
     * Blueraiz Service Providers...
     */
    ActivityServiceProvider::class,
    AdminServiceProvider::class,
    AttributeServiceProvider::class,
    WorkflowServiceProvider::class,
    ContactServiceProvider::class,
    CoreServiceProvider::class,
    DataGridServiceProvider::class,
    DataTransferServiceProvider::class,
    EmailTemplateServiceProvider::class,
    EmailServiceProvider::class,
    GoogleContactServiceProvider::class,
    HubServiceProvider::class,
    MarketingServiceProvider::class,
    NoAuthServiceProvider::class,
    InstallerServiceProvider::class,
    LeadServiceProvider::class,
    ProductServiceProvider::class,
    QuoteServiceProvider::class,
    TagServiceProvider::class,
    TenancyServiceProvider::class,
    UserServiceProvider::class,
    WarehouseServiceProvider::class,
    WebFormServiceProvider::class,
];
