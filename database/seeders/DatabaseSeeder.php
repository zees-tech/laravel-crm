<?php

namespace Database\Seeders;

use Blueraiz\Installer\Database\Seeders\DatabaseSeeder as BlueraizDatabaseSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call(BlueraizDatabaseSeeder::class);
    }
}
