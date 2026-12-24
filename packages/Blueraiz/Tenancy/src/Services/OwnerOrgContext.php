<?php

namespace Blueraiz\Tenancy\Services;

use Blueraiz\Tenancy\Contracts\OwnerOrg;

/**
 * The organization the current request, job or command works for. Records of org-owned models
 * are read and written for this organization only.
 */
class OwnerOrgContext
{
    /**
     * Session key of the organization the signed-in user works in.
     */
    public const SESSION_KEY = 'tenancy.owner_org_id';

    protected ?OwnerOrg $ownerOrg = null;

    public function get(): ?OwnerOrg
    {
        return $this->ownerOrg;
    }

    public function id(): ?int
    {
        return $this->ownerOrg?->getKey();
    }

    public function set(?OwnerOrg $ownerOrg): void
    {
        $this->ownerOrg = $ownerOrg;
    }

    /**
     * Run the callback for the organization, then go back to the one before.
     */
    public function runAs(OwnerOrg $ownerOrg, callable $callback): mixed
    {
        $previous = $this->ownerOrg;

        $this->ownerOrg = $ownerOrg;

        try {
            return $callback($ownerOrg);
        } finally {
            $this->ownerOrg = $previous;
        }
    }
}
