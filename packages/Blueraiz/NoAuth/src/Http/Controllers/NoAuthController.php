<?php

namespace Blueraiz\NoAuth\Http\Controllers;

use Blueraiz\Core\Menu\MenuItem;
use Blueraiz\NoAuth\Exceptions\NoAuthException;
use Blueraiz\NoAuth\Services\NoAuthClient;
use Blueraiz\NoAuth\Services\SessionRegistry;
use Blueraiz\NoAuth\Services\UserResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NoAuthController extends Controller
{
    /**
     * Session key of the sign-in request in progress.
     */
    public const PENDING = 'noauth.pending';

    /**
     * Session key of the signed-in user's NoAuth session: ID token and sid.
     */
    public const SIGNED_IN = 'noauth.signed_in';

    public function __construct(
        protected NoAuthClient $client,
        protected UserResolver $userResolver,
        protected SessionRegistry $sessionRegistry,
    ) {}

    /**
     * Send the browser to NoAuth to sign in.
     */
    public function redirect(): RedirectResponse
    {
        abort_unless($this->client->isConfigured(), 404);

        if (auth()->guard('user')->check()) {
            return redirect()->route('admin.dashboard.index');
        }

        $pending = [
            'state' => Str::random(40),
            'nonce' => Str::random(40),
            'code_verifier' => Str::random(64),
        ];

        try {
            $url = $this->client->authorizationUrl(
                route('admin.noauth.callback'),
                $pending['state'],
                $pending['nonce'],
                $pending['code_verifier'],
            );
        } catch (NoAuthException $e) {
            return $this->failed($e);
        }

        session()->put(self::PENDING, $pending);

        return redirect()->away($url);
    }

    /**
     * NoAuth sends the browser back here with an authorization code.
     */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->client->isConfigured(), 404);

        $pending = session()->pull(self::PENDING);

        if ($request->filled('error')) {
            return $this->failed(new NoAuthException(
                $request->query('error') === 'access_denied' ? 'denied' : 'failed',
                'NoAuth returned '.$request->query('error').': '.$request->query('error_description'),
            ));
        }

        /**
         * The state ties the response to a sign-in this browser started, so nobody can sign a
         * victim in to the attacker's account by sending them a callback link.
         */
        if (
            ! is_array($pending)
            || ! is_string($request->query('state'))
            || ! hash_equals($pending['state'], $request->query('state'))
            || ! is_string($request->query('code'))
        ) {
            return $this->failed(new NoAuthException('expired', 'Callback state does not match a pending sign-in'));
        }

        try {
            $tokens = $this->client->exchangeCode(
                $request->query('code'),
                route('admin.noauth.callback'),
                $pending['code_verifier'],
            );

            $idClaims = $this->client->verifyIdToken($tokens['id_token'], $pending['nonce']);

            $userinfo = $this->client->userinfo($tokens['access_token']);

            if (($userinfo['sub'] ?? null) !== $idClaims['sub']) {
                throw NoAuthException::failed('Userinfo is for another user than the ID token');
            }

            $claims = array_merge($userinfo, $idClaims);

            $user = $this->userResolver->resolve($claims);
        } catch (NoAuthException $e) {
            return $this->failed($e);
        }

        if (! $user->status) {
            session()->flash('warning', trans('admin::app.users.activate-warning'));

            return redirect()->route('admin.session.create');
        }

        /**
         * Just before signing in, as the user who is signing in: a listener may still refuse.
         */
        try {
            Event::dispatch('noauth.login.before', [$user, $claims]);
        } catch (NoAuthException $e) {
            return $this->failed($e);
        }

        auth()->guard('user')->login($user);

        session()->regenerate();

        session()->put(self::SIGNED_IN, [
            'id_token' => $tokens['id_token'],
            'sid' => $idClaims['sid'] ?? null,
        ]);

        $this->sessionRegistry->remember($idClaims['sub'], $idClaims['sid'] ?? null, session()->getId());

        return $this->redirectAfterLogin();
    }

    /**
     * NoAuth's server tells the CRM that the user signed out of NoAuth or another app.
     */
    public function backchannelLogout(Request $request): JsonResponse
    {
        abort_unless($this->client->isConfigured(), 404);

        $token = $request->input('logout_token');

        if (! is_string($token) || $token === '') {
            return $this->backchannelResponse(['error' => 'invalid_request'], 400);
        }

        try {
            $claims = $this->client->verifyLogoutToken($token);
        } catch (NoAuthException $e) {
            Log::warning('NoAuth backchannel logout refused: '.$e->getMessage());

            return $this->backchannelResponse(['error' => 'invalid_request'], 400);
        }

        filled($claims['sid'] ?? null)
            ? $this->sessionRegistry->endBySid($claims['sid'])
            : $this->sessionRegistry->endBySubject($claims['sub']);

        return $this->backchannelResponse([], 200);
    }

    /**
     * Where a password sign-in would have gone: the page the user wanted, if they may see it,
     * or the first page they may.
     */
    protected function redirectAfterLogin(): RedirectResponse
    {
        $menus = menu()->getItems('admin');

        $availableNextMenu = $menus?->first();

        if (! bouncer()->hasPermission('dashboard')) {
            if (is_null($availableNextMenu)) {
                session()->flash('error', trans('admin::app.users.not-permission'));

                auth()->guard('user')->logout();

                return redirect()->route('admin.session.create');
            }

            return redirect()->to($availableNextMenu->getUrl());
        }

        if ($this->findMenu($menus, redirect()->getIntendedUrl())) {
            return redirect()->intended(route('admin.dashboard.index'));
        }

        return redirect()->to($availableNextMenu?->getUrl() ?? route('admin.dashboard.index'));
    }

    protected function findMenu(?Collection $menus, ?string $url): ?MenuItem
    {
        if (is_null($menus) || is_null($url)) {
            return null;
        }

        foreach ($menus as $menu) {
            if ($menu->getUrl() === $url) {
                return $menu;
            }

            if ($menu->haveChildren() && ($found = $this->findMenu($menu->getChildren(), $url))) {
                return $found;
            }
        }

        return null;
    }

    protected function failed(NoAuthException $e): RedirectResponse
    {
        Log::warning('NoAuth sign-in failed: '.$e->getMessage(), ['reason' => $e->reason]);

        session()->flash('error', trans('noauth::app.errors.'.$e->reason));

        return redirect()->route('admin.session.create');
    }

    protected function backchannelResponse(array $body, int $status): JsonResponse
    {
        return response()->json((object) $body, $status, ['Cache-Control' => 'no-store']);
    }
}
