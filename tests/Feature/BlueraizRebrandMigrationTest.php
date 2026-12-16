<?php

use Blueraiz\User\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Load the rebrand data migration fresh for each test, so it can be run against rows the test
 * itself inserts without touching the migrations table.
 */
function rebrandMigration(): object
{
    return require base_path('packages/Blueraiz/Core/src/Database/Migrations/2026_12_13_000000_rename_webkul_class_names_to_blueraiz.php');
}

function insertToken(string $tokenableType): int
{
    return DB::table('personal_access_tokens')->insertGetId([
        'tokenable_type' => $tokenableType,
        'tokenable_id' => getDefaultAdmin()->id,
        'name' => 'rebrand-test',
        'token' => hash('sha256', uniqid('rebrand', true)),
        'abilities' => '["*"]',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

afterEach(function () {
    DB::table('personal_access_tokens')->where('name', 'rebrand-test')->delete();
});

it('moves API tokens created under the Webkul namespace to the Blueraiz user model', function () {
    $id = insertToken('Webkul\User\Models\User');

    rebrandMigration()->up();

    expect(DB::table('personal_access_tokens')->where('id', $id)->value('tokenable_type'))
        ->toBe(User::class);
});

it('leaves class names that only start with the word Webkul untouched', function () {
    $id = insertToken('WebkulLegacy\Models\User');

    rebrandMigration()->up();

    expect(DB::table('personal_access_tokens')->where('id', $id)->value('tokenable_type'))
        ->toBe('WebkulLegacy\Models\User');
});

it('restores the Webkul namespace when rolled back', function () {
    $id = insertToken(User::class);

    rebrandMigration()->down();

    $rolledBack = DB::table('personal_access_tokens')->where('id', $id)->value('tokenable_type');

    /**
     * The rollback rewrites every token in the shared test database, so put them back first.
     */
    rebrandMigration()->up();

    expect($rolledBack)->toBe('Webkul\User\Models\User');
});
