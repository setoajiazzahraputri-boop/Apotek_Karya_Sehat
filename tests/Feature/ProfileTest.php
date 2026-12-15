<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_profile_page(): void
    {
        $this->get(route('profile'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_customer_can_view_profile_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Fairuz Nur Afif Edy Putra',
            'email' => 'customer@gmail.com',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Fairuz Nur Afif Edy Putra')
            ->assertSee('customer@gmail.com')
            ->assertSee('Informasi pribadi')
            ->assertSee('Keamanan akun')
            ->assertSee('Pesanan terbaru');
    }

    public function test_admin_cannot_access_customer_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertForbidden();
    }

    public function test_existing_pelanggan_role_remains_supported(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($customer)
            ->get(route('profile'))
            ->assertOk();
    }

    public function test_customer_can_update_only_their_own_personal_information(): void
    {
        $customer = User::factory()->create([
            'name' => 'Customer Lama',
            'email' => 'customer@example.com',
            'role' => 'customer',
        ]);
        $other = User::factory()->create([
            'email' => 'other@example.com',
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->put(route('profile.update.personal'), [
                'id' => $other->id,
                'name' => 'Customer Baru',
                'email' => 'new@example.com',
                'phone' => '081234567890',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Customer Baru',
            'email' => 'new@example.com',
            'phone' => '081234567890',
        ]);
        $this->assertDatabaseMissing('users', [
            'id' => $other->id,
            'email' => 'new@example.com',
        ]);
    }

    public function test_customer_can_change_password_after_verifying_current_password(): void
    {
        $customer = User::factory()->create([
            'password' => 'old-password',
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->put(route('profile.update.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('new-password', $customer->fresh()->password));
    }

    public function test_customer_cannot_change_password_with_wrong_current_password(): void
    {
        $customer = User::factory()->create([
            'password' => 'old-password',
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->from(route('profile'))
            ->put(route('profile.update.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('current_password');
    }
}
