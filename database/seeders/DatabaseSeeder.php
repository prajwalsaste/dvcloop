<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CoreCatalogSeeder::class);

        if (!app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
