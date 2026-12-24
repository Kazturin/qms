<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application with a complete demo dataset:
     * roles, users, services, operator-service bindings and tickets.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            ServiceSeeder::class,
            UserSeeder::class,
            OperatorServiceSeeder::class,
            TicketSeeder::class,
        ]);
    }
}