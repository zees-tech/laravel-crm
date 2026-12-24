<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('owner_orgs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('noauth_org_id')->nullable()->unique();
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        Schema::create('owner_org_users', function (Blueprint $table) {
            $table->unsignedInteger('owner_org_id');
            $table->unsignedInteger('user_id');
            $table->timestamps();

            $table->primary(['owner_org_id', 'user_id']);

            $table->foreign('owner_org_id')->references('id')->on('owner_orgs')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        /**
         * Everything the CRM held so far belongs to one organization: the one this install was
         * pinned to in NoAuth, if it was. Its users keep working as before.
         */
        $now = now();

        $ownerOrgId = DB::table('owner_orgs')->insertGetId([
            'name' => 'Default',
            'noauth_org_id' => config('noauth.organization_id') ?: null,
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('owner_org_users')->insertUsing(
            ['owner_org_id', 'user_id', 'created_at', 'updated_at'],
            DB::table('users')->selectRaw('?, id, ?, ?', [$ownerOrgId, $now, $now])
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_org_users');

        Schema::dropIfExists('owner_orgs');
    }
};
