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

    public function test_homepage_search_submits_to_the_medicine_catalog(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('katalog.index'), false)
            ->assertSee('name="search"', false);
    }

    public function test_medicine_catalog_shows_all_fallback_products_and_active_navigation(): void
    {
        $this->get('/daftar-obat')
            ->assertOk()
            ->assertSee('Daftar &amp; Pencarian Obat', false)
            ->assertSee('navigation-link-active', false)
            ->assertSee('Cari obat bebas, vitamin, atau obat resep dokter dengan informasi stok terkini.')
            ->assertSee('Menampilkan 6 produk obat')
            ->assertSee('Paracetamol 500 mg / Strip')
            ->assertSee('Wajib Resep')
            ->assertSee('medicine-type-prescription', false)
            ->assertSee('Azithromycin 500 mg / Strip')
            ->assertSee('Ibuprofen 400 mg / Strip')
            ->assertSee(route('obat.detail', ['slug' => 'amoxicillin-500-mg']), false);
    }

    public function test_medicine_catalog_filters_by_category_type_and_stock(): void
    {
        $this->get('/daftar-obat?kategori=antibiotik-infeksi&jenis=resep&tersedia=1')
            ->assertOk()
            ->assertSee('Menampilkan 2 produk obat')
            ->assertSee('Amoxicillin 500 mg / Strip')
            ->assertSee('Azithromycin 500 mg / Strip')
            ->assertSee('Rp 37.500')
            ->assertSee('Antibiotik penisilin')
            ->assertSee('Antibiotik makrolida')
            ->assertDontSee('Paracetamol 500 mg / Strip')
            ->assertDontSee('Ibuprofen 400 mg / Strip');
    }

    public function test_medicine_catalog_search_filters_by_indication(): void
    {
        $this->get('/daftar-obat?search=nyeri')
            ->assertOk()
            ->assertSee('Paracetamol 500 mg / Strip')
            ->assertSee('Ibuprofen 400 mg / Strip')
            ->assertDontSee('Sirup Batuk Herbal');
    }

    public function test_medicine_catalog_availability_filter_hides_out_of_stock_products(): void
    {
        $this->get('/daftar-obat?tersedia=1')
            ->assertOk()
            ->assertSee('Menampilkan 5 produk obat')
            ->assertDontSee('Ibuprofen 400 mg / Strip');
    }

    public function test_medicine_catalog_category_state_displays_labels_and_out_of_stock_state(): void
    {
        $this->get('/daftar-obat?kategori=demam-nyeri')
            ->assertOk()
            ->assertSee('Temukan obat pereda demam dan pereda nyeri beserta status stoknya.')
            ->assertSee('Ketik nama obat (misal: Paracetamol)...')
            ->assertSee('Menampilkan 2 produk obat')
            ->assertSee('Penurun demam')
            ->assertSee('Pereda nyeri &amp; radang', false)
            ->assertSee('Obat Bebas')
            ->assertSee('Rp 16.500')
            ->assertSee('Lihat Detail')
            ->assertSee('<button class="detail-unavailable" type="button" disabled>Stok Habis</button>', false);
    }

    public function test_medicine_catalog_uses_a_category_specific_subtitle(): void
    {
        $this->get('/daftar-obat?kategori=vitamin-suplemen')
            ->assertOk()
            ->assertSee('Jaga daya tahan tubuh dengan pilihan vitamin dan suplemen terpercaya.')
            ->assertSee('Vitamin &amp; Suplemen', false);
    }

    public function test_medicine_catalog_preserves_filter_state_and_hides_unavailable_category_products(): void
    {
        $this->get('/daftar-obat?kategori=demam-nyeri&jenis=bebas&tersedia=1')
            ->assertOk()
            ->assertSee('name="kategori" value="demam-nyeri" checked', false)
            ->assertSee('name="jenis" value="bebas" checked', false)
            ->assertSee('name="tersedia" value="1" checked', false)
            ->assertSee('type="hidden" name="kategori" value="demam-nyeri"', false)
            ->assertSee('type="hidden" name="jenis" value="bebas"', false)
            ->assertSee('type="hidden" name="tersedia" value="1"', false)
            ->assertSee('Menampilkan 1 produk obat')
            ->assertSee('Paracetamol 500 mg / Strip')
            ->assertDontSee('Ibuprofen 400 mg / Strip')
            ->assertSee('href="' . route('katalog.index') . '"', false);
    }

    public function test_medicine_catalog_displays_all_four_dynamic_category_states(): void
    {
        $states = [
            'semua' => [
                'Semua Kategori',
                'Cari obat bebas, vitamin, atau obat resep dokter dengan informasi stok terkini.',
                'Menampilkan 6 produk obat',
            ],
            'demam-nyeri' => [
                'Demam &amp; Nyeri',
                'Temukan obat pereda demam dan pereda nyeri beserta status stoknya.',
                'Menampilkan 2 produk obat',
            ],
            'vitamin-suplemen' => [
                'Vitamin &amp; Suplemen',
                'Jaga daya tahan tubuh dengan pilihan vitamin dan suplemen terpercaya.',
                'Menampilkan 1 produk obat',
            ],
            'antibiotik-infeksi' => [
                'Antibiotik &amp; Infeksi',
                'Pilihan antibiotik resmi dengan pengawasan dan verifikasi resep Apoteker.',
                'Menampilkan 2 produk obat',
            ],
            'batuk-flu' => [
                'Batuk &amp; Flu',
                'Redakan gejala batuk dan flu dengan obat yang aman dan teruji.',
                'Menampilkan 1 produk obat',
            ],
        ];

        foreach ($states as $category => [$title, $subtitle, $count]) {
            $this->get('/daftar-obat?kategori=' . $category)
                ->assertOk()
                ->assertSee($title, false)
                ->assertSee($subtitle)
                ->assertSee($count);
        }
    }

    public function test_medicine_catalog_search_and_empty_state_keep_the_reset_route_clean(): void
    {
        $this->get('/daftar-obat?search=Azithromycin&kategori=antibiotik-infeksi')
            ->assertOk()
            ->assertSee('Azithromycin 500 mg / Strip')
            ->assertDontSee('Amoxicillin 500 mg / Strip');

        $this->get('/daftar-obat?search=tidak-ada-obat&kategori=batuk-flu&jenis=bebas&tersedia=1')
            ->assertOk()
            ->assertSee('Obat tidak ditemukan. Coba ubah kata kunci atau filter pencarian.')
            ->assertSee('href="' . route('katalog.index') . '"', false)
            ->assertSee('name="kategori" value="batuk-flu"', false);
    }

    public function test_homepage_and_catalog_detail_links_open_the_matching_medicine(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('obat.detail', ['slug' => 'paracetamol-500-mg']), false);

        $this->get('/daftar-obat')
            ->assertOk()
            ->assertSee(route('obat.detail', ['slug' => 'vitamin-c-1000-mg']), false);
    }

    public function test_medicine_detail_displays_dynamic_information_and_prescription_pickup(): void
    {
        $this->get('/obat/amoxicillin-500-mg')
            ->assertOk()
            ->assertSee('navigation-link-active', false)
            ->assertSee('Navigasi Cepat')
            ->assertSee('Hubungi Kami')
            ->assertSee('Amoxicillin 500 mg / Strip')
            ->assertSee('Tersedia (18 Strip)')
            ->assertSee('Wajib Resep Dokter')
            ->assertSee('Hanya Ambil di Apotek')
            ->assertSee('Kemasan Strip · 10 Kaplet Salut Selaput')
            ->assertSee('Dosis &amp; Aturan Pakai', false)
            ->assertSee('Perhatian Kefarmasian')
            ->assertSee('Pengambilan di Apotek (Pick Up)')
            ->assertSee('https://wa.me/628112607114?text=Halo%20Apoteker', false);
    }

    public function test_medicine_detail_clamps_quantity_and_calculates_subtotal(): void
    {
        $this->get('/obat/amoxicillin-500-mg?qty=2')
            ->assertOk()
            ->assertSee('Subtotal (2 strip)')
            ->assertSee('Rp 33.000')
            ->assertSee(route('obat.detail', ['slug' => 'amoxicillin-500-mg', 'qty' => 3]), false);

        $this->get('/obat/amoxicillin-500-mg?qty=99')
            ->assertOk()
            ->assertSee('Subtotal (18 strip)')
            ->assertSee('Rp 297.000');
    }

    public function test_medicine_detail_returns_a_404_for_unknown_slugs(): void
    {
        $this->get('/obat/medicine-not-found')->assertNotFound();
    }

    public function test_every_fallback_medicine_has_a_detail_route(): void
    {
        foreach ([
            'paracetamol-500-mg',
            'ibuprofen-400-mg',
            'vitamin-c-1000-mg',
            'amoxicillin-500-mg',
            'azithromycin-500-mg',
            'sirup-batuk-herbal',
        ] as $slug) {
            $this->get('/obat/' . $slug)->assertOk();
        }
    }

    public function test_out_of_stock_medicine_detail_disables_purchase(): void
    {
        $this->get('/obat/ibuprofen-400-mg')
            ->assertOk()
            ->assertSee('Stok Habis')
            ->assertSee('Obat Bebas')
            ->assertSee('<button class="medicine-cart-button medicine-cart-disabled" type="button" disabled>Stok Habis</button>', false)
            ->assertDontSee('name="slug" value="ibuprofen-400-mg"', false);
    }

    public function test_adding_a_medicine_to_the_cart_updates_session_and_flashes_confirmation(): void
    {
        $this->post(route('keranjang.tambah'), [
            'slug' => 'amoxicillin-500-mg',
            'qty' => 2,
        ])
            ->assertRedirect(route('obat.detail', ['slug' => 'amoxicillin-500-mg', 'qty' => 2]))
            ->assertSessionHas('cart.amoxicillin-500-mg', [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'price' => 16500,
                'qty' => 2,
                'image' => 'images/apotek/landing-amoxicillin.png',
            ])
            ->assertSessionHas('success', 'Amoxicillin 500 mg / Strip berhasil ditambahkan ke keranjang.');

        $this->get('/obat/amoxicillin-500-mg?qty=2')
            ->assertOk()
            ->assertSee('detail-alert-success', false)
            ->assertSee('Amoxicillin 500 mg / Strip berhasil ditambahkan ke keranjang.');
    }

    public function test_adding_an_out_of_stock_medicine_to_the_cart_is_rejected(): void
    {
        $this->from(route('obat.detail', ['slug' => 'ibuprofen-400-mg']))
            ->post(route('keranjang.tambah'), [
                'slug' => 'ibuprofen-400-mg',
                'qty' => 1,
            ])
                ->assertRedirect(route('obat.detail', ['slug' => 'ibuprofen-400-mg', 'qty' => 1]))
            ->assertSessionHasErrors('qty')
            ->assertSessionMissing('cart');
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
