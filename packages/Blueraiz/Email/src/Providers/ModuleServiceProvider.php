<?php

namespace Blueraiz\Email\Providers;

use Blueraiz\Core\Providers\BaseModuleServiceProvider;
use Blueraiz\Email\Models\Attachment;
use Blueraiz\Email\Models\Email;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Email::class,
        Attachment::class,
    ];
}
