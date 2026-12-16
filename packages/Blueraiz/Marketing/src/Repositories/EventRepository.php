<?php

namespace Blueraiz\Marketing\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\Marketing\Contracts\Event;

class EventRepository extends Repository
{
    /**
     * Specify Model class name.
     */
    public function model(): string
    {
        return Event::class;
    }
}
