<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\TableCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiningTableSlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_dining_page_links_to_tables_by_slug(): void
    {
        [$table] = $this->makeBookableTable('TBL-01');

        $response = $this->get(route('dining'));

        $response->assertOk();
        $response->assertSee(route('book.table', $table), false);
        $response->assertSee('/book/table/tbl-01', false);
        $response->assertDontSee('/book/table/'.$table->id, false);
    }

    public function test_slug_is_generated_from_number(): void
    {
        [$table] = $this->makeBookableTable('Window Side 02');

        $this->assertSame('window-side-02', $table->slug);
    }

    public function test_slug_generation_avoids_collisions(): void
    {
        [, $category, $hall] = $this->makeBookableTable('TBL-01');

        $second = DiningTable::create([
            'number' => 'TBL 01',
            'hall_id' => $hall->id,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'active' => true,
        ]);

        $this->assertSame('tbl-01-2', $second->slug);
    }

    public function test_booking_form_resolves_table_by_slug_and_id(): void
    {
        [$table] = $this->makeBookableTable('TBL-01');

        $this->get(route('book.table', ['table' => $table->slug]))->assertOk();
        $this->get(route('book.table', ['table' => $table->id]))->assertOk();
    }

    /**
     * @return array{0: DiningTable, 1: TableCategory, 2: Hall}
     */
    private function makeBookableTable(string $number): array
    {
        $hall = Hall::create([
            'name' => 'The Dining Hall',
            'slug' => 'dining-hall',
            'capacity' => 40,
            'capacity_seated' => 40,
            'min_hours' => 1,
            'active' => true,
            'allows_table_bookings' => true,
        ]);

        $category = TableCategory::create([
            'name' => 'Standard Table',
            'standard_price' => 4500,
        ]);

        $table = DiningTable::create([
            'number' => $number,
            'hall_id' => $hall->id,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'active' => true,
        ]);

        return [$table, $category, $hall];
    }
}
