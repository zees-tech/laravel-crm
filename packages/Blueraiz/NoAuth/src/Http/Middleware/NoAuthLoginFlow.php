<?php

namespace Blueraiz\NoAuth\Http\Middleware;

use Blueraiz\NoAuth\Http\Controllers\NoAuthController;
use Blueraiz\NoAuth\Services\NoAuthClient;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fits NoAuth into the admin panel's own login and logout routes, which stay in the Admin
 * package unchanged:
 *
 * - logging out of a session that was signed in with NoAuth also signs out of NoAuth;
 * - with password sign-in turned off, the login page goes to NoAuth, and the password sign-in
 *   and password reset routes are refused.
 */
class NoAuthLoginFlow
{
    /**
     * The password routes refused when only NoAuth sign-in is allowed.
     */
    protected const PASSWORD_ROUTES = [
        'admin.session.store',
        'admin.forgot_password.*',
        'admin.reset_password.*',
    ];

    public function __construct(protected NoAuthClient $client) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->route() || ! $this->client->isConfigured()) {
            return $next($request);
        }

        if ($request->routeIs('admin.session.destroy')) {
            return $this->logout($request, $next);
        }

        if (! config('noauth.password_login')) {
            if ($request->routeIs(...self::PASSWORD_ROUTES)) {
                session()->flash('error', trans('noauth::app.errors.password-login-disabled'));

                return redirect()->route('admin.session.create');
            }

            /**
             * A failed NoAuth sign-in comes back here with a message: show it, rather than
             * sending the user straight back to NoAuth in a loop.
             */
            if (
                $request->routeIs('admin.session.create')
                && $request->isMethod('GET')
                && ! auth()->guard('user')->check()
                && ! session()->has('error')
                && ! session()->has('warning')
            ) {
                return redirect()->route('admin.noauth.redirect');
            }
        }

        return $next($request);
    }

    protected function logout(Request $request, Closure $next): Response
    {
        $signedIn = session(NoAuthController::SIGNED_IN);

        $response = $next($request);

        if (
            ! config('noauth.single_sign_out')
            || ! is_string($signedIn['id_token'] ?? null)
            || ! $response instanceof RedirectResponse
            || auth()->guard('user')->check()
        ) {
            return $response;
        }

        $url = $this->client->endSessionUrl($signedIn['id_token'], route('admin.session.create'));

        return $url ? redirect()->away($url) : $response;
    }
}
