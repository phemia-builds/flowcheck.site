<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles, plans and the fictional demo company only. The older sample
        // organisations (OrganisationSeeder, UserSeeder, ...) use a shared
        // password and must never be seeded on a live server.
        $this->call([
            RolesAndPermissionsSeeder::class,
            PlanSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
