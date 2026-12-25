<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('owner_orgs', function (Blueprint $table) {
            /**
             * Why a deactivated organization is: so that NoAuth reactivating it opens it again
             * only when NoAuth was the one that closed it.
             */
            $table->string('deactivated_reason', 32)->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('owner_orgs', function (Blueprint $table) {
            $table->dropColumn('deactivated_reason');
        });
    }
};
