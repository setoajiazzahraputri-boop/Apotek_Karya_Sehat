<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PharmacyProfile;
use App\Models\Prescription;
use App\Models\User;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDatabaseWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_inventory_items(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('admin.medicine-profile.medicines.store'), [
            'sku' => 'OBT-TEST',
            'name' => 'Vitamin C 500 mg',
            'category' => 'Vitamin',
            'type' => Medicine::TYPE_OTC,
            'stock' => 15,
            'unit' => 'strip',
            'price' => 8500,
        ])->assertSessionHas('status');

        $medicine = Medicine::where('sku', 'OBT-TEST')->firstOrFail();
        $this->assertSame(15, $medicine->stock);

        $this->patch(route('admin.medicine-profile.medicines.update', $medicine->sku), [
            'sku' => 'OBT-TEST',
            'name' => 'Vitamin C 500 mg',
            'category' => 'Vitamin',
            'type' => Medicine::TYPE_OTC,
            'stock' => 20,
            'unit' => 'strip',
            'price' => 9000,
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('medicines', [
            'sku' => 'OBT-TEST',
            'stock' => 20,
            'price' => 9000,
        ]);

        $this->delete(route('admin.medicine-profile.medicines.destroy', $medicine->sku))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('medicines', ['sku' => 'OBT-TEST']);
    }

    public function test_admin_can_save_medicine_stock_and_photo_and_replace_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.medicine-profile.medicines.store'), [
                'sku' => 'OBT-PHOTO',
                'name' => 'Vitamin C 500 mg',
                'category' => 'Vitamin',
                'type' => Medicine::TYPE_OTC,
                'stock' => 15,
                'unit' => 'strip',
                'price' => 8500,
                'photo' => $this->fakePng('vitamin-c.png'),
            ])
            ->assertSessionHas('status');

        $medicine = Medicine::where('sku', 'OBT-PHOTO')->firstOrFail();
        $firstPhotoPath = $medicine->photo_path;
        $this->assertSame(15, $medicine->stock);
        $this->assertNotNull($firstPhotoPath);
        $this->assertDatabaseHas('medicines', [
            'sku' => 'OBT-PHOTO',
            'stock' => 15,
            'photo_path' => $firstPhotoPath,
        ]);
        Storage::disk('public')->assertExists($firstPhotoPath);

        $this->get(route('admin.medicine-profile'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($firstPhotoPath), false)
            ->assertSee('medicine-photo-thumbnail');

        $this->patch(route('admin.medicine-profile.medicines.update', $medicine->sku), [
            'sku' => $medicine->sku,
            'name' => $medicine->name,
            'category' => $medicine->category,
            'type' => $medicine->type,
            'stock' => 20,
            'unit' => $medicine->unit,
            'price' => $medicine->price,
        ])->assertSessionHas('status');

        $medicine->refresh();
        $this->assertSame(20, $medicine->stock);
        $this->assertSame($firstPhotoPath, $medicine->photo_path);
        Storage::disk('public')->assertExists($firstPhotoPath);

        $this->patch(route('admin.medicine-profile.medicines.update', $medicine->sku), [
            'sku' => $medicine->sku,
            'name' => $medicine->name,
            'category' => $medicine->category,
            'type' => $medicine->type,
            'stock' => 21,
            'unit' => $medicine->unit,
            'price' => $medicine->price,
            'photo' => $this->fakePng('vitamin-c-new.png'),
        ])->assertSessionHas('status');

        $medicine->refresh();
        $this->assertSame(21, $medicine->stock);
        $this->assertNotSame($firstPhotoPath, $medicine->photo_path);
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($medicine->photo_path);
    }

    public function test_admin_medicine_photo_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.medicine-profile.medicines.store'), [
                'sku' => 'OBT-INVALID-PHOTO',
                'name' => 'Vitamin C 500 mg',
                'category' => 'Vitamin',
                'type' => Medicine::TYPE_OTC,
                'stock' => 15,
                'unit' => 'strip',
                'price' => 8500,
                'photo' => UploadedFile::fake()->create('document.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('medicines', ['sku' => 'OBT-INVALID-PHOTO']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==')
        );
    }

    public function test_admin_can_save_pharmacy_profile_to_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put(route('admin.medicine-profile.profile.update'), [
                'name' => 'Apotek Karya Sehat',
                'apj' => 'apt. Tanjung, S.Farm.',
                'hours' => 'Setiap hari 08.00-21.00 WIB',
                'whatsapp' => '+62 812-3456-7890',
                'address' => 'Jl. Sehat No. 10, Purwokerto',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pharmacy_profiles', [
            'name' => 'Apotek Karya Sehat',
            'responsible_pharmacist' => 'apt. Tanjung, S.Farm.',
            'whatsapp_number' => '+62 812-3456-7890',
        ]);
    }

    public function test_profile_read_and_update_use_the_same_lowest_id_active_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeProfile = PharmacyProfile::query()->orderBy('id')->firstOrFail();
        $activeProfile->update(['name' => 'Profil Aktif']);
        $otherProfile = PharmacyProfile::create([
            'name' => 'Profil Tambahan',
            'responsible_pharmacist' => 'apt. Lain',
            'operating_hours' => '09.00-17.00',
            'whatsapp_number' => '+62 812-0000-0000',
            'address' => 'Alamat lain',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.medicine-profile'))
            ->assertOk()
            ->assertSee('value="Profil Aktif"', false)
            ->assertDontSee('value="Profil Tambahan"', false);

        $this->put(route('admin.medicine-profile.profile.update'), [
            'name' => 'Profil Aktif Diperbarui',
            'apj' => 'apt. Tanjung, S.Farm.',
            'hours' => 'Setiap hari 08.00-21.00 WIB',
            'whatsapp' => '+62 812-3456-7890',
            'address' => 'Jl. Sehat No. 10, Purwokerto',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('pharmacy_profiles', [
            'id' => $activeProfile->id,
            'name' => 'Profil Aktif Diperbarui',
        ]);
        $this->assertDatabaseHas('pharmacy_profiles', [
            'id' => $otherProfile->id,
            'name' => 'Profil Tambahan',
        ]);
    }

    public function test_admin_can_approve_a_prescription_after_all_checks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0002')->firstOrFail();
        $prescription = $order->prescriptions()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.orders.prescription.approve', $order->code), [
                'verification' => ['patient-identity', 'medicine-match', 'prescription-valid'],
                'review_note' => 'Resep jelas dan sesuai.',
            ])
            ->assertRedirect(route('admin.orders', ['order' => $order->code]));

        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status' => Prescription::STATUS_APPROVED,
            'reviewer_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'prescription_status' => Prescription::STATUS_APPROVED,
            'status' => Order::STATUS_AWAITING_PAYMENT,
        ]);
    }

    public function test_private_prescription_and_payment_files_require_admin_authentication(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = Order::where('code', 'AKS-202612-0002')->firstOrFail();
        $prescription = $order->prescriptions()->firstOrFail();
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.orders.prescription.attachment', [$order->code, $prescription->id]))
            ->assertOk();
        $this->get(route('admin.payment-verification.evidence', $payment))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('admin.orders.prescription.attachment', [$order->code, $prescription->id]))
            ->assertForbidden();
        $this->get(route('admin.payment-verification.evidence', $payment))
            ->assertForbidden();
    }

    public function test_admin_cannot_approve_a_payment_with_incomplete_checklist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_APPROVED,
                'verification' => ['amount-matches'],
            ])
            ->assertSessionHasErrors('verification');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_approve_or_reject_payments_and_update_order_state(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();
        $this->post(route('admin.payment-verification.review', $payment), [
            'decision' => Payment::STATUS_APPROVED,
            'verification' => ['amount-matches', 'destination-matches', 'evidence-clear'],
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_APPROVED,
            'reviewer_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'payment_status' => 'paid',
            'status' => Order::STATUS_PROCESSING,
        ]);

        $rejectedPayment = Payment::create([
            'order_id' => Order::where('code', 'AKS-202612-0001')->value('id'),
            'method' => 'bank_transfer',
            'status' => Payment::STATUS_PENDING,
            'amount' => 8000,
            'reference' => 'TEST-TRANSFER-REJECT',
            'destination_account' => 'BCA Apotek Karya Sehat',
            'uploaded_at' => now(),
        ]);
        $this->post(route('admin.payment-verification.review', $rejectedPayment), [
            'decision' => Payment::STATUS_REJECTED,
            'review_note' => 'Mohon unggah bukti pembayaran yang sesuai.',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $rejectedPayment->order_id,
            'payment_status' => 'rejected',
            'rejection_reason' => 'Mohon unggah bukti pembayaran yang sesuai.',
        ]);
    }

    public function test_admin_can_complete_pickup_and_record_a_reminder(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $readyOrder = Order::where('code', 'AKS-202612-0004')->firstOrFail();
        $readyOrder->update(['ready_for_pickup_at' => now()->subDay()]);

        $this->post(route('admin.pickup-handover.complete', $readyOrder->code), [
            'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $readyOrder->id,
            'status' => Order::STATUS_COMPLETED,
            'pickup_status' => 'completed',
            'picked_up_by' => 'Fairuz Nur Afif Edy Putra',
        ]);
        $readyOrder->refresh();
        $pickupTime = $readyOrder->picked_up_at->format('d M Y, H.i').' WIB';
        $scheduledTime = $readyOrder->ready_for_pickup_at->format('d M Y, H.i').' WIB';
        $this->assertNotSame($scheduledTime, $pickupTime);
        $this->actingAs($admin)
            ->get(route('admin.pickup-handover', [
                'status' => 'completed',
                'order' => $readyOrder->code,
            ]))
            ->assertSee($pickupTime)
            ->assertDontSee($scheduledTime);

        $reminderOrder = Order::where('code', 'AKS-202612-0004')->firstOrFail();
        $reminderOrder->update([
            'status' => Order::STATUS_READY_FOR_PICKUP,
            'pickup_status' => 'ready',
            'picked_up_at' => null,
            'picked_up_by' => null,
        ]);
        $response = $this->post(route('admin.pickup-handover.reminder', $reminderOrder->code));
        $response->assertRedirect();
        $this->assertStringStartsWith(
            'https://api.whatsapp.com/send/?',
            $response->headers->get('Location')
        );

        $this->assertDatabaseHas('orders', [
            'id' => $reminderOrder->id,
            'reminder_requested_by' => $admin->id,
            'reminder_requested_at' => now(),
        ]);
    }

    public function test_admin_can_mark_eligible_paid_orders_as_processing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.process', $order->code))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
        ]);
    }
}
