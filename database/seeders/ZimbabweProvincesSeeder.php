<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Location;
use Illuminate\Database\Seeder;

class ZimbabweProvincesSeeder extends Seeder
{
    /**
     * Seed Zimbabwe provinces as locations
     */
    public function run(): void
    {
        // Get or create Head Office branch
        $hq = Branch::firstOrCreate(
            ['code' => 'HQ'],
            ['name' => 'Head Office']
        );

        $provinces = [
            'Bulawayo',
            'Harare',
            'Manicaland',
            'Mashonaland Central',
            'Mashonaland East',
            'Mashonaland West',
            'Masvingo',
            'Matabeleland North',
            'Matabeleland South',
            'Midlands',
        ];

        foreach ($provinces as $province) {
            Location::firstOrCreate(
                [
                    'branch_id' => $hq->id,
                    'name' => $province,
                    'parent_id' => null,
                ],
                [
                    'type' => 'site',
                ]
            );
        }

        $this->command->info('✓ Created ' . count($provinces) . ' Zimbabwe provinces');
    }
}
