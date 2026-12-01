<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_accounts_have_clear_role_names_and_reseeding_preserves_existing_passwords(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@smartwaste.com',
            'password' => Hash::make('keep-this-password'),
        ]);

        $this->seed(UserSeeder::class);

        $this->assertSame('KCCA Operations Administrator', $admin->fresh()->name);
        $this->assertTrue(Hash::check('keep-this-password', $admin->fresh()->password));
        $this->assertDatabaseHas('users', [
            'email' => 'collector@smartwaste.com',
            'name' => 'Kampala Collection Officer',
            'role' => 'collector',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'resident@smartwaste.com',
            'name' => 'Central Kampala Resident',
            'role' => 'resident',
        ]);
    }

    public function test_login_screen_has_keyboard_skip_navigation(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Skip to sign-in form');
    }

    public function test_auth_screens_summarize_validation_errors(): void
    {
        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), [
                'email' => 'not-an-email',
                'password' => '',
            ])
            ->assertOk()
            ->assertSee('Please correct the following before continuing');
    }
}
