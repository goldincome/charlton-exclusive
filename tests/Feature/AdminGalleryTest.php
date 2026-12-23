<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Hall;
use App\Models\TableCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_gallery_with_photos_that_show_on_home_and_gallery_pages(): void
    {
        Storage::fake('private');

        $this->actingAs($this->admin())
            ->post(route('admin.gallery.albums.store'), [
                'name' => 'Winter Gala',
                'description' => 'A night to remember',
                'visibility' => 'public',
                'photos' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.png')],
            ])
            ->assertSessionHasNoErrors();

        $album = GalleryAlbum::query()->where('name', 'Winter Gala')->firstOrFail();
        $this->assertSame('winter-gala', $album->slug);
        $this->assertCount(2, $album->photos);

        $photo = $album->photos->first();
        Storage::disk('private')->assertExists($photo->path);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('gallery.thumb', $photo), false);

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Winter Gala')
            ->assertSee(route('gallery.album', 'winter-gala'), false);

        $this->get(route('gallery.album', 'winter-gala'))
            ->assertOk()
            ->assertSee(route('gallery.thumb', $photo), false);
    }

    public function test_members_only_photos_do_not_show_on_home_page_for_guests(): void
    {
        Storage::fake('private');

        $this->actingAs($this->admin())
            ->post(route('admin.gallery.albums.store'), [
                'name' => 'Private Dinner',
                'visibility' => 'members_only',
                'photos' => [UploadedFile::fake()->image('secret.jpg')],
            ]);

        $photo = GalleryPhoto::query()->firstOrFail();
        $this->assertSame('members_only', $photo->visibility);

        auth()->logout();

        $this->get(route('home'))->assertOk()->assertDontSee(route('gallery.thumb', $photo), false);
    }

    public function test_admin_can_upload_more_photos_and_delete_gallery(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $album = GalleryAlbum::query()->create(['name' => 'Summer', 'slug' => 'summer']);

        $this->actingAs($admin)
            ->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('Summer');

        $this->actingAs($admin)
            ->post(route('admin.gallery.upload', $album), [
                'photos' => [UploadedFile::fake()->image('a.jpg')],
                'visibility' => 'public',
            ])
            ->assertSessionHasNoErrors();

        $photo = $album->photos()->firstOrFail();

        $this->get(route('admin.gallery.albums.show', $album))->assertOk()->assertSee('Summer');

        $this->delete(route('admin.gallery.albums.destroy', $album))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseMissing('gallery_albums', ['id' => $album->id]);
        $this->assertDatabaseMissing('gallery_photos', ['id' => $photo->id]);
        Storage::disk('private')->assertMissing($photo->path);
    }

    public function test_non_admin_cannot_manage_gallery(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.gallery.index'))
            ->assertForbidden();
    }

    public function test_home_page_shows_dining_tables_instead_of_upcoming_events(): void
    {
        $hall = Hall::query()->create([
            'name' => 'The Dining Hall', 'slug' => 'dining-hall', 'capacity' => 40, 'capacity_seated' => 40,
            'min_hours' => 1, 'active' => true, 'allows_table_bookings' => true,
        ]);
        $category = TableCategory::query()->create(['name' => 'Window Table', 'standard_price' => 4500]);
        $table = DiningTable::query()->create([
            'number' => 'TBL-77', 'hall_id' => $hall->id, 'table_category_id' => $category->id,
            'capacity' => 6, 'active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Upcoming')
            ->assertSee('Table TBL-77')
            ->assertSee(route('book.table', $table), false)
            ->assertSee(route('dining'), false);
    }

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
