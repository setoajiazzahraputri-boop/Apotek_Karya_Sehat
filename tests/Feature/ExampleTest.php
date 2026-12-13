<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_homepage_displays_landing_sections_and_fallback_medicines(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pelayanan Kefarmasian Modern')
            ->assertSee('Informasi Apotek &amp; Layanan Utama', false)
            ->assertSee('Katalog Obat Pilihan')
            ->assertSee('Paracetamol 500 mg / Strip')
            ->assertSee('Masuk / Daftar');
    }

    public function test_homepage_search_filters_the_catalog(): void
    {
        $this->get('/?q=Vitamin')
            ->assertOk()
            ->assertSee('Vitamin C 1000 mg')
            ->assertDontSee('Paracetamol 500 mg / Strip');
    }

    public function test_homepage_category_filter_shows_matching_medicines(): void
    {
        $this->get('/?kategori=Obat%20Resep')
            ->assertOk()
            ->assertSee('Amoxicillin 500 mg / Strip')
            ->assertDontSee('Vitamin C 1000 mg');
    }

    public function test_authenticated_users_see_their_name_in_the_navigation(): void
    {
        $user = new User(['name' => 'Fairuz Nur Afif Edy Putra']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Fairuz Nur Afif Edy Putra')
            ->assertDontSee('Masuk / Daftar');
    }

    public function test_the_registration_page_returns_a_successful_response(): void
    {
        $response = $this->get('/daftar');

        $response->assertOk();
        $response->assertSee('Buat Akun');
        $response->assertSee('Daftar', false);
    }

    public function test_the_registration_form_validates_required_fields(): void
    {
        $response = $this->from('/daftar')->post('/daftar', [
            'name' => '',
            'email' => 'bukan-email',
            'password' => 'pendek',
        ]);

        $response->assertRedirect('/daftar');
        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }
}
