<?php

namespace Blueraiz\Tenancy\Listeners;

use Blueraiz\NoAuth\Exceptions\NoAuthException;
use Blueraiz\Tenancy\Contracts\OwnerOrg;
use Blueraiz\Tenancy\Repositories\OwnerOrgRepository;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Blueraiz\User\Contracts\User;

/**
 * A NoAuth sign-in says which organization the user works for, in its `org_id` claim: the user
 * is signed in to that organization, and becomes a member of it. A sign-in without the claim
 * goes to the user's own organizations, as a password sign-in does.
 */
class NoAuthSignIn
{
    public function __construct(protected OwnerOrgRepository $ownerOrgRepository) {}

    /**
     * Before the CRM user is looked up or created: refuse an organization the CRM does not
     * serve, so no account is made for it.
     *
     * @throws NoAuthException
     */
    public function verifying(array $claims): void
    {
        $this->ownerOrgFor($claims, true);
    }

    /**
     * Just before the user is signed in.
     *
     * @throws NoAuthException
     */
    public function signingIn(User $user, array $claims): void
    {
        $ownerOrg = $this->ownerOrgFor($claims, false);

        if (! $ownerOrg) {
            return;
        }

        $ownerOrg->users()->syncWithoutDetaching([$user->id]);

        session()->put(OwnerOrgContext::SESSION_KEY, $ownerOrg->getKey());
    }

    /**
     * @throws NoAuthException
     */
    protected function ownerOrgFor(array $claims, bool $create): ?OwnerOrg
    {
        $noauthOrgId = $claims['org_id'] ?? null;

        if (! is_string($noauthOrgId) || $noauthOrgId === '') {
            return null;
        }

        $ownerOrg = $this->ownerOrgRepository->findOneByField('noauth_org_id', $noauthOrgId);

        if (! $ownerOrg) {
            if (! $create || ! config('tenancy.auto_create_orgs')) {
                throw new NoAuthException('unknown-organization', "No CRM organization for NoAuth organization {$noauthOrgId}");
            }

            $name = $claims['org_name'] ?? null;

            $ownerOrg = $this->ownerOrgRepository->create([
                'name' => is_string($name) && trim($name) !== '' ? trim($name) : $noauthOrgId,
                'noauth_org_id' => $noauthOrgId,
                'status' => 1,
            ]);
        }

        if (! $ownerOrg->status) {
            throw new NoAuthException('organization-inactive', "CRM organization {$ownerOrg->id} is deactivated");
        }

        return $ownerOrg;
    }
}
