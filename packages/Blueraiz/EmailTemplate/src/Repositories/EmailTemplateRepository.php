<?php

namespace Blueraiz\EmailTemplate\Repositories;

use Blueraiz\Core\Eloquent\Repository;

class EmailTemplateRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Blueraiz\EmailTemplate\Contracts\EmailTemplate';
    }
}
