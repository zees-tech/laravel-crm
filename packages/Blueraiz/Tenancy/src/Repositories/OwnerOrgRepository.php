<?php

namespace Blueraiz\Tenancy\Repositories;

use Blueraiz\Core\Eloquent\Repository;
use Blueraiz\Tenancy\Contracts\OwnerOrg;
use Illuminate\Support\Collection;

class OwnerOrgRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return OwnerOrg::class;
    }

    /**
     * The active organizations the user belongs to, oldest first.
     */
    public function activeForUser(int $userId): Collection
    {
        return $this->model->newQuery()
            ->where('status', 1)
            ->whereHas('users', fn ($query) => $query->where('users.id', $userId))
            ->orderBy('id')
            ->get();
    }

    /**
     * The organization, if the CRM has only one.
     */
    public function onlyOne()
    {
        $ownerOrgs = $this->model->newQuery()->limit(2)->get();

        return $ownerOrgs->count() === 1 ? $ownerOrgs->first() : null;
    }

    /**
     * The organization, if it is active and the user belongs to it.
     */
    public function findActiveForUser(int $ownerOrgId, int $userId)
    {
        return $this->model->newQuery()
            ->whereKey($ownerOrgId)
            ->where('status', 1)
            ->whereHas('users', fn ($query) => $query->where('users.id', $userId))
            ->first();
    }
}
