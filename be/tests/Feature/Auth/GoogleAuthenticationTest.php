<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_can_start_in_a_popup_window(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.test/oauth'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get('/auth/google?popup=1')
            ->assertRedirect('https://accounts.google.test/oauth')
            ->assertSessionHas('google_popup', true);
    }

    public function test_google_popup_login_notifies_opener_after_successful_authentication(): void
    {
        $googleUser = GoogleUser::fake([
            'id' => 'google-popup-123',
            'name' => 'Popup User',
            'email' => 'popup-user@example.com',
            'email_verified' => true,
        ]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->withSession(['google_popup' => true])
            ->get('/auth/google/callback');

        $response->assertOk()
            ->assertViewIs('auth.google-popup-complete')
            ->assertViewHas('success', true);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'popup-user@example.com',
            'google_id' => 'google-popup-123',
        ]);
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        $googleUser = GoogleUser::fake([
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }
}
