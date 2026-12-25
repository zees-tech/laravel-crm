<?php

namespace Blueraiz\Tenancy\Listeners;

use Blueraiz\NoAuth\Models\NoAuthIdentityProxy;
use Blueraiz\Tenancy\Models\OwnerOrg;
use Blueraiz\Tenancy\Repositories\OwnerOrgRepository;
use Blueraiz\User\Models\UserProxy;
use Illuminate\Support\Str;

/**
 * Keeps the CRM's organizations in step with NoAuth, from the organization events NoAuth publishes
 * through the Integrati hub:
 *
 * - The CRM turned on for an organization in NoAuth opens a CRM organization for it; turned off,
 *   closes it.
 * - An organization renamed, suspended, reactivated or deleted in NoAuth is renamed, closed or
 *   opened here. Deleting closes it and keeps its records.
 * - Someone who joins or leaves the organization in NoAuth joins or leaves it here, if they have a
 *   CRM account. Accounts are made at sign-in, not here.
 *
 * Events for organizations the CRM does not serve are ignored, apart from turning the CRM on.
 */
class NoAuthOrganizationEvents
{
    public function __construct(protected OwnerOrgRepository $ownerOrgRepository) {}

    public function handle(array $event): void
    {
        $type = $event['type'] ?? '';

        if (! preg_match('/^blueraiz\.noauth\.([a-z_]+\.[a-z_]+)\.v1$/', $type, $match)) {
            return;
        }

        $data = is_array($event['data'] ?? null) ? $event['data'] : [];

        $noauthOrgId = $data['organizationId'] ?? null;

        if (! is_string($noauthOrgId) || $noauthOrgId === '') {
            return;
        }

        $ownerOrg = $this->ownerOrgRepository->findOneByField('noauth_org_id', $noauthOrgId);

        match ($match[1]) {
            'app.enabled' => $this->isCrm($data) && $this->appEnabled($ownerOrg, $noauthOrgId, $data),
            'app.disabled' => $this->isCrm($data) && $this->close($ownerOrg, OwnerOrg::DEACTIVATED_APP_DISABLED),
            'organization.updated' => $this->rename($ownerOrg, $data),
            'organization.suspended' => $this->close($ownerOrg, OwnerOrg::DEACTIVATED_SUSPENDED),
            'organization.reactivated' => $this->reopen($ownerOrg, OwnerOrg::DEACTIVATED_SUSPENDED),
            'organization.deleted' => $this->close($ownerOrg, OwnerOrg::DEACTIVATED_DELETED),
            'member.added', 'member.role_changed' => $this->join($ownerOrg, $data['member'] ?? null),
            'member.removed' => $this->leave($ownerOrg, $data['member'] ?? null),
            default => null,
        };
    }

    protected function isCrm(array $data): bool
    {
        return ($data['app'] ?? null) === config('integrati.app_key', 'crm');
    }

    protected function appEnabled(?OwnerOrg $ownerOrg, string $noauthOrgId, array $data): bool
    {
        $name = $data['organization']['name'] ?? null;

        if (! $ownerOrg) {
            $this->ownerOrgRepository->create([
                'name' => is_string($name) && trim($name) !== '' ? trim($name) : $noauthOrgId,
                'noauth_org_id' => $noauthOrgId,
                'status' => ($data['organization']['status'] ?? 'active') === 'active',
                'deactivated_reason' => ($data['organization']['status'] ?? 'active') === 'active' ? null : OwnerOrg::DEACTIVATED_SUSPENDED,
            ]);

            return true;
        }

        return $this->reopen($ownerOrg, OwnerOrg::DEACTIVATED_APP_DISABLED);
    }

    protected function rename(?OwnerOrg $ownerOrg, array $data): bool
    {
        $name = $data['organization']['name'] ?? null;

        if ($ownerOrg && is_string($name) && trim($name) !== '') {
            $ownerOrg->update(['name' => trim($name)]);
        }

        return true;
    }

    protected function close(?OwnerOrg $ownerOrg, string $reason): bool
    {
        /**
         * Deleted outranks the other reasons: a deleted organization stays closed.
         */
        if ($ownerOrg && $ownerOrg->deactivated_reason !== OwnerOrg::DEACTIVATED_DELETED) {
            $ownerOrg->update(['status' => false, 'deactivated_reason' => $reason]);
        }

        return true;
    }

    /**
     * Opened again only when it was closed for this reason, not by an administrator or for another.
     */
    protected function reopen(?OwnerOrg $ownerOrg, string $reason): bool
    {
        if ($ownerOrg && ! $ownerOrg->status && $ownerOrg->deactivated_reason === $reason) {
            $ownerOrg->update(['status' => true, 'deactivated_reason' => null]);
        }

        return true;
    }

    protected function join(?OwnerOrg $ownerOrg, mixed $member): bool
    {
        if ($ownerOrg && ($userId = $this->userIdOf($member))) {
            $ownerOrg->users()->syncWithoutDetaching([$userId]);
        }

        return true;
    }

    protected function leave(?OwnerOrg $ownerOrg, mixed $member): bool
    {
        if ($ownerOrg && ($userId = $this->userIdOf($member))) {
            $ownerOrg->users()->detach($userId);
        }

        return true;
    }

    /**
     * The CRM user of a NoAuth member: the one linked to their NoAuth account, or else the one with
     * their email address, which NoAuth has verified.
     */
    protected function userIdOf(mixed $member): ?int
    {
        if (! is_array($member)) {
            return null;
        }

        if (is_string($member['userId'] ?? null)) {
            $userId = NoAuthIdentityProxy::modelClass()::query()->where('subject', $member['userId'])->value('user_id');

            if ($userId) {
                return $userId;
            }
        }

        if (is_string($member['email'] ?? null) && $member['email'] !== '') {
            return UserProxy::modelClass()::query()->where('email', Str::lower(trim($member['email'])))->value('id');
        }

        return null;
    }
}
