<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_and_updates_the_local_account_idempotently(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $email = (string) env('ADMIN_EMAIL', 'admin@apotek.test');
        $password = (string) env('ADMIN_PASSWORD', 'password123');
        $admin = User::where('email', $email)->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame(1, User::where('email', $email)->count());
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_seeded_admin_can_log_in_and_open_the_dashboard(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->post(route('login.store'), [
            'email' => (string) env('ADMIN_EMAIL', 'admin@apotek.test'),
            'password' => (string) env('ADMIN_PASSWORD', 'password123'),
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }
}
