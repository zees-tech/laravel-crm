<?php

namespace Blueraiz\Tag\Models;

use Blueraiz\Tag\Contracts\Tag as TagContract;
use Blueraiz\User\Models\UserProxy;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model implements TagContract
{
    protected $table = 'tags';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'color',
        'user_id',
    ];

    /**
     * Get the user that owns the tag.
     */
    public function user()
    {
        return $this->belongsTo(UserProxy::modelClass());
    }
}
