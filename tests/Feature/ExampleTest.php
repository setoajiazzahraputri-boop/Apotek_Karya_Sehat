<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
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
