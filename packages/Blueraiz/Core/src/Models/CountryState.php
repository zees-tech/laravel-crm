<?php

namespace Blueraiz\Core\Models;

use Blueraiz\Core\Contracts\CountryState as CountryStateContract;
use Illuminate\Database\Eloquent\Model;

class CountryState extends Model implements CountryStateContract
{
    public $timestamps = false;
}
