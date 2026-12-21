<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\TableCategory;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $hall = Hall::where('slug', 'boardroom')->first();

        $category = TableCategory::firstOrCreate(
            ['name' => 'Main Dining Table'],
            [
                'standard_price' => 4500,
                'member_discount_type' => 'percent',
                'member_discount_value' => 15,
                'active' => true,
            ]
        );

        $tables = [
            ['number' => 'TBL-01', 'capacity' => 4, 'section' => 'Main Hall', 'description' => 'A central table in the main hall, ideal for a relaxed lunch or dinner service.'],
            ['number' => 'TBL-02', 'capacity' => 6, 'section' => 'Main Hall', 'description' => 'A larger table for groups and family gatherings, close to the bar.'],
            ['number' => 'TBL-03', 'capacity' => 2, 'section' => 'Window Side', 'description' => 'A quiet window table for two, overlooking the gardens.'],
        ];

        foreach ($tables as $t) {
            DiningTable::firstOrCreate(
                ['number' => $t['number']],
                [
                    'hall_id' => $hall?->id,
                    'table_category_id' => $category->id,
                    'capacity' => $t['capacity'],
                    'section' => $t['section'],
                    'description' => $t['description'],
                    'active' => true,
                ]
            );
        }

        $this->command->info('Sample dining tables seeded successfully.');
    }
}
