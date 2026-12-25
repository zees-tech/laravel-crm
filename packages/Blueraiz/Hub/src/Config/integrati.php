<?php

return [
    /**
     * The Integrati hub, e.g. https://integrati.example.com. Empty: the CRM is not connected, and
     * nothing in this package does anything.
     */
    'url' => rtrim((string) env('INTEGRATI_URL', ''), '/'),

    /*
     * Empty values count as unset, so the defaults apply to a .env copied from .env.example.
     */

    /**
     * The audience the hub expects in its tokens (its Oidc:Audience). Default: the hub's URL.
     */
    'audience' => env('INTEGRATI_AUDIENCE') ?: null,

    /**
     * NoAuth's issuer (ending in /oidc): the token endpoint comes from its discovery document. Or
     * set the token endpoint itself. Default: the issuer NoAuth sign-in uses.
     */
    'authority' => env('INTEGRATI_AUTHORITY') ?: env('NOAUTH_INTERNAL_ISSUER') ?: env('NOAUTH_ISSUER'),

    'token_endpoint' => env('INTEGRATI_TOKEN_ENDPOINT') ?: null,

    /**
     * The CRM signs in to the hub with the same NoAuth client its staff sign in through, which
     * needs Service access turned on in NoAuth. There are no separate credentials.
     */
    'client_id' => env('NOAUTH_CLIENT_ID'),

    'client_secret' => env('NOAUTH_CLIENT_SECRET'),

    'client_auth' => env('NOAUTH_TOKEN_AUTH_METHOD') ?: 'client_secret_post',

    /**
     * The CRM's key and name in the hub.
     */
    'app_key' => env('INTEGRATI_APP_KEY') ?: 'crm',

    'app_name' => env('INTEGRATI_APP_NAME') ?: 'BlueRaiz CRM',

    /**
     * Where the hub delivers events: the CRM's address as the hub sees it. Default: APP_URL.
     */
    'public_url' => env('INTEGRATI_PUBLIC_URL') ?: env('APP_URL'),
];
