<?php

namespace Blueraiz\Tenancy\Models;

use Blueraiz\Tenancy\Contracts\OwnerOrg as OwnerOrgContract;
use Blueraiz\User\Models\UserProxy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A business that uses the CRM: a Blueraiz client, the same organization as in NoAuth and the
 * other Blueraiz products. Not to be confused with the contact organizations in the
 * `organizations` table, which are that business's own customers.
 */
class OwnerOrg extends Model implements OwnerOrgContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'owner_orgs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'noauth_org_id',
        'status',
        'deactivated_reason',
    ];

    /**
     * Deactivated because the CRM was turned off for the organization in NoAuth.
     */
    public const DEACTIVATED_APP_DISABLED = 'app-disabled';

    /**
     * Deactivated because the organization was suspended in NoAuth.
     */
    public const DEACTIVATED_SUSPENDED = 'suspended';

    /**
     * Deactivated because the organization was deleted in NoAuth. Its CRM records are kept.
     */
    public const DEACTIVATED_DELETED = 'deleted';

    /**
     * The attributes that are castable.
     *
     * @var array
     */
    protected $casts = [
        'status' => 'boolean',
    ];

    /**
     * The CRM users who work for this organization.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(UserProxy::modelClass(), 'owner_org_users')->withTimestamps();
    }
}
