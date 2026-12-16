<?php

namespace Blueraiz\Automation\Repositories;

use Blueraiz\Automation\Contracts\Workflow;
use Blueraiz\Core\Eloquent\Repository;

class WorkflowRepository extends Repository
{
    /**
     * Specify Model class name.
     */
    public function model(): string
    {
        return Workflow::class;
    }
}
