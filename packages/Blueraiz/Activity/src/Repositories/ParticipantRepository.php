<?php

namespace Blueraiz\Activity\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class ParticipantRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\Activity\Contracts\Participant';
    }
}
