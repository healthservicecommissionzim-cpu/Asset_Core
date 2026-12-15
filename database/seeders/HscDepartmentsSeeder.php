<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use Illuminate\Database\Seeder;

class HscDepartmentsSeeder extends Seeder
{
    /**
     * Seed all HSC departments
     */
    public function run(): void
    {
        // Get or create Head Office branch
        $hq = Branch::firstOrCreate(
            ['code' => 'HQ'],
            ['name' => 'Head Office']
        );

        $departments = [
            ['code' => 'HCDM', 'name' => 'Human Capital Development & Management'],
            ['code' => 'SPPM', 'name' => 'Strategic Planning & Programme Management'],
            ['code' => 'CSIR', 'name' => 'Conditions of Service & Industrial Relations'],
            ['code' => 'SUPP', 'name' => 'Support Services'],
            ['code' => 'PAID', 'name' => 'Performance Audit and Inspectorate'],
            ['code' => 'LPCA', 'name' => 'Legal, Protocol & Corporate Affairs'],
            ['code' => 'ICTIM', 'name' => 'ICT, Innovation and Modernisation'],
            ['code' => 'IARM', 'name' => 'Internal Audit and Risk Management'],
            ['code' => 'PCO', 'name' => 'Provincial Coordinating Office'],
            ['code' => 'PROC', 'name' => 'Procurement Management'],
            ['code' => 'CACC', 'name' => 'Communication, Advocacy & Content Creation'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(
                ['code' => $dept['code'], 'branch_id' => $hq->id],
                ['name' => $dept['name']]
            );
        }

        $this->command->info('✓ Created ' . count($departments) . ' HSC departments');
    }
}
