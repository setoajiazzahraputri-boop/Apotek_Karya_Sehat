<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\PharmacyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class MedicineProfileController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $medicines = Medicine::query()
            ->orderBy('name')
            ->get()
            ->map(static fn (Medicine $medicine): array => [
                'sku' => $medicine->sku,
                'name' => $medicine->name,
                'category' => $medicine->category,
                'type' => $medicine->type === Medicine::TYPE_PRESCRIPTION ? 'Wajib Resep' : 'Obat Bebas',
                'typeValue' => $medicine->type,
                'stock' => $medicine->stock,
                'unit' => $medicine->unit,
                'price' => $medicine->price,
                'photoUrl' => $medicine->photo_path && Storage::disk('public')->exists($medicine->photo_path)
                    ? Storage::disk('public')->url($medicine->photo_path)
                    : null,
                'updateUrl' => route('admin.medicine-profile.medicines.update', $medicine->sku),
                'deleteUrl' => route('admin.medicine-profile.medicines.destroy', $medicine->sku),
            ])
            ->all();
        $profile = PharmacyProfile::query()->active()->first();

        return view('admin.medicine-profile.index', [
            'medicines' => $medicines,
            'profile' => [
                'name' => $profile?->name ?? '',
                'apj' => $profile?->responsible_pharmacist ?? '',
                'hours' => $profile?->operating_hours ?? '',
                'whatsapp' => $profile?->whatsapp_number ?? '',
                'address' => $profile?->address ?? '',
            ],
            'profileExists' => $profile !== null,
            'activeAdminNav' => 'inventory',
        ]);
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $request->validate($this->medicineRules());
        $photoPath = $this->storeMedicinePhoto($validated['photo'] ?? null);
        unset($validated['photo']);

        try {
            DB::transaction(fn () => Medicine::create([
                ...$validated,
                'photo_path' => $photoPath,
            ]));
        } catch (Throwable $exception) {
            $this->deleteMedicinePhoto($photoPath);
            throw $exception;
        }

        return back()->with('status', 'Obat berhasil ditambahkan ke inventaris.');
    }

    public function updateMedicine(Request $request, string $sku): RedirectResponse
    {
        $this->ensureAdmin($request);
        $medicine = Medicine::query()->where('sku', $sku)->firstOrFail();
        $validated = $request->validate($this->medicineRules($medicine));
        $photoPath = $this->storeMedicinePhoto($validated['photo'] ?? null);
        unset($validated['photo']);

        try {
            $oldPhotoPath = DB::transaction(function () use ($medicine, $validated, $photoPath): ?string {
                $lockedMedicine = Medicine::query()->whereKey($medicine->id)->lockForUpdate()->firstOrFail();
                $oldPhotoPath = $lockedMedicine->photo_path;
                $changes = $validated;

                if ($photoPath !== null) {
                    $changes['photo_path'] = $photoPath;
                }

                $lockedMedicine->update($changes);

                return $oldPhotoPath;
            });
        } catch (Throwable $exception) {
            $this->deleteMedicinePhoto($photoPath);
            throw $exception;
        }

        if ($photoPath !== null && $oldPhotoPath !== $photoPath) {
            $this->deleteMedicinePhoto($oldPhotoPath);
        }

        return back()->with('status', 'Data obat berhasil diperbarui.');
    }

    public function destroyMedicine(Request $request, string $sku): RedirectResponse
    {
        $this->ensureAdmin($request);

        $photoPath = DB::transaction(function () use ($sku): ?string {
            $medicine = Medicine::query()->where('sku', $sku)->lockForUpdate()->firstOrFail();
            $hasActiveStockDeduction = $medicine->orderItems()
                ->whereHas('order', static fn ($query) => $query
                    ->whereNotNull('inventory_deducted_at')
                    ->whereNull('inventory_restored_at')
                    ->where('status', '!=', 'completed'))
                ->exists();
            abort_unless(
                ! $hasActiveStockDeduction,
                409,
                'Obat tidak dapat dihapus karena stoknya masih tercatat pada pesanan yang belum selesai.'
            );

            $medicine->delete();

            return $medicine->photo_path;
        });
        $this->deleteMedicinePhoto($photoPath);

        return back()->with('status', 'Obat berhasil dihapus dari katalog. Snapshot item pesanan tetap tersimpan.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'apj' => ['required', 'string', 'max:180'],
            'hours' => ['required', 'string', 'max:180'],
            'whatsapp' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s().-]{8,32}$/'],
            'address' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated): void {
            $profile = PharmacyProfile::query()->active()->lockForUpdate()->first();
            if ($profile === null) {
                $profile = new PharmacyProfile;
                $profile->id = 1;
            }

            $profile->fill([
                'name' => $validated['name'],
                'responsible_pharmacist' => $validated['apj'],
                'operating_hours' => $validated['hours'],
                'whatsapp_number' => $validated['whatsapp'],
                'address' => $validated['address'],
            ])->save();
        });

        return back()->with('status', 'Profil apotek berhasil disimpan.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function medicineRules(?Medicine $medicine = null): array
    {
        return [
            'sku' => [
                'required',
                'string',
                'max:32',
                Rule::unique('medicines', 'sku')->ignore($medicine?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in([Medicine::TYPE_OTC, Medicine::TYPE_PRESCRIPTION])],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=4096,max_height=4096',
            ],
        ];
    }

    private function storeMedicinePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        $path = $photo->storePublicly('medicines', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Foto obat gagal disimpan ke storage publik.');
        }

        return $path;
    }

    private function deleteMedicinePhoto(?string $path): void
    {
        if ($path !== null && ! Storage::disk('public')->delete($path)) {
            Log::warning('Foto obat lama gagal dihapus dari storage.', ['path' => $path]);
        }
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
