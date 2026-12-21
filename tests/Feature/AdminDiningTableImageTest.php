<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\TableCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDiningTableImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_dining_table_images_that_show_on_frontend(): void
    {
        Storage::fake('private');

        $hall = Hall::query()->create([
            'name' => 'The Dining Hall',
            'slug' => 'dining-hall',
            'capacity' => 40,
            'capacity_seated' => 40,
            'min_hours' => 1,
            'active' => true,
            'allows_table_bookings' => true,
        ]);

        $category = TableCategory::query()->create([
            'name' => 'Standard Table',
            'standard_price' => 4500,
        ]);

        $response = $this->actingAs($this->admin())->post(route('admin.dining-tables.store'), [
            'number' => 'TBL-09',
            'hall_id' => $hall->id,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'active' => '1',
            'image' => UploadedFile::fake()->image('main.jpg'),
            'images' => [UploadedFile::fake()->image('extra.jpg')],
        ]);

        $table = DiningTable::query()->where('number', 'TBL-09')->firstOrFail();

        $response->assertRedirect(route('admin.dining-tables.edit', $table));
        $this->assertCount(2, $table->images);

        $main = $table->heroImage();
        $this->assertNotNull($main);
        $this->assertStringStartsWith('public/tables/', $main->path);
        Storage::disk('private')->assertExists($main->path);

        $this->get(route('dining'))
            ->assertOk()
            ->assertSee(route('media.public', $main->path), false);

        $this->get(route('book.table', $table))
            ->assertOk()
            ->assertSee(route('media.public', $main->path), false);
    }

    public function test_admin_can_set_a_dining_table_description_that_shows_on_the_frontend(): void
    {
        $hall = Hall::query()->create([
            'name' => 'The Dining Hall',
            'slug' => 'dining-hall',
            'capacity' => 40,
            'capacity_seated' => 40,
            'min_hours' => 1,
            'active' => true,
            'allows_table_bookings' => true,
        ]);

        $category = TableCategory::query()->create([
            'name' => 'Standard Table',
            'standard_price' => 4500,
        ]);

        $this->actingAs($this->admin())->post(route('admin.dining-tables.store'), [
            'number' => 'TBL-11',
            'hall_id' => $hall->id,
            'table_category_id' => $category->id,
            'capacity' => 4,
            'section' => 'Window Side',
            'description' => 'A quiet window table for two, overlooking the gardens.',
            'active' => '1',
        ])->assertRedirect();

        $table = DiningTable::query()->where('number', 'TBL-11')->firstOrFail();

        $this->assertSame('A quiet window table for two, overlooking the gardens.', $table->description);

        $this->get(route('dining'))
            ->assertOk()
            ->assertSee($table->description);

        $this->get(route('book.table', $table))
            ->assertOk()
            ->assertSee($table->description);
    }

    public function test_admin_can_delete_a_dining_table_image(): void
    {
        Storage::fake('private');

        $category = TableCategory::query()->create([
            'name' => 'Standard Table',
            'standard_price' => 4500,
        ]);

        $table = DiningTable::query()->create([
            'number' => 'TBL-10',
            'table_category_id' => $category->id,
            'capacity' => 4,
            'active' => true,
        ]);

        $image = $table->images()->create([
            'path' => 'public/tables/test.webp',
            'alt_text' => 'Table TBL-10',
            'order' => 0,
        ]);

        Storage::disk('private')->put($image->path, 'image-bytes');

        $this->actingAs($this->admin())
            ->delete(route('admin.dining-tables.images.destroy', $image))
            ->assertRedirect();

        $this->assertDatabaseMissing('table_images', ['id' => $image->id]);
        Storage::disk('private')->assertMissing('public/tables/test.webp');
    }

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
