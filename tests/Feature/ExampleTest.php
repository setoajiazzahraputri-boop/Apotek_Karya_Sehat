<?php

namespace Tests\Feature;

<<<<<<< HEAD
use App\Models\Medicine;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PharmacyProfile;
use App\Models\User;
use App\Services\MedicineCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
=======
// use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
>>>>>>> cce3266ef383c9069f3fcc7a726e0128670f7410
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_customer_pages_use_the_active_pharmacy_profile(): void
    {
        PharmacyProfile::create([
            'name' => 'Apotek Demo Customer',
            'responsible_pharmacist' => 'apt. Contoh',
            'operating_hours' => 'Setiap hari 08.00-20.00 WIB',
            'whatsapp_number' => '+62 899-000-1111',
            'address' => 'Jl. Contoh No. 10, Purwokerto',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Setiap hari 08.00-20.00 WIB')
            ->assertSee('Jl. Contoh No. 10, Purwokerto')
            ->assertSee('https://wa.me/628990001111', false);

        $this->get(route('obat.detail', 'amoxicillin-500-mg'))
            ->assertOk()
            ->assertSee('Apotek Demo Customer')
            ->assertSee('apt. Contoh')
            ->assertSee('Jl. Contoh No. 10, Purwokerto')
            ->assertSee('https://wa.me/628990001111?text=', false);
    }

    public function test_medicine_catalog_maps_public_photo_and_prescription_type(): void
    {
        Storage::fake('public');
        $photoPath = UploadedFile::fake()->createWithContent(
            'catalog-medicine.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
        )->store('medicines', 'public');
        Medicine::query()->create([
            'sku' => 'TEST-CATALOG-RX',
            'name' => 'Catalog Prescription Medicine',
            'category' => 'Antibiotik',
            'type' => Medicine::TYPE_PRESCRIPTION,
            'unit' => 'strip',
            'price' => 10000,
            'stock' => 5,
            'photo_path' => $photoPath,
        ]);

        $medicine = app(MedicineCatalog::class)->findBySlug('catalog-prescription-medicine');

        $this->assertNotNull($medicine);
        $this->assertSame(Storage::disk('public')->url($photoPath), $medicine['image']);
        $this->assertSame('prescription', $medicine['type']);
        $this->assertTrue($medicine['is_prescription']);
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
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionHas('cart.amoxicillin-500-mg', [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'price' => 16500,
                'qty' => 2,
                'image' => 'images/apotek/landing-amoxicillin.png',
                'medicine_id' => null,
                'sku' => 'amoxicillin-500-mg',
                'type' => 'prescription',
                'unit' => 'Strip',
                'is_prescription' => true,
            ])
            ->assertSessionHas('success', 'Amoxicillin 500 mg / Strip berhasil ditambahkan ke keranjang.');

        $this->get(route('cartpembayaran.index'))
            ->assertOk()
            ->assertSee('alert-success', false)
            ->assertSee('Amoxicillin 500 mg / Strip')
            ->assertSee(asset('images/apotek/landing-amoxicillin.png'), false);
    }

    public function test_cart_route_redirects_to_cart_payment_page_with_order_summary(): void
    {
        $this->withSession([
            'cart' => [
                'amoxicillin-500-mg' => [
                    'slug' => 'amoxicillin-500-mg',
                    'name' => 'Amoxicillin 500 mg / Strip',
                    'price' => 16500,
                    'qty' => 2,
                    'image' => 'images/apotek/landing-amoxicillin.png',
                ],
            ],
        ])
            ->get(route('keranjang.index'))
            ->assertRedirect(route('cartpembayaran.index'));

        $this->get(route('cartpembayaran.index'))
            ->assertOk()
            ->assertSee('cart-steps cart-steps-horizontal', false)
            ->assertSee('<li class="current"><strong>Checkout</strong></li>', false)
            ->assertSee('Tambah Obat')
            ->assertSee(route('katalog.index'), false)
            ->assertSee('Amoxicillin 500 mg / Strip')
            ->assertSee('Kurangi jumlah Amoxicillin 500 mg / Strip')
            ->assertSee('Tambah jumlah Amoxicillin 500 mg / Strip')
            ->assertSee('cart-summary-panel', false)
            ->assertSee('Rp 33.000')
            ->assertSee('Rp 35.000')
            ->assertSee('Unggah Resep');
    }

    public function test_cart_quantity_controls_increment_decrement_and_remove_at_zero(): void
    {
        $cart = [
            'amoxicillin-500-mg' => [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'price' => 16500,
                'qty' => 1,
                'image' => 'images/apotek/landing-amoxicillin.png',
            ],
        ];

        $this->withSession(['cart' => $cart])
            ->post(route('keranjang.kuantitas', ['slug' => 'amoxicillin-500-mg']), [
                'action' => 'increase',
            ])
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionHas('cart.amoxicillin-500-mg.qty', 2);

        $this->post(route('keranjang.kuantitas', ['slug' => 'amoxicillin-500-mg']), [
            'action' => 'decrease',
        ])
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionHas('cart.amoxicillin-500-mg.qty', 1);

        $this->post(route('keranjang.kuantitas', ['slug' => 'amoxicillin-500-mg']), [
            'action' => 'decrease',
        ])
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionMissing('cart.amoxicillin-500-mg');
    }

    public function test_cart_quantity_cannot_exceed_available_stock(): void
    {
        $cart = [
            'amoxicillin-500-mg' => [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'price' => 16500,
                'qty' => 18,
                'image' => 'images/apotek/landing-amoxicillin.png',
            ],
        ];

        $this->withSession(['cart' => $cart])
            ->post(route('keranjang.kuantitas', ['slug' => 'amoxicillin-500-mg']), [
                'action' => 'increase',
            ])
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionHasErrors('qty')
            ->assertSessionHas('cart.amoxicillin-500-mg.qty', 18);
    }

    public function test_uploaded_prescription_changes_cart_action_to_payment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('prescriptions/prescription.png', 'test prescription');

        $this->withSession([
            'cart' => [
                'amoxicillin-500-mg' => [
                    'slug' => 'amoxicillin-500-mg',
                    'name' => 'Amoxicillin 500 mg / Strip',
                    'price' => 16500,
                    'qty' => 2,
                    'image' => 'images/apotek/landing-amoxicillin.png',
                ],
            ],
            'prescription_photo_path' => 'prescription.png',
        ])
            ->get(route('cartpembayaran.index'))
            ->assertOk()
            ->assertSee('Bayar')
            ->assertSee('cart-prescription-resend', false)
            ->assertSee('Unggah Ulang')
            ->assertSee(route('resep.verifikasi'), false)
            ->assertSee(route('pembayaran.index'), false)
            ->assertDontSee('Kirim Resep untuk Verifikasi');

        $this->get(route('pembayaran.index'))
            ->assertOk()
            ->assertSee('Form Pembayaran');
    }

    public function test_checkout_persists_order_items_and_private_prescription_with_admin_statuses(): void
    {
        $this->createCheckoutMedicine();
        Storage::fake('local');
        Storage::disk('local')->put('prescriptions/prescription.png', 'test prescription');

        $checkoutSession = [
            'cart' => [
                'amoxicillin-500-mg' => [
                    'slug' => 'amoxicillin-500-mg',
                    'name' => 'Amoxicillin 500 mg / Strip',
                    'price' => 16500,
                    'qty' => 2,
                    'image' => 'images/apotek/landing-amoxicillin.png',
                ],
            ],
            'prescription_photo_path' => 'prescriptions/prescription.png',
        ];

        $this->withSession($checkoutSession)
            ->get(route('pembayaran.index'))
            ->assertOk()
            ->assertSee('Metode Pembayaran')
            ->assertSee('Transfer Bank')
            ->assertSee('E-Wallet')
            ->assertSee('Tunai')
            ->assertSee('Nama Pengambil')
            ->assertSee('Rp 35.000')
            ->assertSee('checkout-steps-shell', false)
            ->assertSee('Pelacakan')
            ->assertSee('unggah bukti pembayaran setelah pesanan dibuat');

        $this->withSession($checkoutSession)
            ->post(route('pembayaran.proses'), [
                'payment_method' => 'cash',
                'pickup_method' => 'pickup',
                'pickup_time' => 'segera',
                'customer_name' => 'Test Customer',
                'contact_number' => '08123456789',
            ])
            ->assertRedirect(route('status.pesanan'))
            ->assertSessionHas('last_order_id')
            ->assertSessionMissing('order_data')
            ->assertSessionMissing('cart')
            ->assertSessionMissing('prescription_photo_path');

        $order = Order::query()->with(['items', 'prescriptions'])->firstOrFail();
        $this->assertSame('cash', $order->payment_method);
        $this->assertSame(Order::STATUS_AWAITING_PRESCRIPTION_REVIEW, $order->status);
        $this->assertSame('pending', $order->prescription_status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('Test Customer', $order->recipient_name);
        $this->assertSame('08123456789', $order->recipient_phone);
        $this->assertSame(33000, $order->subtotal);
        $this->assertSame(35000, $order->total_amount);
        $this->assertSame(1, $order->items->count());
        $this->assertSame(33000, $order->items->first()->subtotal);
        $this->assertSame(1, $order->prescriptions->count());
        $this->assertSame(20, $order->items->first()->medicine->stock);
        Storage::disk('local')->assertExists($order->prescriptions->first()->file_path);

        $this->get(route('status.pesanan'))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Menunggu verifikasi resep')
            ->assertSee('Belum dibayar');

        $this->get(route('status.pesanan.detail', $order->id))
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_customer_payment_proof_reaches_admin_and_customer_sees_reviewed_status(): void
    {
        Storage::fake('local');
        $this->createCheckoutMedicine('otc');
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'bank_transfer',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Transfer Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $this->assertSame('bank_transfer', $order->payment_method);

        $this->post(route('status.pesanan.payment-proof', $order->id), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'transfer-proof.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect(route('status.pesanan.detail', $order->id))
            ->assertSessionHas('success');

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $order->refresh();
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('bank_transfer', $payment->method);
        $this->assertSame($order->total_amount, $payment->amount);
        $this->assertSame('pending_verification', $order->payment_status);
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT_VERIFICATION, $order->status);
        Storage::disk('local')->assertExists($payment->evidence_path);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('admin.payment-verification', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('#'.$order->code)
            ->assertSee('Transfer Bank');

        $this->post(route('admin.payment-verification.review', $payment), [
            'decision' => Payment::STATUS_APPROVED,
            'verification' => ['amount-matches', 'destination-matches', 'evidence-clear'],
        ])->assertRedirect();

        auth()->logout();
        $this->get(route('status.pesanan.detail', $order->id))
            ->assertOk()
            ->assertSee('Sedang disiapkan')
            ->assertSee('Lunas')
            ->assertSee('Disetujui');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_APPROVED,
        ]);
    }

    public function test_ewallet_payment_proof_is_stored_for_admin_verification(): void
    {
        Storage::fake('local');
        $this->createCheckoutMedicine('otc');
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'ewallet',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Ewallet Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $this->post(route('status.pesanan.payment-proof', $order->id), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'ewallet-proof.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect();

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('ewallet', $payment->method);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('admin.payment-verification', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('E-Wallet');
    }

    public function test_resubmitted_payment_proof_updates_the_existing_payment_record(): void
    {
        Storage::fake('local');
        $this->createCheckoutMedicine('otc');
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'bank_transfer',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Resubmission Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $this->post(route('status.pesanan.payment-proof', $order->id), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'first-proof.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect();

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $oldPath = $payment->evidence_path;
        $payment->update(['status' => Payment::STATUS_REJECTED]);
        $order->update([
            'status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => 'rejected',
        ]);

        $this->post(route('status.pesanan.payment-proof', $order->id), [
            'payment_proof' => UploadedFile::fake()->createWithContent(
                'replacement-proof.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertNotSame($oldPath, $payment->evidence_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($payment->evidence_path);
    }

    public function test_customer_status_reflects_the_latest_admin_prescription_review(): void
    {
        Storage::fake('local');
        $this->createCheckoutMedicine(Medicine::TYPE_PRESCRIPTION);
        Storage::disk('local')->put(
            'prescriptions/customer-order.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
        );
        $this->withSession([
            'cart' => [
                'amoxicillin-500-mg' => [
                    'slug' => 'amoxicillin-500-mg',
                    'qty' => 1,
                ],
            ],
            'prescription_photo_path' => 'prescriptions/customer-order.png',
            'prescription_original_filename' => 'customer-order.png',
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'bank_transfer',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Prescription Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->post(route('admin.orders.prescription.approve', $order->code), [
                'verification' => ['patient-identity', 'medicine-match', 'prescription-valid'],
            ])
            ->assertRedirect();

        $this->assertSame('approved', $order->prescriptions()->firstOrFail()->fresh()->status);
        auth()->logout();
        $this->get(route('status.pesanan.detail', $order->id))
            ->assertOk()
            ->assertSee('Resep disetujui')
            ->assertSee('Menunggu pembayaran');
    }

    public function test_completed_order_displays_track_order_action(): void
    {
        $this->createCheckoutMedicine('otc');
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'cash',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Test Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertSame('not_required', $order->prescription_status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(4000, $order->items()->firstOrFail()->subtotal);

        $order->update([
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => 'paid',
            'pickup_status' => 'completed',
        ]);

        $this->get(route('status.pesanan'))
            ->assertOk()
            ->assertSee('Status Pesanan Anda')
            ->assertSee('Selesai')
            ->assertSee('Lacak Pesanan')
            ->assertSee(route('status.pesanan.detail', $order->id), false);
    }

    public function test_guest_cannot_view_another_orders_status_by_guessing_its_id(): void
    {
        $this->createCheckoutMedicine('otc');
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'bank_transfer',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Test Customer',
            'contact_number' => '08123456789',
        ])->assertRedirect(route('status.pesanan'));

        $order = Order::query()->firstOrFail();
        $this->withSession(['last_order_id' => null])
            ->get(route('status.pesanan.detail', $order->id))
            ->assertNotFound();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)
            ->post(route('status.pesanan.payment-proof', $order->id))
            ->assertNotFound();

        $this->get('/status-pesanan/not-an-id')->assertNotFound();
    }

    public function test_checkout_rejects_stale_quantity_without_creating_an_order_or_changing_stock(): void
    {
        $medicine = $this->createCheckoutMedicine('otc');
        $medicine->update(['stock' => 1]);

        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 2,
                ],
            ],
        ])->post(route('pembayaran.proses'), [
            'payment_method' => 'cash',
            'pickup_method' => 'pickup',
            'pickup_time' => 'segera',
            'customer_name' => 'Test Customer',
            'contact_number' => '08123456789',
        ])->assertStatus(409);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $medicine->fresh()->stock);
    }

    public function test_uploaded_prescription_opens_verification_page_and_resend_removes_old_file(): void
    {
        Storage::fake('local');

        $this->get(route('resep.upload'))
            ->assertOk()
            ->assertSee('checkout-steps-shell', false)
            ->assertSee('Verifikasi Resep')
            ->assertSee('Pelacakan');

        $this->post(route('resep.store'), [
            'prescription_photo' => UploadedFile::fake()->createWithContent(
                'prescription.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rZcAAAAASUVORK5CYII='),
            ),
        ])
            ->assertRedirect(route('resep.verifikasi'))
            ->assertSessionHas('prescription_photo_path');

        $files = Storage::disk('local')->allFiles('prescriptions');
        $this->assertCount(1, $files);

        $this->get(route('resep.verifikasi'))
            ->assertOk()
            ->assertSee('Resep berhasil diunggah')
            ->assertSee(route('resep.foto'), false);

        $this->get(route('resep.foto'))->assertOk();

        $this->post(route('resep.kirim-ulang'))
            ->assertRedirect(route('resep.upload'));

        Storage::disk('local')->assertMissing($files[0]);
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

    public function test_cart_remove_route_deletes_the_requested_session_item(): void
    {
        $this->withSession([
            'cart' => [
                'paracetamol-500-mg' => [
                    'slug' => 'paracetamol-500-mg',
                    'qty' => 1,
                ],
            ],
        ])
            ->post(route('keranjang.hapus', 'paracetamol-500-mg'))
            ->assertRedirect(route('cartpembayaran.index'))
            ->assertSessionMissing('cart.paracetamol-500-mg');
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
<<<<<<< HEAD

    public function test_public_registration_always_creates_a_customer_account(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Customer',
            'email' => 'new-customer@example.test',
            'password' => 'secure-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = User::where('email', 'new-customer@example.test')->firstOrFail();

        $response->assertRedirect(route('home'));
        $this->assertSame(User::ROLE_CUSTOMER, $customer->role);
        $this->assertTrue($customer->isCustomer());
        $this->assertFalse($customer->isAdmin());
        $this->assertAuthenticatedAs($customer);
    }

    private function createCheckoutMedicine(string $type = Medicine::TYPE_PRESCRIPTION): Medicine
    {
        $isPrescription = $type === Medicine::TYPE_PRESCRIPTION;

        return Medicine::query()->create([
            'sku' => $isPrescription ? 'TEST-RX-001' : 'TEST-OTC-001',
            'name' => $isPrescription ? 'Amoxicillin 500 mg' : 'Paracetamol 500 mg',
            'category' => $isPrescription ? 'Antibiotik' : 'Demam & Nyeri',
            'type' => $type,
            'unit' => 'strip',
            'price' => $isPrescription ? 16500 : 4000,
            'stock' => 20,
        ]);
    }
}
=======
}
>>>>>>> cce3266ef383c9069f3fcc7a726e0128670f7410
