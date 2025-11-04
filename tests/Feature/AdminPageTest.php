<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_redirects_to_filament_login_for_guests()
    {
        // The auth middleware sends guests to the app's 'login' route first.
        // We keep a GET /login redirect that forwards to Filament's admin
        // login, so assert the immediate redirect is to route('login') and
        // that visiting route('login') eventually redirects to Filament.

        $response = $this->get('/admin');
        $response->assertRedirect(route('login'));

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertRedirect(route('filament.admin.auth.login'));
    }
}
