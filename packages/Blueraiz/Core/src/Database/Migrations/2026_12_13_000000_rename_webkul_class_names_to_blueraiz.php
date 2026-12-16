<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns that store fully qualified model class names. The code moved from the `Webkul\`
     * namespace to `Blueraiz\`, so rows written before the rebrand must follow it or they stop
     * resolving to a model (for example, API tokens would no longer find their user).
     *
     * @var array<string, string>
     */
    protected array $columns = [
        'personal_access_tokens' => 'tokenable_type',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->rewrite('Webkul\\', 'Blueraiz\\');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->rewrite('Blueraiz\\', 'Webkul\\');
    }

    /**
     * Replace the namespace prefix in every known class name column.
     */
    protected function rewrite(string $from, string $to): void
    {
        foreach ($this->columns as $table => $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            /**
             * The backslash is left out of the LIKE pattern because databases disagree on whether
             * it escapes; the exact prefix is checked in PHP instead.
             */
            DB::table($table)
                ->where($column, 'like', rtrim($from, '\\').'%')
                ->orderBy('id')
                ->each(function ($row) use ($table, $column, $from, $to) {
                    if (! str_starts_with($row->{$column}, $from)) {
                        return;
                    }

                    DB::table($table)
                        ->where('id', $row->id)
                        ->update([$column => $to.substr($row->{$column}, strlen($from))]);
                });
        }
    }
};
