<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_login_page_shows_the_login_form_and_links(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Masuk ke Akun');
        $response->assertSee('customer@gmail.com');
        $response->assertSee(route('register'));
        $response->assertSee(route('password.request'));
    }

    public function test_login_validates_required_fields(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => '',
            'password' => '',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_invalid_credentials_return_an_error(): void
    {
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => 'unknown@example.com', 'password' => 'wrong-password'])
            ->andReturn(false);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_admin_is_redirected_to_the_admin_dashboard(): void
    {
        Route::get('/test/admin-dashboard', fn () => 'admin')
            ->name('admin.dashboard');
        app('router')->getRoutes()->refreshNameLookups();

        $user = new User(['role' => User::ROLE_ADMIN]);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => 'admin@example.com', 'password' => 'secret-password'])
            ->andReturn(true);
        Auth::shouldReceive('user')->once()->andReturn($user);

        $response = $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_is_redirected_to_the_homepage(): void
    {
        $user = new User(['role' => User::ROLE_CUSTOMER]);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => 'customer@example.com', 'password' => 'secret-password'])
            ->andReturn(true);
        Auth::shouldReceive('user')->once()->andReturn($user);

        $response = $this->post(route('login.store'), [
            'email' => 'customer@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('home'));
    }

    public function test_customer_login_discards_an_intended_admin_url(): void
    {
        $user = new User(['role' => User::ROLE_CUSTOMER]);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => 'customer@example.com', 'password' => 'secret-password'])
            ->andReturn(true);
        Auth::shouldReceive('user')->once()->andReturn($user);

        $response = $this->withSession([
            'url.intended' => route('admin.dashboard'),
        ])->post(route('login.store'), [
            'email' => 'customer@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionMissing('url.intended');
    }

    public function test_role_customer_middleware_allows_customers_and_rejects_admins(): void
    {
        Route::middleware(['auth', 'role:customer'])
            ->get('/test/customer-only', fn () => 'customer');

        $this->actingAs(new User(['role' => User::ROLE_CUSTOMER]))
            ->get('/test/customer-only')
            ->assertOk()
            ->assertSeeText('customer');

        $this->actingAs(new User(['role' => User::ROLE_ADMIN]))
            ->get('/test/customer-only')
            ->assertForbidden();
    }
}
