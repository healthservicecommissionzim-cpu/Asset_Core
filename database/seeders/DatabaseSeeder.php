<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Core system data - required for production
        $this->call([
            RolesAndPermissionsSeeder::class,
            HscDepartmentsSeeder::class,
            ZimbabweProvincesSeeder::class,
        ]);
        
        // Demo/test data - only for development
        // Uncomment the line below if you want sample data for testing
        // $this->call(DemoDataSeeder::class);
    }
}
