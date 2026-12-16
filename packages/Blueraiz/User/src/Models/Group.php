<?php

namespace Blueraiz\User\Models;

use Blueraiz\User\Contracts\Group as GroupContract;
use Illuminate\Database\Eloquent\Model;

class Group extends Model implements GroupContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * The users that belong to the group.
     */
    public function users()
    {
        return $this->belongsToMany(UserProxy::modelClass(), 'user_groups');
    }
}
