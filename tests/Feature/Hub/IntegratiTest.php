<?php

use Blueraiz\Contact\Models\Person;
use Blueraiz\Hub\Hub;
use Blueraiz\Integrati\Webhook;
use Blueraiz\Lead\Models\Lead;
use Blueraiz\NoAuth\Models\NoAuthIdentity;
use Blueraiz\Tenancy\Models\OwnerOrg;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Blueraiz\User\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(DatabaseTransactions::class);

const HUB_TEST_URL = 'https://integrati.test';

/**
 * The outbox's events, oldest first, as CloudEvent arrays.
 */
function hubOutbox(): array
{
    return DB::table(Hub::OUTBOX_TABLE)->orderBy('id')->pluck('payload')
        ->map(fn ($payload) => json_decode($payload, true))
        ->all();
}

function hubTestPerson(): Person
{
    return Person::create([
        'name' => 'Hub Test Person',
        'emails' => [['value' => 'hub-person@example.invalid', 'label' => 'work']],
        'user_id' => getDefaultAdmin()->id,
    ]);
}

/**
 * What the hub tells the CRM is connected for it, as `integrati:push` would have cached it.
 */
function hubTestStatus(string $secret): void
{
    file_put_contents(app(Hub::class)->statusFile(), json_encode([
        'app' => 'crm',
        'subscriptions' => [[
            'id' => 'sub-1',
            'webhookUrl' => 'http://localhost/integrati/events',
            'isActive' => true,
            'secret' => $secret,
        ]],
    ]));
}

/**
 * Deliver a CloudEvent as the hub does, signed with the secret.
 */
function hubDeliver(array $event, string $secret, ?string $signature = null)
{
    $body = json_encode($event);

    $id = 'msg_'.$event['id'];

    $timestamp = time();

    return test()->call('POST', '/integrati/events', [], [], [], [
        'CONTENT_TYPE' => 'application/cloudevents+json',
        'HTTP_WEBHOOK_ID' => $id,
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => $signature ?? Webhook::sign($secret, $id, $timestamp, $body),
    ], $body);
}

function noauthHubEvent(string $type, string $noauthOrgId, array $data = []): array
{
    return [
        'specversion' => '1.0',
        'id' => uniqid('evt-', true),
        'source' => 'noauth',
        'type' => "blueraiz.noauth.{$type}.v1",
        'data' => array_merge([
            'organizationId' => $noauthOrgId,
            'organization' => ['id' => $noauthOrgId, 'name' => 'Hub Test Org', 'slug' => 'hub-test-org', 'status' => 'active'],
        ], $data),
    ];
}

beforeEach(function () {
    config([
        'integrati.url' => HUB_TEST_URL,
        'integrati.token_endpoint' => 'https://noauth.test/oidc/token',
        'integrati.client_id' => 'crm-client',
        'integrati.client_secret' => 'crm-secret',
        'integrati.app_key' => 'crm',
        'integrati.public_url' => 'http://localhost',
        'noauth.tenant_id' => 'tenant-1',
    ]);

    $this->secret = 'whsec_'.base64_encode(random_bytes(24));

    $this->hubRequests = [];

    Http::fake(function (Request $request) {
        $this->hubRequests[] = $request;

        return match (true) {
            str_ends_with($request->url(), '/oidc/token') => Http::response(['access_token' => 'hub-token', 'expires_in' => 3600, 'token_type' => 'Bearer']),
            $request->url() === HUB_TEST_URL.'/events' => Http::response(['id' => json_decode($request->body(), true)['id'], 'recordId' => 'r-1', 'status' => 'accepted'], 202),
            $request->url() === HUB_TEST_URL.'/manifest' => Http::response(['status' => 'Registered', 'revision' => 1, 'changed' => true]),
            $request->url() === HUB_TEST_URL.'/manifest/status' => Http::response(['app' => 'crm', 'subscriptions' => []]),
            default => Http::response([], 404),
        };
    });
});

afterEach(function () {
    @unlink(app(Hub::class)->statusFile());
});

it('publishes nothing and takes no deliveries while it is not connected', function () {
    config(['integrati.url' => '']);

    hubTestPerson();

    expect(hubOutbox())->toBe([]);

    hubDeliver(noauthHubEvent('app.enabled', 'org-x', ['app' => 'crm']), $this->secret)->assertNotFound();

    test()->artisan('integrati:relay')->assertSuccessful();

    expect($this->hubRequests)->toBe([]);
});

it('writes contact events to the outbox with the change, for the current organization', function () {
    $acme = OwnerOrg::create(['name' => 'Hub Test Acme', 'noauth_org_id' => 'noauth-org-acme']);

    $person = app(OwnerOrgContext::class)->runAs($acme, function () {
        $person = hubTestPerson();

        $person->update(['job_title' => 'Buyer']);

        $person->delete();

        return $person;
    });

    $events = hubOutbox();

    expect(array_column($events, 'type'))->toBe([
        'blueraiz.crm.person.created.v1',
        'blueraiz.crm.person.updated.v1',
        'blueraiz.crm.person.deleted.v1',
    ]);

    expect($events[0])
        ->subject->toBe("person/{$person->id}")
        ->tenantid->toBe('tenant-1')
        ->and($events[0]['data'])
        ->organizationId->toBe('noauth-org-acme')
        ->personId->toBe($person->id)
        ->name->toBe('Hub Test Person')
        ->emails->toBe([['value' => 'hub-person@example.invalid', 'label' => 'work']])
        ->and($events[1]['data']['changed'])->toBe(['job_title'])
        ->and($events[2]['data'])->toBe(['organizationId' => 'noauth-org-acme', 'personId' => $person->id]);
});

it('tells a lead reaching the won stage as won', function () {
    $pipeline = securityTestPipeline();

    $won = $pipeline->stages()->firstOrCreate(['code' => 'won'], ['name' => 'Won', 'probability' => 100, 'sort_order' => 99]);

    $lead = Lead::create([
        'title' => 'Hub Test Lead',
        'user_id' => getDefaultAdmin()->id,
        'lead_value' => 1200,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->where('code', '!=', 'won')->value('id'),
    ]);

    $lead->update(['lead_pipeline_stage_id' => $won->id]);

    $events = hubOutbox();

    expect(array_column($events, 'type'))->toBe([
        'blueraiz.crm.lead.created.v1',
        'blueraiz.crm.lead.updated.v1',
        'blueraiz.crm.lead.won.v1',
    ]);

    expect($events[2]['data'])
        ->leadId->toBe($lead->id)
        ->stage->toBe('won')
        ->value->toEqual(1200)
        ->and($events[1]['data']['changed'])->toBe(['lead_pipeline_stage_id']);
});

it('sends the waiting events to the hub with its own token and empties the outbox', function () {
    hubTestPerson();

    test()->artisan('integrati:relay')->assertSuccessful();

    $published = collect($this->hubRequests)->filter(fn (Request $request) => $request->url() === HUB_TEST_URL.'/events')->values();

    expect($published)->toHaveCount(1)
        ->and($published[0]->header('Authorization')[0])->toBe('Bearer hub-token')
        ->and(json_decode($published[0]->body(), true)['type'])->toBe('blueraiz.crm.person.created.v1')
        ->and(hubOutbox())->toBe([]);

    $tokenRequest = collect($this->hubRequests)->first(fn (Request $request) => str_ends_with($request->url(), '/oidc/token'));

    parse_str($tokenRequest->body(), $form);

    expect($form)->grant_type->toBe('client_credentials')->client_id->toBe('crm-client')->resource->toBe(HUB_TEST_URL);
});

it('describes the CRM to the hub', function () {
    test()->artisan('integrati:push')->assertSuccessful();

    $manifest = json_decode(collect($this->hubRequests)->first(fn (Request $request) => $request->url() === HUB_TEST_URL.'/manifest')->body(), true);

    expect($manifest['app'])->toBe(['key' => 'crm', 'name' => config('integrati.app_name')])
        ->and(array_column($manifest['publishes'], 'type'))->toContain('blueraiz.crm.lead.created.v1', 'blueraiz.crm.lead.won.v1', 'blueraiz.crm.company.deleted.v1')
        ->and(array_column($manifest['consumes'], 'pattern'))->toEqualCanonicalizing(['blueraiz.noauth.app.#', 'blueraiz.noauth.organization.#', 'blueraiz.noauth.member.#'])
        ->and(array_unique(array_column($manifest['consumes'], 'path')))->toBe(['/integrati/events']);
});

it('refuses a delivery that is not signed with a subscription secret', function () {
    hubTestStatus($this->secret);

    $event = noauthHubEvent('app.enabled', 'noauth-org-forged', ['app' => 'crm']);

    hubDeliver($event, $this->secret, 'v1,'.base64_encode(random_bytes(32)))->assertUnauthorized();

    hubDeliver($event, 'whsec_'.base64_encode(random_bytes(24)))->assertUnauthorized();

    expect(OwnerOrg::where('noauth_org_id', 'noauth-org-forged')->exists())->toBeFalse();
});

it('opens a CRM organization when the CRM is turned on in NoAuth, once for a repeated delivery', function () {
    hubTestStatus($this->secret);

    $event = noauthHubEvent('app.enabled', 'noauth-org-globex', [
        'app' => 'crm',
        'organization' => ['id' => 'noauth-org-globex', 'name' => 'Globex', 'slug' => 'globex', 'status' => 'active'],
    ]);

    hubDeliver($event, $this->secret)->assertNoContent();

    hubDeliver($event, $this->secret)->assertNoContent();

    expect(OwnerOrg::where('noauth_org_id', 'noauth-org-globex')->get())
        ->toHaveCount(1)
        ->first()->name->toBe('Globex')
        ->first()->status->toBeTrue();

    hubDeliver(noauthHubEvent('app.enabled', 'noauth-org-other-app', ['app' => 'wfm']), $this->secret)->assertNoContent();

    expect(OwnerOrg::where('noauth_org_id', 'noauth-org-other-app')->exists())->toBeFalse();
});

it('closes and reopens the organization as NoAuth does', function () {
    hubTestStatus($this->secret);

    $ownerOrg = OwnerOrg::create(['name' => 'Initech', 'noauth_org_id' => 'noauth-org-initech']);

    $deliver = fn (string $type, array $data = []) => hubDeliver(noauthHubEvent($type, 'noauth-org-initech', $data), $this->secret)->assertNoContent();

    $deliver('organization.updated', ['organization' => ['id' => 'noauth-org-initech', 'name' => 'Initech Ltd', 'slug' => 'initech', 'status' => 'active']]);

    expect($ownerOrg->fresh()->name)->toBe('Initech Ltd');

    $deliver('organization.suspended');

    expect($ownerOrg->fresh())->status->toBeFalse()->deactivated_reason->toBe(OwnerOrg::DEACTIVATED_SUSPENDED);

    $deliver('organization.reactivated');

    expect($ownerOrg->fresh()->status)->toBeTrue();

    $deliver('app.disabled', ['app' => 'crm']);

    $deliver('organization.reactivated');

    expect($ownerOrg->fresh())->status->toBeFalse()->deactivated_reason->toBe(OwnerOrg::DEACTIVATED_APP_DISABLED);

    $deliver('app.enabled', ['app' => 'crm']);

    expect($ownerOrg->fresh()->status)->toBeTrue();

    $deliver('organization.deleted');

    $deliver('app.enabled', ['app' => 'crm']);

    expect($ownerOrg->fresh())->status->toBeFalse()->deactivated_reason->toBe(OwnerOrg::DEACTIVATED_DELETED);
});

it('adds and removes members who have a CRM account', function () {
    hubTestStatus($this->secret);

    $ownerOrg = OwnerOrg::create(['name' => 'Umbrella', 'noauth_org_id' => 'noauth-org-umbrella']);

    $linked = User::create(['name' => 'Linked', 'email' => 'linked@hub-test.local', 'password' => bcrypt('x'), 'status' => 1, 'view_permission' => 'global', 'role_id' => getDefaultAdmin()->role_id]);

    NoAuthIdentity::create(['user_id' => $linked->id, 'subject' => 'noauth-user-linked', 'email' => 'old-address@hub-test.local']);

    $byEmail = User::create(['name' => 'By Email', 'email' => 'by-email@hub-test.local', 'password' => bcrypt('x'), 'status' => 1, 'view_permission' => 'global', 'role_id' => getDefaultAdmin()->role_id]);

    $deliver = fn (string $type, string $userId, string $email) => hubDeliver(noauthHubEvent($type, 'noauth-org-umbrella', [
        'member' => ['userId' => $userId, 'email' => $email, 'role' => 'member'],
    ]), $this->secret)->assertNoContent();

    $deliver('member.added', 'noauth-user-linked', 'linked-new@hub-test.local');

    $deliver('member.added', 'noauth-user-unlinked', 'By-Email@hub-test.local');

    $deliver('member.added', 'noauth-user-nobody', 'nobody@hub-test.local');

    expect($ownerOrg->users()->pluck('users.id')->sort()->values()->all())->toBe(collect([$linked->id, $byEmail->id])->sort()->values()->all());

    $deliver('member.removed', 'noauth-user-linked', 'linked-new@hub-test.local');

    expect($ownerOrg->users()->pluck('users.id')->all())->toBe([$byEmail->id]);
});
