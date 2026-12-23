<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_profile(): void
    {
        $this->get(route('account.profile.edit'))->assertRedirect(route('login'));
    }

    public function test_member_sees_profile_and_sidebar_link(): void
    {
        $user = User::factory()->create(['name' => 'Jane Member', 'phone' => '0123456789']);

        $this->actingAs($user)
            ->get(route('account.profile.edit'))
            ->assertOk()
            ->assertSee('Jane Member')
            ->assertSee('0123456789')
            ->assertSee(route('account.profile.edit'), false);
    }

    public function test_member_can_update_profile(): void
    {
        $user = User::factory()->create(['email' => 'original@example.com']);

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'phone' => '07000 000000',
                'address_line_1' => '1 High Street',
                'city' => 'London',
                'postcode' => 'SE7 7AA',
                'date_of_birth' => '1980-05-01',
            ])
            ->assertRedirect(route('account.profile.edit'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('original@example.com', $user->email);
        $this->assertSame('London', $user->city);
        $this->assertSame('1980-05-01', $user->date_of_birth->toDateString());
    }

    public function test_email_is_shown_read_only(): void
    {
        $user = User::factory()->create(['email' => 'original@example.com']);

        $this->actingAs($user)
            ->get(route('account.profile.edit'))
            ->assertOk()
            ->assertSee('original@example.com')
            ->assertSee('Email address cannot be changed.')
            ->assertDontSee('name="email"', false);
    }

    public function test_member_can_change_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password-1')]);

        $this->actingAs($user)
            ->put(route('account.profile.password'), [
                'current_password' => 'old-password-1',
                'password' => 'new-password-2',
                'password_confirmation' => 'new-password-2',
            ])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-2', $user->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password-1')]);

        $this->actingAs($user)
            ->put(route('account.profile.password'), [
                'current_password' => 'wrong',
                'password' => 'new-password-2',
                'password_confirmation' => 'new-password-2',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));
    }
}
