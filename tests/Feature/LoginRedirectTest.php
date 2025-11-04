<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_posts_redirects_to_filament_dashboard()
    {
        // Create a user with a known password
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);

        // Post to the login route and assert it redirects to the Filament dashboard
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('filament.admin.pages.dashboard'));
    }
}
