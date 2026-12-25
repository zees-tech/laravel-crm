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
        /**
         * The outbox of the Integrati SDK (its PdoOutbox): events written with the change that
         * caused them, sent by `integrati:relay`.
         */
        Schema::create('integrati_outbox', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('kind', 16);
            $table->string('target', 49)->nullable();
            $table->integer('ttl_seconds')->nullable();
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->integer('attempts')->default(0);
            $table->bigInteger('next_attempt_at')->nullable();
            $table->string('last_error', 1000)->nullable();
            $table->bigInteger('failed_at')->nullable();
        });

        /**
         * Events received from the hub, so one delivered twice is handled once.
         */
        Schema::create('integrati_received_events', function (Blueprint $table) {
            $table->id();
            $table->string('source', 64);
            $table->string('event_id', 191);
            $table->string('type', 191);
            $table->timestamp('received_at')->index();

            $table->unique(['source', 'event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integrati_received_events');

        Schema::dropIfExists('integrati_outbox');
    }
};
