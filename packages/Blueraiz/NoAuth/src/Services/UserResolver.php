<?php

namespace Blueraiz\NoAuth\Services;

use Blueraiz\NoAuth\Exceptions\NoAuthException;
use Blueraiz\NoAuth\Repositories\NoAuthIdentityRepository;
use Blueraiz\User\Contracts\User;
use Blueraiz\User\Repositories\RoleRepository;
use Blueraiz\User\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Finds the CRM user a NoAuth account signs in as.
 *
 * The link is kept by NoAuth's subject, which never changes, so changing an email address in
 * either system does not move a sign-in to another user. The first sign-in makes the link,
 * through the verified email address the two accounts share.
 */
class UserResolver
{
    public function __construct(
        protected NoAuthIdentityRepository $identityRepository,
        protected UserRepository $userRepository,
        protected RoleRepository $roleRepository,
    ) {}

    /**
     * @throws NoAuthException
     */
    public function resolve(array $claims): User
    {
        $this->assertAllowed($claims);

        /**
         * Before the CRM user is looked up or created: a listener may refuse the sign-in by
         * throwing a NoAuthException, for example for an organization the CRM does not serve.
         */
        Event::dispatch('noauth.login.verifying', [$claims]);

        $subject = (string) $claims['sub'];

        $email = Str::lower(trim((string) ($claims['email'] ?? '')));

        $identity = $this->identityRepository->findOneByField('subject', $subject);

        if ($identity?->user) {
            $identity->update([
                'email' => $email ?: $identity->email,
                'last_login_at' => now(),
            ]);

            return $identity->user;
        }

        /**
         * Without this, anyone able to set an unconfirmed address in NoAuth could take over the
         * CRM account that uses it.
         */
        if ($email === '' || ! filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new NoAuthException('email-unverified', "NoAuth user {$subject} has no verified email address");
        }

        return DB::transaction(function () use ($claims, $subject, $email) {
            $user = $this->userRepository->findOneByField('email', $email);

            if (! $user) {
                $user = $this->createUser($claims, $email);
            } elseif ($this->identityRepository->findOneByField('user_id', $user->id)) {
                throw new NoAuthException('already-linked', "CRM user {$user->id} is linked to another NoAuth account");
            }

            $this->identityRepository->create([
                'user_id' => $user->id,
                'subject' => $subject,
                'email' => $email,
                'last_login_at' => now(),
            ]);

            return $user;
        });
    }

    /**
     * The sign-in must be for the tenant and organization this CRM serves, when they are set.
     */
    protected function assertAllowed(array $claims): void
    {
        $tenantId = config('noauth.tenant_id');

        if (filled($tenantId) && ($claims['tenant_id'] ?? null) !== $tenantId) {
            throw new NoAuthException('wrong-organization', 'Sign-in is for tenant '.($claims['tenant_id'] ?? 'none'));
        }

        $organizationId = config('noauth.organization_id');

        if (filled($organizationId) && ($claims['org_id'] ?? null) !== $organizationId) {
            throw new NoAuthException('wrong-organization', 'Sign-in is for organization '.($claims['org_id'] ?? 'none'));
        }
    }

    protected function createUser(array $claims, string $email): User
    {
        if (! config('noauth.auto_create_users')) {
            throw new NoAuthException('no-account', "No CRM user has the email address {$email}");
        }

        $role = filled(config('noauth.default_role_id'))
            ? $this->roleRepository->find(config('noauth.default_role_id'))
            : null;

        if (! $role) {
            throw new NoAuthException('no-account', 'NOAUTH_DEFAULT_ROLE_ID does not name a role');
        }

        $viewPermission = config('noauth.default_view_permission');

        $name = trim((string) ($claims['name'] ?? ''))
            ?: trim(($claims['given_name'] ?? '').' '.($claims['family_name'] ?? ''))
            ?: Str::before($email, '@');

        /**
         * The random password is never shown: the user signs in with NoAuth, or sets a password
         * through "forgot password" if password sign-in is allowed.
         */
        return $this->userRepository->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::random(64)),
            'role_id' => $role->id,
            'status' => 1,
            'view_permission' => in_array($viewPermission, ['global', 'group', 'individual'], true)
                ? $viewPermission
                : 'individual',
        ]);
    }
}
