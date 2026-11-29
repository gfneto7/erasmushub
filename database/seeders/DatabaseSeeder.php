<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder order matters: guides depend on users, categories, and destinations
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            GuideSeeder::class,
            CountryAndCitySeeder::class,
        ]);
    }
}