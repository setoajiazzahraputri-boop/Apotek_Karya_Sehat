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

    public function test_admin_is_redirected_to_the_admin_dashboard_when_available(): void
    {
        Route::get('/test/admin-dashboard', fn () => 'admin')
            ->name('admin.dashboard');
        app('router')->getRoutes()->refreshNameLookups();

        $user = new User(['role' => 'admin']);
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

    public function test_customer_is_redirected_to_the_customer_dashboard_when_available(): void
    {
        Route::get('/test/customer-dashboard', fn () => 'pelanggan')
            ->name('pelanggan.dashboard');
        app('router')->getRoutes()->refreshNameLookups();

        $user = new User(['role' => 'pelanggan']);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => 'customer@example.com', 'password' => 'secret-password'])
            ->andReturn(true);
        Auth::shouldReceive('user')->once()->andReturn($user);

        $response = $this->post(route('login.store'), [
            'email' => 'customer@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('pelanggan.dashboard'));
    }

    public function test_customer_login_discards_an_intended_admin_url(): void
    {
        $user = new User(['role' => 'pelanggan']);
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
    }
}
