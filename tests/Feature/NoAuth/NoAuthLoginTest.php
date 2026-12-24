<?php

use Blueraiz\NoAuth\Models\NoAuthIdentity;
use Blueraiz\Tenancy\Models\OwnerOrg;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Blueraiz\User\Models\Role;
use Blueraiz\User\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const NOAUTH_TEST_ISSUER = 'https://noauth.test/oidc';

const NOAUTH_TEST_CLIENT = 'crm-client';

const NOAUTH_TEST_INTERNAL = 'http://noauth-internal:3000/oidc';

/**
 * An RSA key pair standing in for NoAuth's signing key, made once per run.
 */
function noauthTestKey(): array
{
    static $pair;

    return $pair ??= noauthMakeKey('noauth-test-key');
}

function noauthMakeKey(string $kid): array
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

    openssl_pkey_export($key, $privatePem);

    $rsa = openssl_pkey_get_details($key)['rsa'];

    $b64 = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');

    return [
        'kid' => $kid,
        'private' => $privatePem,
        'jwk' => ['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => $kid, 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])],
    ];
}

function noauthSign(array $claims, ?array $key = null): string
{
    $key ??= noauthTestKey();

    return JWT::encode($claims, $key['private'], 'RS256', $key['kid']);
}

function noauthTestUser(string $email = 'person@noauth-test.local', int $status = 1): User
{
    $role = Role::query()->where('permission_type', 'all')->first()
        ?? Role::create(['name' => 'Administrator', 'description' => 'Administrator role', 'permission_type' => 'all']);

    return User::create([
        'name' => 'Pat Person',
        'email' => $email,
        'password' => bcrypt('secret-password'),
        'status' => $status,
        'view_permission' => 'global',
        'role_id' => $role->id,
    ]);
}

/**
 * Run the browser side of a sign-in: go to NoAuth, then come back with a code. NoAuth's token
 * endpoint answers with an ID token made of the request's nonce and the given claims.
 */
function noauthSignIn(array $idTokenClaims = [], ?array $signingKey = null)
{
    $location = test()->get(route('admin.noauth.redirect'))->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    test()->idToken = noauthSign(array_merge([
        'iss' => NOAUTH_TEST_ISSUER,
        'aud' => NOAUTH_TEST_CLIENT,
        'sub' => test()->userinfo['sub'],
        'sid' => 'noauth-session-1',
        'nonce' => $query['nonce'] ?? null,
        'iat' => time(),
        'exp' => time() + 3600,
    ], $idTokenClaims), $signingKey);

    return test()->get(route('admin.noauth.callback', ['code' => 'the-code', 'state' => $query['state'] ?? '']));
}

function noauthLogoutToken(array $claims = []): string
{
    return noauthSign(array_merge([
        'iss' => NOAUTH_TEST_ISSUER,
        'aud' => NOAUTH_TEST_CLIENT,
        'sub' => 'noauth-user-1',
        'sid' => 'noauth-session-1',
        'iat' => time(),
        'jti' => 'logout-1',
        'events' => ['http://schemas.openid.net/event/backchannel-logout' => new stdClass],
    ], $claims));
}

beforeEach(function () {
    config([
        'noauth.enabled' => true,
        'noauth.issuer' => NOAUTH_TEST_ISSUER,
        'noauth.internal_issuer' => null,
        'noauth.client_id' => NOAUTH_TEST_CLIENT,
        'noauth.client_secret' => 'the-secret',
        'noauth.token_endpoint_auth_method' => 'client_secret_post',
        'noauth.tenant_id' => null,
        'noauth.organization_id' => null,
        'noauth.auto_create_users' => false,
        'noauth.default_role_id' => null,
        'noauth.password_login' => true,
        'noauth.single_sign_out' => true,
        'noauth.button_label' => null,
        'tenancy.auto_create_orgs' => false,
        /**
         * A cache of this test's own. The configured store is shared by every process of a
         * parallel run, so flushing it would also reset other tests' rate limiter counters.
         */
        'cache.default' => 'array',
    ]);

    $this->userinfo = [
        'sub' => 'noauth-user-1',
        'email' => 'person@noauth-test.local',
        'email_verified' => true,
        'name' => 'Pat Person',
    ];

    $this->idToken = null;

    $this->tokenRequests = [];

    $this->requestedUrls = [];

    /**
     * Like NoAuth, the fake writes its endpoints with the host it was called on: the issuer, or
     * the internal address when the CRM is set up with one.
     */
    Http::fake(function (Request $request) {
        $url = strtok($request->url(), '?');

        $this->requestedUrls[] = $url;

        $base = str_starts_with($url, NOAUTH_TEST_INTERNAL) ? NOAUTH_TEST_INTERNAL : NOAUTH_TEST_ISSUER;

        return match (substr($url, strlen($base))) {
            '/.well-known/openid-configuration' => Http::response([
                'issuer' => NOAUTH_TEST_ISSUER,
                'authorization_endpoint' => $base.'/auth',
                'token_endpoint' => $base.'/token',
                'userinfo_endpoint' => $base.'/me',
                'jwks_uri' => $base.'/jwks',
                'end_session_endpoint' => $base.'/session/end',
            ]),
            '/jwks' => Http::response(['keys' => [noauthTestKey()['jwk']]]),
            '/token' => (function () use ($request) {
                $this->tokenRequests[] = $request->data();

                return Http::response(['access_token' => 'the-access-token', 'id_token' => $this->idToken, 'token_type' => 'Bearer']);
            })(),
            '/me' => $request->hasHeader('Authorization', 'Bearer the-access-token')
                ? Http::response($this->userinfo)
                : Http::response(['error' => 'invalid_token'], 401),
            default => Http::response([], 404),
        };
    });
});

afterEach(function () {
    User::query()->where('email', 'like', '%@noauth-test.local')->delete();

    OwnerOrg::query()->where('noauth_org_id', 'like', 'noauth-test-%')->delete();
});

it('shows the NoAuth button on the login page only when NoAuth is configured', function () {
    test()->get(route('admin.session.create'))
        ->assertOk()
        ->assertSee('Sign in with NoAuth')
        ->assertSee(route('admin.noauth.redirect'));

    config(['noauth.enabled' => false]);

    test()->get(route('admin.session.create'))
        ->assertOk()
        ->assertDontSee('Sign in with NoAuth');

    test()->get(route('admin.noauth.redirect'))->assertNotFound();
});

it('sends the browser to NoAuth with state, nonce and a PKCE challenge', function () {
    config(['noauth.organization_id' => 'org-1']);

    $location = test()->get(route('admin.noauth.redirect'))->assertRedirect()->headers->get('Location');

    expect($location)->toStartWith(NOAUTH_TEST_ISSUER.'/auth?');

    parse_str(parse_url($location, PHP_URL_QUERY), $query);

    expect($query)
        ->response_type->toBe('code')
        ->client_id->toBe(NOAUTH_TEST_CLIENT)
        ->redirect_uri->toBe(route('admin.noauth.callback'))
        ->scope->toBe('openid email profile')
        ->code_challenge_method->toBe('S256')
        ->organization->toBe('org-1');

    expect($query['state'])->toHaveLength(40);
    expect($query['nonce'])->toHaveLength(40);
    expect($query['code_challenge'])->not->toBeEmpty();
});

it('signs in the CRM user with the same verified email and links the accounts', function () {
    $user = noauthTestUser();

    noauthSignIn()->assertRedirect();

    expect(auth()->guard('user')->id())->toBe($user->id);

    $identity = NoAuthIdentity::query()->where('subject', 'noauth-user-1')->first();

    expect($identity->user_id)->toBe($user->id);

    expect($this->tokenRequests[0])
        ->grant_type->toBe('authorization_code')
        ->code->toBe('the-code')
        ->client_id->toBe(NOAUTH_TEST_CLIENT)
        ->client_secret->toBe('the-secret');

    expect($this->tokenRequests[0]['code_verifier'])->toHaveLength(64);
});

it('calls NoAuth at the internal address and sends the browser to the public one', function () {
    $user = noauthTestUser();

    config(['noauth.internal_issuer' => NOAUTH_TEST_INTERNAL]);

    $location = test()->get(route('admin.noauth.redirect'))->headers->get('Location');

    expect($location)->toStartWith(NOAUTH_TEST_ISSUER.'/auth?');

    noauthSignIn()->assertRedirect();

    expect(auth()->guard('user')->id())->toBe($user->id);

    expect($this->requestedUrls)->each->toStartWith(NOAUTH_TEST_INTERNAL);

    $logout = test()->delete(route('admin.session.destroy'), ['_token' => csrf_token()])->headers->get('Location');

    expect($logout)->toStartWith(NOAUTH_TEST_ISSUER.'/session/end?');
});

it('keeps signing in the linked user after the email address changes in NoAuth', function () {
    $user = noauthTestUser();

    noauthSignIn();

    auth()->guard('user')->logout();

    $this->userinfo['email'] = 'renamed@noauth-test.local';

    noauthSignIn()->assertRedirect();

    expect(auth()->guard('user')->id())->toBe($user->id);
});

it('refuses a callback that does not belong to a sign-in this browser started', function () {
    noauthTestUser();

    test()->get(route('admin.noauth.callback', ['code' => 'the-code', 'state' => 'forged']))
        ->assertRedirect(route('admin.session.create'))
        ->assertSessionHas('error', trans('noauth::app.errors.expired'));

    expect(auth()->guard('user')->check())->toBeFalse();
});

it('refuses an ID token that is forged, replayed or meant for another client', function (array $claims, bool $otherKey) {
    noauthTestUser();

    noauthSignIn($claims, $otherKey ? noauthMakeKey('noauth-test-key') : null)
        ->assertRedirect(route('admin.session.create'))
        ->assertSessionHas('error', trans('noauth::app.errors.failed'));

    expect(auth()->guard('user')->check())->toBeFalse();
})->with([
    'signed with another key' => [[], true],
    'another nonce' => [['nonce' => 'not-this-sign-in'], false],
    'another audience' => [['aud' => 'some-other-app'], false],
    'another issuer' => [['iss' => 'https://evil.test/oidc'], false],
    'expired' => [['iat' => time() - 7200, 'exp' => time() - 3600], false],
]);

it('refuses a NoAuth account without a verified email address', function () {
    noauthTestUser();

    $this->userinfo['email_verified'] = false;

    noauthSignIn()->assertSessionHas('error', trans('noauth::app.errors.email-unverified'));

    expect(auth()->guard('user')->check())->toBeFalse();
});

it('refuses a NoAuth user without a CRM account unless accounts are created automatically', function () {
    $this->userinfo['email'] = 'newcomer@noauth-test.local';

    noauthSignIn()->assertSessionHas('error', trans('noauth::app.errors.no-account'));

    expect(User::query()->where('email', 'newcomer@noauth-test.local')->exists())->toBeFalse();

    $role = Role::query()->firstOrCreate(['name' => 'NoAuth test role'], ['description' => 'NoAuth test role', 'permission_type' => 'all']);

    config(['noauth.auto_create_users' => true, 'noauth.default_role_id' => $role->id]);

    noauthSignIn()->assertRedirect();

    $user = User::query()->where('email', 'newcomer@noauth-test.local')->first();

    expect($user)
        ->name->toBe('Pat Person')
        ->role_id->toBe($role->id)
        ->view_permission->toBe('individual');

    expect(auth()->guard('user')->id())->toBe($user->id);

    $role->delete();
});

it('refuses a sign-in for another organization', function () {
    noauthTestUser();

    OwnerOrg::create(['name' => 'NoAuth Test Org 1', 'noauth_org_id' => 'noauth-test-org-1']);

    config(['noauth.organization_id' => 'noauth-test-org-1']);

    $this->userinfo['org_id'] = 'noauth-test-org-2';

    noauthSignIn()->assertSessionHas('error', trans('noauth::app.errors.wrong-organization'));

    $this->userinfo['org_id'] = 'noauth-test-org-1';

    noauthSignIn()->assertRedirect();

    expect(auth()->guard('user')->check())->toBeTrue();
});

it('does not sign in a deactivated CRM user', function () {
    noauthTestUser(status: 0);

    noauthSignIn()->assertSessionHas('warning', trans('admin::app.users.activate-warning'));

    expect(auth()->guard('user')->check())->toBeFalse();
});

it('signs out of NoAuth when signing out of the CRM', function () {
    noauthTestUser();

    noauthSignIn();

    $location = test()->delete(route('admin.session.destroy'), ['_token' => csrf_token()])
        ->assertRedirect()
        ->headers->get('Location');

    expect($location)->toStartWith(NOAUTH_TEST_ISSUER.'/session/end?');

    parse_str(parse_url($location, PHP_URL_QUERY), $query);

    expect($query)
        ->id_token_hint->toBe($this->idToken)
        ->post_logout_redirect_uri->toBe(route('admin.session.create'));

    expect(auth()->guard('user')->check())->toBeFalse();
});

it('ends the CRM session when NoAuth sends a backchannel logout', function () {
    noauthTestUser();

    noauthSignIn();

    $sessionId = session()->getId();

    $handler = app('session')->driver()->getHandler();

    expect($handler->read($sessionId))->not->toBe('');

    test()->post(route('admin.noauth.backchannel_logout'), ['logout_token' => noauthLogoutToken()])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect($handler->read($sessionId))->toBe('');
});

it('refuses a backchannel logout token that is not a valid NoAuth logout token', function (array $claims) {
    test()->post(route('admin.noauth.backchannel_logout'), ['logout_token' => noauthLogoutToken($claims)])
        ->assertStatus(400)
        ->assertJson(['error' => 'invalid_request']);
})->with([
    'without the logout event' => [['events' => ['something-else' => new stdClass]]],
    'with a nonce, like an ID token' => [['nonce' => 'abc']],
    'for another client' => [['aud' => 'some-other-app']],
    'without sid or sub' => [['sid' => null, 'sub' => null]],
]);

it('sends the login page to NoAuth and refuses passwords when password sign-in is off', function () {
    $user = noauthTestUser();

    config(['noauth.password_login' => false]);

    test()->get(route('admin.session.create'))
        ->assertRedirect(route('admin.noauth.redirect'));

    test()->post(route('admin.session.store'), ['email' => $user->email, 'password' => 'secret-password'])
        ->assertRedirect(route('admin.session.create'))
        ->assertSessionHas('error', trans('noauth::app.errors.password-login-disabled'));

    expect(auth()->guard('user')->check())->toBeFalse();

    test()->get(route('admin.forgot_password.create'))
        ->assertRedirect(route('admin.session.create'));
});

it('signs in to the CRM organization of the NoAuth organization and adds the user to it', function () {
    $user = noauthTestUser();

    $ownerOrg = OwnerOrg::create(['name' => 'NoAuth Test Acme', 'noauth_org_id' => 'noauth-test-acme']);

    $this->userinfo['org_id'] = 'noauth-test-acme';

    noauthSignIn()
        ->assertRedirect()
        ->assertSessionHas(OwnerOrgContext::SESSION_KEY, $ownerOrg->id);

    expect(auth()->guard('user')->id())->toBe($user->id)
        ->and($ownerOrg->users()->whereKey($user->id)->exists())->toBeTrue();
});

it('refuses a NoAuth organization the CRM does not serve unless organizations are created automatically', function () {
    $role = Role::query()->firstOrCreate(['name' => 'NoAuth test role'], ['description' => 'NoAuth test role', 'permission_type' => 'all']);

    config(['noauth.auto_create_users' => true, 'noauth.default_role_id' => $role->id]);

    $this->userinfo['email'] = 'newcomer@noauth-test.local';

    $this->userinfo['org_id'] = 'noauth-test-globex';

    $this->userinfo['org_name'] = 'Globex';

    noauthSignIn()->assertSessionHas('error', trans('noauth::app.errors.unknown-organization'));

    expect(auth()->guard('user')->check())->toBeFalse()
        ->and(User::query()->where('email', 'newcomer@noauth-test.local')->exists())->toBeFalse();

    config(['tenancy.auto_create_orgs' => true]);

    noauthSignIn()->assertRedirect();

    $ownerOrg = OwnerOrg::query()->where('noauth_org_id', 'noauth-test-globex')->first();

    expect($ownerOrg->name)->toBe('Globex')
        ->and($ownerOrg->users()->pluck('email')->all())->toBe(['newcomer@noauth-test.local'])
        ->and(auth()->guard('user')->user()->email)->toBe('newcomer@noauth-test.local');

    $role->delete();
});

it('refuses a sign-in for a deactivated CRM organization', function () {
    $user = noauthTestUser();

    $ownerOrg = OwnerOrg::create(['name' => 'NoAuth Test Initech', 'noauth_org_id' => 'noauth-test-initech', 'status' => 0]);

    $this->userinfo['org_id'] = 'noauth-test-initech';

    noauthSignIn()->assertSessionHas('error', trans('noauth::app.errors.organization-inactive'));

    expect(auth()->guard('user')->check())->toBeFalse()
        ->and($ownerOrg->users()->whereKey($user->id)->exists())->toBeFalse();
});
