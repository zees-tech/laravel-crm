<?php

namespace Blueraiz\Marketing\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\Marketing\Contracts\Campaign;

class CampaignRepository extends Repository
{
    /**
     * Specify Model class name.
     */
    public function model(): string
    {
        return Campaign::class;
    }
}
