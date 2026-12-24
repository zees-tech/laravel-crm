<?php

use Blueraiz\Tenancy\Models\OwnerOrg;
use Blueraiz\Tenancy\Scopes\OwnerOrgScope;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Blueraiz\User\Models\Role;
use Blueraiz\User\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * An org-owned model of the tests' own, standing in for the CRM's models until they are made
 * org-owned: it checks the scope, and that the organization is known before route model binding.
 */
class TenancyTestNote extends Model
{
    protected $table = 'tenancy_test_notes';

    public $timestamps = false;

    protected $guarded = [];
}

function tenancyTestOrg(string $name, bool $active = true): OwnerOrg
{
    return OwnerOrg::create(['name' => 'Tenancy Test '.$name, 'status' => $active]);
}

function tenancyTestUser(string $email, ?OwnerOrg ...$ownerOrgs): User
{
    $role = Role::query()->where('permission_type', 'all')->first()
        ?? Role::create(['name' => 'Administrator', 'description' => 'Administrator role', 'permission_type' => 'all']);

    $user = User::create([
        'name' => 'Tenancy Tester',
        'email' => $email,
        'password' => bcrypt('secret-password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => $role->id,
    ]);

    /**
     * Only the organizations the test names, whatever the user joined on creation.
     */
    $user->ownerOrgs()->sync(collect($ownerOrgs)->filter()->pluck('id'));

    return $user;
}

beforeEach(function () {
    Schema::dropIfExists('tenancy_test_notes');

    Schema::create('tenancy_test_notes', function (Blueprint $table) {
        $table->increments('id');
        $table->unsignedInteger('owner_org_id')->nullable();
        $table->string('body');
    });

    OwnerOrgScope::applyTo(TenancyTestNote::class);

    Route::middleware('web')->get('_tenancy-test/current', fn () => response()->json([
        'owner_org_id' => app(OwnerOrgContext::class)->id(),
    ]));

    Route::middleware('web')->get('_tenancy-test/notes/{note}', fn (TenancyTestNote $note) => $note->body);
});

afterEach(function () {
    Schema::dropIfExists('tenancy_test_notes');

    User::query()->where('email', 'like', '%@tenancy-test.local')->delete();

    OwnerOrg::query()->where('name', 'like', 'Tenancy Test %')->delete();
});

it('starts with a default organization', function () {
    expect(OwnerOrg::query()->where('name', 'Default')->exists())->toBeTrue();
});

it('opens the signed-in user\'s organization', function () {
    $acme = tenancyTestOrg('Acme');

    $user = tenancyTestUser('pat@tenancy-test.local', $acme);

    test()->actingAs($user, 'user')
        ->getJson('_tenancy-test/current')
        ->assertOk()
        ->assertJson(['owner_org_id' => $acme->id])
        ->assertSessionHas(OwnerOrgContext::SESSION_KEY, $acme->id);
});

it('keeps the organization chosen at sign-in while the user belongs to it', function () {
    $acme = tenancyTestOrg('Acme');

    $globex = tenancyTestOrg('Globex');

    $user = tenancyTestUser('pat@tenancy-test.local', $acme, $globex);

    test()->actingAs($user, 'user')
        ->withSession([OwnerOrgContext::SESSION_KEY => $globex->id])
        ->getJson('_tenancy-test/current')
        ->assertJson(['owner_org_id' => $globex->id]);
});

it('does not open an organization the user does not belong to or that is deactivated', function () {
    $acme = tenancyTestOrg('Acme');

    $globex = tenancyTestOrg('Globex');

    $initech = tenancyTestOrg('Initech', false);

    $user = tenancyTestUser('pat@tenancy-test.local', $acme, $initech);

    foreach ([$globex, $initech] as $other) {
        test()->actingAs($user, 'user')
            ->withSession([OwnerOrgContext::SESSION_KEY => $other->id])
            ->getJson('_tenancy-test/current')
            ->assertJson(['owner_org_id' => $acme->id])
            ->assertSessionHas(OwnerOrgContext::SESSION_KEY, $acme->id);
    }
});

it('signs out a user who belongs to no active organization', function () {
    $user = tenancyTestUser('pat@tenancy-test.local', tenancyTestOrg('Initech', false));

    test()->actingAs($user, 'user')
        ->get(route('admin.dashboard.index'))
        ->assertRedirect(route('admin.session.create'))
        ->assertSessionHas('error', trans('admin::app.users.no-organization'));

    expect(auth()->guard('user')->check())->toBeFalse();

    test()->actingAs($user, 'user')
        ->getJson('_tenancy-test/current')
        ->assertForbidden();
});

it('adds a user to the organization while the CRM serves only one', function () {
    $default = OwnerOrg::query()->sole();

    $user = tenancyTestUser('pat@tenancy-test.local');

    expect($user->ownerOrgs()->count())->toBe(0);

    test()->actingAs($user, 'user')
        ->getJson('_tenancy-test/current')
        ->assertJson(['owner_org_id' => $default->id]);

    expect($user->ownerOrgs()->pluck('owner_orgs.id')->all())->toBe([$default->id]);
});

it('adds a new user to the organization they are created in', function () {
    $acme = tenancyTestOrg('Acme');

    $user = app(OwnerOrgContext::class)->runAs($acme, fn () => User::create([
        'name' => 'Created In Acme',
        'email' => 'created@tenancy-test.local',
        'password' => bcrypt('secret-password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => getDefaultAdmin()->role_id,
    ]));

    expect($user->ownerOrgs()->pluck('owner_orgs.id')->all())->toBe([$acme->id]);
});

it('keeps an org-owned model to the current organization', function () {
    $acme = tenancyTestOrg('Acme');

    $globex = tenancyTestOrg('Globex');

    $context = app(OwnerOrgContext::class);

    $context->runAs($acme, fn () => TenancyTestNote::create(['body' => 'acme note']));

    $context->runAs($globex, fn () => TenancyTestNote::create(['body' => 'globex note']));

    expect($context->runAs($acme, fn () => TenancyTestNote::pluck('body')->all()))->toBe(['acme note'])
        ->and($context->runAs($globex, fn () => TenancyTestNote::pluck('body')->all()))->toBe(['globex note'])
        ->and(TenancyTestNote::where('body', 'acme note')->value('owner_org_id'))->toBe($acme->id)
        ->and($context->id())->toBeNull()
        ->and(TenancyTestNote::count())->toBe(2);
});

it('does not find another organization\'s record from the URL', function () {
    $acme = tenancyTestOrg('Acme');

    $globex = tenancyTestOrg('Globex');

    $globexNote = app(OwnerOrgContext::class)->runAs($globex, fn () => TenancyTestNote::create(['body' => 'globex note']));

    $acmeNote = app(OwnerOrgContext::class)->runAs($acme, fn () => TenancyTestNote::create(['body' => 'acme note']));

    $user = tenancyTestUser('pat@tenancy-test.local', $acme);

    /**
     * No organization is current before the request: the record must be looked up after the
     * middleware has set one.
     */
    expect(app(OwnerOrgContext::class)->id())->toBeNull();

    test()->actingAs($user, 'user')->get("_tenancy-test/notes/{$globexNote->id}")->assertNotFound();

    app(OwnerOrgContext::class)->set(null);

    test()->actingAs($user, 'user')->get("_tenancy-test/notes/{$acmeNote->id}")->assertOk()->assertSee('acme note');
});

it('adds an organization from the console', function () {
    test()->artisan('tenancy:create-org', ['name' => 'Tenancy Test Umbrella', '--noauth-org' => 'tenancy-test-umbrella'])
        ->assertSuccessful();

    expect(OwnerOrg::where('noauth_org_id', 'tenancy-test-umbrella')->value('name'))->toBe('Tenancy Test Umbrella');

    test()->artisan('tenancy:create-org', ['name' => 'Tenancy Test Again', '--noauth-org' => 'tenancy-test-umbrella'])
        ->assertFailed();
});
