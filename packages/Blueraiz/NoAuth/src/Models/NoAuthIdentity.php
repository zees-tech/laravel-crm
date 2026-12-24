<?php

namespace Blueraiz\NoAuth\Models;

use Blueraiz\NoAuth\Contracts\NoAuthIdentity as NoAuthIdentityContract;
use Blueraiz\User\Models\UserProxy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoAuthIdentity extends Model implements NoAuthIdentityContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'noauth_identities';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'subject',
        'email',
        'last_login_at',
    ];

    /**
     * The attributes that are castable.
     *
     * @var array
     */
    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    /**
     * The CRM user this NoAuth account signs in as.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass());
    }
}
