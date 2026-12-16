<?php

namespace Blueraiz\Automation\Repositories;

use Blueraiz\Automation\Contracts\Webhook;
use Blueraiz\Core\Eloquent\Repository;

class WebhookRepository extends Repository
{
    /**
     * Specify Model class name.
     */
    public function model(): string
    {
        return Webhook::class;
    }
}
