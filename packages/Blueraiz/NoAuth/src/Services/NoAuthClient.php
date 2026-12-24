<?php

namespace Blueraiz\NoAuth\Services;

use Blueraiz\NoAuth\Exceptions\NoAuthException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The CRM's side of OpenID Connect with NoAuth: discovery, the authorization code flow with
 * PKCE, ID token and logout token verification against NoAuth's published keys, and the
 * RP-initiated logout URL.
 */
class NoAuthClient
{
    /**
     * The event a backchannel logout token carries (OpenID Connect Back-Channel Logout 1.0).
     */
    public const BACKCHANNEL_LOGOUT_EVENT = 'http://schemas.openid.net/event/backchannel-logout';

    /**
     * Seconds of clock difference with NoAuth tolerated when checking token times.
     */
    protected const LEEWAY = 60;

    /**
     * Whether sign-in with NoAuth is turned on and has what it needs.
     */
    public function isConfigured(): bool
    {
        return config('noauth.enabled')
            && filled(config('noauth.issuer'))
            && filled(config('noauth.client_id'))
            && filled(config('noauth.client_secret'));
    }

    /**
     * The issuer, without a trailing slash, as NoAuth writes it into its tokens.
     */
    public function issuer(): string
    {
        return rtrim((string) config('noauth.issuer'), '/');
    }

    /**
     * The URL to send the browser to, to sign in.
     */
    public function authorizationUrl(string $redirectUri, string $state, string $nonce, string $codeVerifier): string
    {
        $params = [
            'response_type' => 'code',
            'client_id' => config('noauth.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => config('noauth.scopes'),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $this->codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ];

        if (filled(config('noauth.organization_id'))) {
            $params['organization'] = config('noauth.organization_id');
        }

        return $this->withQuery($this->public($this->endpoint('authorization_endpoint')), $params);
    }

    /**
     * Exchange an authorization code for the user's tokens.
     *
     * @return array{id_token: string, access_token: string}
     */
    public function exchangeCode(string $code, string $redirectUri, string $codeVerifier): array
    {
        $form = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ];

        $request = $this->http()->asForm();

        if (config('noauth.token_endpoint_auth_method') === 'client_secret_basic') {
            $request->withBasicAuth(
                rawurlencode((string) config('noauth.client_id')),
                rawurlencode((string) config('noauth.client_secret')),
            );
        } else {
            $form['client_id'] = config('noauth.client_id');
            $form['client_secret'] = config('noauth.client_secret');
        }

        $response = $request->post($this->internal($this->endpoint('token_endpoint')), $form);

        if ($response->failed()) {
            throw NoAuthException::failed(sprintf(
                'Token request failed with %s: %s',
                $response->status(),
                $response->json('error_description') ?? $response->json('error') ?? 'no detail',
            ));
        }

        $tokens = $response->json();

        if (! is_string($tokens['id_token'] ?? null) || ! is_string($tokens['access_token'] ?? null)) {
            throw NoAuthException::failed('Token response has no ID token or access token');
        }

        return $tokens;
    }

    /**
     * Verify an ID token from the token endpoint and return its claims.
     */
    public function verifyIdToken(string $idToken, string $nonce): array
    {
        $claims = $this->decode($idToken);

        $this->assertAudience($claims);

        if (! is_string($claims['nonce'] ?? null) || ! hash_equals($nonce, $claims['nonce'])) {
            throw NoAuthException::failed('ID token nonce does not match the sign-in request');
        }

        if (! is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
            throw NoAuthException::failed('ID token has no subject');
        }

        return $claims;
    }

    /**
     * The user's claims from the userinfo endpoint.
     */
    public function userinfo(string $accessToken): array
    {
        try {
            $claims = $this->http()
                ->withToken($accessToken)
                ->get($this->internal($this->endpoint('userinfo_endpoint')))
                ->throw()
                ->json();
        } catch (RequestException $e) {
            throw NoAuthException::failed('Userinfo request failed with '.$e->response->status(), $e);
        }

        if (! is_array($claims)) {
            throw NoAuthException::failed('Userinfo response is not a JSON object');
        }

        return $claims;
    }

    /**
     * Verify a backchannel logout token and return its claims.
     */
    public function verifyLogoutToken(string $logoutToken): array
    {
        $claims = $this->decode($logoutToken);

        $this->assertAudience($claims);

        if (! isset($claims['iat'])) {
            throw NoAuthException::failed('Logout token has no iat');
        }

        if (! is_array($claims['events'] ?? null) || ! array_key_exists(self::BACKCHANNEL_LOGOUT_EVENT, $claims['events'])) {
            throw NoAuthException::failed('Logout token has no backchannel logout event');
        }

        /**
         * A logout token must not carry a nonce, so an ID token can never pass for one.
         */
        if (array_key_exists('nonce', $claims)) {
            throw NoAuthException::failed('Logout token carries a nonce');
        }

        if (blank($claims['sid'] ?? null) && blank($claims['sub'] ?? null)) {
            throw NoAuthException::failed('Logout token names neither a session nor a user');
        }

        return $claims;
    }

    /**
     * The URL that signs the user out of NoAuth and sends them back to the CRM, or null when
     * NoAuth offers none or cannot be reached.
     */
    public function endSessionUrl(string $idToken, string $postLogoutRedirectUri): ?string
    {
        try {
            $endpoint = $this->discovery()['end_session_endpoint'] ?? null;
        } catch (NoAuthException) {
            return null;
        }

        if (! is_string($endpoint) || $endpoint === '') {
            return null;
        }

        return $this->withQuery($this->public($endpoint), [
            'id_token_hint' => $idToken,
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
            'client_id' => config('noauth.client_id'),
        ]);
    }

    /**
     * NoAuth's discovery document, cached.
     */
    public function discovery(): array
    {
        return Cache::remember($this->cacheKey('discovery'), (int) config('noauth.cache_ttl'), function () {
            try {
                $document = $this->http()
                    ->get($this->internal($this->issuer().'/.well-known/openid-configuration'))
                    ->throw()
                    ->json();
            } catch (Throwable $e) {
                throw NoAuthException::failed('Discovery failed: '.$e->getMessage(), $e);
            }

            if (! is_array($document) || rtrim((string) ($document['issuer'] ?? ''), '/') !== $this->issuer()) {
                throw NoAuthException::failed('Discovery document is for another issuer');
            }

            return $document;
        });
    }

    /**
     * Decode and verify a JWT signed by NoAuth, and check its issuer.
     */
    protected function decode(string $jwt): array
    {
        $kid = $this->keyIdOf($jwt);

        $keys = $this->keys();

        /**
         * A key NoAuth has started signing with since the keys were cached: fetch them again,
         * once. Only an unknown key id does this, so forged tokens cannot make every request
         * reach NoAuth.
         */
        if ($kid !== null && ! isset($keys[$kid])) {
            $keys = $this->keys(refresh: true);
        }

        JWT::$leeway = self::LEEWAY;

        try {
            $claims = json_decode(json_encode(JWT::decode($jwt, $keys)), true);
        } catch (Throwable $e) {
            throw NoAuthException::failed('Token verification failed: '.$e->getMessage(), $e);
        }

        if (($claims['iss'] ?? null) !== $this->issuer()) {
            throw NoAuthException::failed('Token is from another issuer');
        }

        return $claims;
    }

    /**
     * The token must be meant for this client.
     */
    protected function assertAudience(array $claims): void
    {
        $clientId = (string) config('noauth.client_id');

        $audience = (array) ($claims['aud'] ?? []);

        if (! in_array($clientId, $audience, true)) {
            throw NoAuthException::failed('Token is for another client');
        }

        if (count($audience) > 1 && ($claims['azp'] ?? null) !== $clientId) {
            throw NoAuthException::failed('Token was issued to another client');
        }
    }

    /**
     * NoAuth's signing keys, cached.
     *
     * @return array<string, Key>
     */
    protected function keys(bool $refresh = false): array
    {
        $key = $this->cacheKey('jwks');

        if ($refresh) {
            Cache::forget($key);
        }

        $jwks = Cache::remember($key, (int) config('noauth.cache_ttl'), function () {
            try {
                return $this->http()->get($this->internal($this->endpoint('jwks_uri')))->throw()->json();
            } catch (Throwable $e) {
                throw NoAuthException::failed('Fetching the signing keys failed: '.$e->getMessage(), $e);
            }
        });

        try {
            return JWK::parseKeySet($jwks, 'RS256');
        } catch (Throwable $e) {
            throw NoAuthException::failed('Signing keys are not usable: '.$e->getMessage(), $e);
        }
    }

    protected function keyIdOf(string $jwt): ?string
    {
        $header = json_decode(JWT::urlsafeB64Decode(explode('.', $jwt)[0]), true);

        return is_string($header['kid'] ?? null) ? $header['kid'] : null;
    }

    protected function endpoint(string $name): string
    {
        $endpoint = $this->discovery()[$name] ?? null;

        if (! is_string($endpoint) || $endpoint === '') {
            throw NoAuthException::failed("Discovery document has no {$name}");
        }

        return $endpoint;
    }

    /**
     * The address this server uses for a NoAuth URL: the internal issuer, when one is set.
     */
    protected function internal(string $url): string
    {
        $internal = rtrim((string) config('noauth.internal_issuer'), '/');

        if ($internal === '' || ! str_starts_with($url, $this->issuer())) {
            return $url;
        }

        return $internal.substr($url, strlen($this->issuer()));
    }

    /**
     * The address the browser uses for a NoAuth URL.
     *
     * NoAuth writes its endpoints with the host the discovery request was sent to, so when this
     * server fetches it at the internal issuer, the endpoints come back on the internal address,
     * which the browser cannot reach.
     */
    protected function public(string $url): string
    {
        $internal = rtrim((string) config('noauth.internal_issuer'), '/');

        if ($internal === '' || ! str_starts_with($url, $internal)) {
            return $url;
        }

        return $this->issuer().substr($url, strlen($internal));
    }

    protected function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }

    protected function withQuery(string $url, array $params): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    protected function cacheKey(string $name): string
    {
        return 'noauth.'.$name.'.'.hash('sha256', $this->issuer());
    }

    protected function http(): PendingRequest
    {
        return Http::acceptJson()->timeout((int) config('noauth.http_timeout'));
    }
}
