<?php

namespace Tests\Feature;

use App\Models\JournalPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JournalManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_deactivate_and_delete_journal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.content.journal.store'), [
                'title' => 'Club Championship 2026',
                'body' => 'Details about the upcoming championship.',
                'seo_title' => 'Championship 2026',
                'seo_description' => 'Championship details',
                'seo_keywords' => 'club, championship',
                'geo_region' => 'GB-GRE',
                'geo_placename' => 'London',
            ])
            ->assertSessionHasNoErrors();

        $post = JournalPost::query()->where('title', 'Club Championship 2026')->firstOrFail();
        $this->assertEquals(1, $post->is_approved);
        $this->assertEquals(1, $post->is_active);

        // Edit
        $this->actingAs($admin)
            ->put(route('admin.content.journal.update', $post), [
                'title' => 'Club Championship 2026 Updated',
                'body' => 'Updated details.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('journal_posts', ['id' => $post->id, 'title' => 'Club Championship 2026 Updated']);

        // Toggle active
        $this->actingAs($admin)
            ->post(route('admin.content.journal.toggle', $post))
            ->assertSessionHasNoErrors();

        $this->assertEquals(0, $post->fresh()->is_active);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.content.journal.destroy', $post))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('journal_posts', ['id' => $post->id]);
    }

    public function test_subscribed_member_can_submit_journal_requiring_approval(): void
    {
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('account.journal.store'), [
                'title' => 'My Member Essay',
                'body' => 'Insights from a club member.',
                'seo_title' => 'Member Essay',
                'seo_keywords' => 'member essay',
                'geo_region' => 'GB-GRE',
                'geo_placename' => 'London',
            ])
            ->assertSessionHasNoErrors();

        $post = JournalPost::query()->where('title', 'My Member Essay')->firstOrFail();
        $this->assertEquals(0, $post->is_approved);
        $this->assertSame($member->id, $post->user_id);

        // Public journal should not show unapproved post
        $this->get(route('journal.index'))->assertDontSee('My Member Essay');

        // Admin approves post
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post(route('admin.content.journal.approve', $post))
            ->assertSessionHasNoErrors();

        $this->assertEquals(1, $post->fresh()->is_approved);

        // Now public journal shows it
        $this->get(route('journal.index'))->assertSee('My Member Essay');
    }

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function member(): User
    {
        Role::firstOrCreate(['name' => 'member']);
        $member = User::factory()->create();
        $member->assignRole('member');

        return $member;
    }
}
