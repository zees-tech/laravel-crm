<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sign in with NoAuth
    |--------------------------------------------------------------------------
    |
    | Adds a "Sign in with NoAuth" button to the admin login page. The CRM is an
    | OpenID Connect client of NoAuth: register it in NoAuth's admin dashboard
    | (OIDC clients) with this redirect URI:
    |
    |     <APP_URL>/<APP_ADMIN_PATH>/login/noauth/callback
    |
    | and, for signing out of NoAuth together with the CRM, this post-logout
    | redirect URI:
    |
    |     <APP_URL>/<APP_ADMIN_PATH>/login
    |
    | Set the client's backchannel logout URI to
    | <APP_URL>/<APP_ADMIN_PATH>/noauth/backchannel-logout so that signing out
    | of any other app also ends the CRM session.
    |
    */

    'enabled' => (bool) env('NOAUTH_ENABLED', false),

    /**
     * The issuer, as NoAuth reports it, including the /oidc mount path,
     * e.g. https://auth.example.com/oidc.
     */
    'issuer' => env('NOAUTH_ISSUER'),

    /**
     * Where this server reaches the issuer when that differs from the public
     * address, e.g. http://noauth-backend:3000/oidc inside Docker. Only server
     * to server calls use it; the browser is always sent to the issuer.
     */
    'internal_issuer' => env('NOAUTH_INTERNAL_ISSUER'),

    'client_id' => env('NOAUTH_CLIENT_ID'),

    'client_secret' => env('NOAUTH_CLIENT_SECRET'),

    /**
     * client_secret_post (NoAuth's default) or client_secret_basic: whichever
     * the client was registered with.
     */
    'token_endpoint_auth_method' => env('NOAUTH_TOKEN_AUTH_METHOD', 'client_secret_post'),

    'scopes' => env('NOAUTH_SCOPES', 'openid email profile'),

    /**
     * Only accept users of this NoAuth tenant (the tenant_id claim). The
     * client is already pinned to one tenant by NoAuth; this is a second check.
     */
    'tenant_id' => env('NOAUTH_TENANT_ID'),

    /**
     * For a client with an app key: only accept sign-ins for this NoAuth
     * organization (the org_id claim), and ask NoAuth for it.
     */
    'organization_id' => env('NOAUTH_ORGANIZATION_ID'),

    /**
     * A NoAuth user is matched to the CRM user with the same, verified email
     * address and linked to it on first sign-in. With auto_create_users on, a
     * user without a CRM account gets one, with the role and data scope below.
     */
    'auto_create_users' => (bool) env('NOAUTH_AUTO_CREATE_USERS', false),

    'default_role_id' => env('NOAUTH_DEFAULT_ROLE_ID'),

    /**
     * global, group or individual.
     */
    'default_view_permission' => env('NOAUTH_DEFAULT_VIEW_PERMISSION', 'individual'),

    /**
     * Turn off to allow only NoAuth sign-in: the login page then goes straight
     * to NoAuth, and email and password sign-in and password reset are refused.
     */
    'password_login' => (bool) env('NOAUTH_PASSWORD_LOGIN', true),

    /**
     * Signing out of the CRM also signs the user out of NoAuth.
     */
    'single_sign_out' => (bool) env('NOAUTH_SINGLE_SIGN_OUT', true),

    /**
     * Text of the login page button; empty uses the translated default.
     */
    'button_label' => env('NOAUTH_BUTTON_LABEL'),

    /**
     * Seconds to wait for NoAuth, and to cache its discovery document and keys.
     */
    'http_timeout' => 10,

    'cache_ttl' => 3600,
];
