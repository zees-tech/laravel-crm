<?php

namespace Blueraiz\Activity\Repositories;

use Blueraiz\Activity\Contracts\File;
use Blueraiz\Core\Eloquent\Repository;

class FileRepository extends Repository
{
    /**
     * Specify model class name.
     *
     * @return mixed
     */
    public function model()
    {
        return File::class;
    }
}
