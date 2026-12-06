<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * There is no mandatory initial data and no default accounts. In local
     * development, `php artisan db:seed` loads the fictitious demo data
     * (DemoSeeder refuses to run in any other environment).
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
