<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting Amaniya Job Platform Database Seeding...');
        $this->command->info('');

        // First, set up roles and permissions
        $this->call(RolesAndPermissionsSeeder::class);

        // Seed development data first in local environment so dependent seeders have data
        if (app()->environment('local')) {
            $this->call(DevelopmentDataSeeder::class);
        }

        // Create HR Company user account
        $this->call(HRCompanySeeder::class);

        // Update companies with new contact fields
        $this->call(UpdateCompanyContactFieldsSeeder::class);

        // Seed UAE workers (always run this seeder)
        $this->call(UAEWorkersSeeder::class);

        $this->command->info('');
        $this->command->info('🎉 Database seeding completed successfully!');
    }
}
