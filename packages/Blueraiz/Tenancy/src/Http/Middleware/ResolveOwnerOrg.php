<?php

namespace Blueraiz\Tenancy\Http\Middleware;

use Blueraiz\Tenancy\Repositories\OwnerOrgRepository;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the organization a signed-in user's request works for: the one chosen at sign-in, kept
 * in the session, as long as the user still belongs to it and it is active; otherwise their
 * first active organization. While the CRM serves a single organization, everyone belongs to it.
 * A user without an organization is signed out.
 *
 * It runs before route model binding, so models bound from the URL are already looked up for
 * the organization.
 */
class ResolveOwnerOrg
{
    public function __construct(
        protected OwnerOrgContext $context,
        protected OwnerOrgRepository $ownerOrgRepository,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->set(null);

        $guard = auth()->guard('user');

        if (! $guard->check()) {
            return $next($request);
        }

        $ownerOrg = $this->resolve($guard->id());

        if (! $ownerOrg) {
            $guard->logout();

            session()->invalidate();

            session()->regenerateToken();

            $message = trans('admin::app.users.no-organization');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            session()->flash('error', $message);

            return redirect()->route('admin.session.create');
        }

        $this->context->set($ownerOrg);

        return $next($request);
    }

    protected function resolve(int $userId)
    {
        $ownerOrgId = session(OwnerOrgContext::SESSION_KEY);

        if (
            $ownerOrgId
            && ($ownerOrg = $this->ownerOrgRepository->findActiveForUser((int) $ownerOrgId, $userId))
        ) {
            return $ownerOrg;
        }

        $ownerOrg = $this->ownerOrgRepository->activeForUser($userId)->first()
            ?? $this->onlyOwnerOrg($userId);

        $ownerOrg
            ? session()->put(OwnerOrgContext::SESSION_KEY, $ownerOrg->getKey())
            : session()->forget(OwnerOrgContext::SESSION_KEY);

        return $ownerOrg;
    }

    /**
     * A user added without the User model, such as the installer's administrator, did not join
     * an organization when created. With a single one, theirs is clear.
     */
    protected function onlyOwnerOrg(int $userId)
    {
        $ownerOrg = $this->ownerOrgRepository->onlyOne();

        if (! $ownerOrg?->status) {
            return null;
        }

        $ownerOrg->users()->syncWithoutDetaching([$userId]);

        return $ownerOrg;
    }
}
