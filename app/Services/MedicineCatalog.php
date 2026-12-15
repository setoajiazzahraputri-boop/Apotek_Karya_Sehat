<?php

namespace App\Services;

use App\Models\Medicine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MedicineCatalog
{
    public function all(): Collection
    {
        $medicines = $this->databaseMedicines();

        return $medicines->isNotEmpty() ? $medicines : $this->fallbackMedicines();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->all()->first(fn (array $medicine) => $medicine['slug'] === $slug);
    }

    private function databaseMedicines(): Collection
    {
        $medicineModel = \App\Models\Medicine::class;

        if (! class_exists($medicineModel)) {
            return collect();
        }

        $medicine = new $medicineModel;
        $medicineTable = $medicine->getTable();

        if (! Schema::hasTable($medicineTable)) {
            return collect();
        }

        $categoryNames = collect();
        $categoryTableExists = false;
        $categoryModel = \App\Models\Category::class;

        if (class_exists($categoryModel)) {
            $category = new $categoryModel;
            $categoryTable = $category->getTable();
            $categoryTableExists = Schema::hasTable($categoryTable);
            $categoryColumns = $categoryTableExists
                ? Schema::getColumnListing($categoryTable)
                : [];
            $categoryValueColumn = collect(['slug', 'slug_kategori', 'name', 'nama', 'nama_kategori'])
                ->first(fn ($column) => in_array($column, $categoryColumns, true));

            if ($categoryValueColumn && in_array('id', $categoryColumns, true)) {
                $categoryNames = $categoryModel::query()->pluck($categoryValueColumn, 'id');
            }
        }

        $query = $medicineModel::query();

        if ($categoryTableExists && method_exists($medicine, 'category')) {
            $query->with('category');
        }

        return $query->get()->map(function ($record) use ($categoryNames, $categoryTableExists) {
            $categoryRelation = $categoryTableExists && method_exists($record, 'category')
                ? $record->category
                : null;
            $categoryValue = is_object($categoryRelation)
                ? ($categoryRelation->slug
                    ?? $categoryRelation->slug_kategori
                    ?? $categoryRelation->name
                    ?? $categoryRelation->nama
                    ?? null)
                : $categoryRelation;
            $categoryValue ??= $record->getAttribute('category_slug')
                ?? $record->getAttribute('category_name')
                ?? $categoryNames->get($record->getAttribute('category_id'))
                ?? $record->getAttribute('category')
                ?? '';

            $name = (string) $this->attribute($record, ['name', 'nama_obat', 'nama'], 'Obat');
            $description = (string) $this->attribute(
                $record,
                ['desc', 'description', 'indication', 'indikasi', 'kemasan'],
                ''
            );
            $category = $this->normalizeCategory($categoryValue, $name, $description);
            $unit = (string) $this->attribute(
                $record,
                ['stock_unit', 'unit', 'satuan'],
                $this->defaultUnit($name)
            );
            $stock = $this->stock($record);
            $type = $this->attribute($record, ['type', 'jenis', 'drug_type']);
            $prescription = $type === null
                ? $this->prescriptionRequired($record)
                : $type === Medicine::TYPE_PRESCRIPTION;

            return [
                'id' => $record->getKey(),
                'sku' => (string) $this->attribute($record, ['sku'], ''),
                'type' => (string) ($type ?? ($prescription ? Medicine::TYPE_PRESCRIPTION : Medicine::TYPE_OTC)),
                'slug' => (string) $this->attribute($record, ['slug', 'slug_obat'], Str::slug($name)),
                'name' => $name,
                'category' => $category,
                'sub_label' => (string) $this->attribute(
                    $record,
                    ['sub_label', 'therapeutic_label', 'therapeutic_category', 'sub_category', 'subcategory'],
                    $this->defaultSubLabel($category)
                ),
                'desc' => $description,
                'therapeutic_description' => (string) $this->attribute(
                    $record,
                    ['therapeutic_description', 'detail_description', 'long_description'],
                    $description
                ),
                'package_caption' => (string) $this->attribute(
                    $record,
                    ['package_caption', 'packaging_caption', 'detail_kemasan'],
                    'Kemasan ' . $unit
                ),
                'unit' => $unit,
                'unit_note' => (string) $this->attribute(
                    $record,
                    ['unit_note', 'packaging_note', 'unit_description'],
                    '1 ' . Str::lower($unit) . ' per kemasan'
                ),
                'dosage' => (string) $this->attribute(
                    $record,
                    ['dosage', 'dosage_instructions', 'aturan_pakai', 'dosis'],
                    'Gunakan sesuai petunjuk pada kemasan atau arahan dokter/apoteker.'
                ),
                'pharmacist_warning' => (string) $this->attribute(
                    $record,
                    ['pharmacist_warning', 'warnings', 'warning', 'perhatian'],
                    'Konsultasikan dengan apoteker jika memiliki alergi, kondisi medis tertentu, atau sedang menggunakan obat lain.'
                ),
                'price' => (int) $this->attribute($record, ['price', 'harga'], 0),
                'image' => $this->imageUrl($record),
                'stock' => $stock,
                'is_prescription' => $prescription,
            ];
        });
    }

    private function imageUrl($record): string
    {
        $photoPath = $record->getAttribute('photo_path');
        if (is_string($photoPath) && $photoPath !== '') {
            return $this->publicStorageUrl($photoPath);
        }

        $image = $this->attribute($record, ['image', 'gambar', 'foto']);
        if (! is_string($image) || $image === '') {
            return 'images/apotek/landing-paracetamol.png';
        }

        if (Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        if (Str::startsWith($image, ['images/', '/images/'])) {
            return ltrim($image, '/');
        }

        return $this->publicStorageUrl($image);
    }

    private function publicStorageUrl(string $path): string
    {
        $path = ltrim($path, '/');
        if (Str::startsWith($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * @param  array<string, array<string, mixed>>  $cart
     * @return array<string, array<string, mixed>>|null
     */
    public function refreshCart(array $cart): ?array
    {
        $medicines = $this->all()->keyBy('slug');

        foreach ($cart as $key => $item) {
            if (! is_array($item)) {
                return null;
            }

            $slug = $item['slug'] ?? (is_string($key) ? $key : null);
            if (! is_string($slug) || $slug === '') {
                return null;
            }

            $quantity = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1) {
                return null;
            }

            $medicine = $medicines->get($slug);
            if (! is_array($medicine)) {
                return null;
            }

            $cart[$key] = [
                'slug' => $medicine['slug'],
                'name' => $medicine['name'],
                'price' => $medicine['price'],
                'qty' => $quantity,
                'image' => $medicine['image'],
                'medicine_id' => $medicine['id'] ?? null,
                'sku' => $medicine['sku'] ?? $medicine['slug'],
                'type' => $medicine['type'] ?? ($medicine['is_prescription'] ? 'prescription' : 'otc'),
                'unit' => $medicine['unit'],
                'is_prescription' => $medicine['is_prescription'],
            ];
        }

        return $cart;
    }

    private function attribute($record, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            $value = $record->getAttribute($key);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    private function stock($record): float
    {
        $stock = $this->attribute($record, ['stock', 'stok', 'quantity', 'jumlah_stok']);

        if ($stock !== null) {
            return is_numeric($stock)
                ? (float) $stock
                : (filter_var($stock, FILTER_VALIDATE_BOOLEAN) ? 1 : 0);
        }

        $available = $this->attribute($record, ['available', 'is_available', 'tersedia']);

        return $available === null || filter_var($available, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    }

    private function prescriptionRequired($record): bool
    {
        $value = $this->attribute(
            $record,
            ['is_prescription', 'requires_prescription', 'prescription_required', 'type', 'jenis', 'drug_type']
        );

        if ($value === null) {
            return false;
        }

        $normalized = Str::lower((string) $value);

        return filter_var($value, FILTER_VALIDATE_BOOLEAN)
            || in_array($normalized, ['prescription', 'rx'], true)
            || Str::contains($normalized, 'resep');
    }

    private function normalizeCategory($category, string $name, string $description): string
    {
        $value = Str::lower((string) $category . ' ' . $name . ' ' . $description);

        if (Str::contains($value, ['vitamin', 'suplemen'])) {
            return 'vitamin-suplemen';
        }

        if (Str::contains($value, ['antibiotik', 'infeksi', 'amoxicillin', 'azithromycin'])) {
            return 'antibiotik-infeksi';
        }

        if (Str::contains($value, ['batuk', 'flu'])) {
            return 'batuk-flu';
        }

        return 'demam-nyeri';
    }

    private function defaultUnit(string $name): string
    {
        return Str::contains(Str::lower($name), ['sirup', 'vitamin c']) ? 'Botol' : 'Strip';
    }

    private function defaultSubLabel(string $category): string
    {
        return match ($category) {
            'vitamin-suplemen' => 'Suplemen imunitas',
            'antibiotik-infeksi' => 'Antibiotik',
            'batuk-flu' => 'Pereda batuk dan dahak',
            default => 'Pereda demam & nyeri',
        };
    }

    private function fallbackMedicines(): Collection
    {
        return collect([
            [
                'slug' => 'paracetamol-500-mg',
                'name' => 'Paracetamol 500 mg / Strip',
                'category' => 'demam-nyeri',
                'sub_label' => 'Penurun demam',
                'desc' => 'Strip 10 tablet · Pereda demam & pereda nyeri',
                'therapeutic_description' => 'Paracetamol membantu meredakan demam dan nyeri ringan. Ikuti petunjuk penggunaan pada kemasan.',
                'package_caption' => 'Kemasan Strip · 10 Tablet',
                'unit' => 'Strip',
                'unit_note' => '1 strip = 10 tablet',
                'dosage' => 'Gunakan sesuai petunjuk pada kemasan atau arahan dokter/apoteker. Jangan melebihi dosis yang dianjurkan.',
                'pharmacist_warning' => 'Periksa kandungan obat lain yang digunakan agar tidak mengonsumsi paracetamol berulang. Konsultasikan jika memiliki gangguan hati.',
                'price' => 4000,
                'image' => 'images/apotek/landing-paracetamol.png',
                'stock' => 25,
                'is_prescription' => false,
            ],
            [
                'slug' => 'ibuprofen-400-mg',
                'name' => 'Ibuprofen 400 mg / Strip',
                'category' => 'demam-nyeri',
                'sub_label' => 'Pereda nyeri & radang',
                'desc' => 'Strip 10 tablet · Pereda nyeri & radang',
                'therapeutic_description' => 'Ibuprofen digunakan untuk membantu meredakan nyeri dan peradangan sesuai petunjuk penggunaan.',
                'package_caption' => 'Kemasan Strip · 10 Tablet',
                'unit' => 'Strip',
                'unit_note' => '1 strip = 10 tablet',
                'dosage' => 'Gunakan sesuai petunjuk pada kemasan atau arahan dokter/apoteker.',
                'pharmacist_warning' => 'Konsultasikan dengan apoteker sebelum digunakan jika memiliki alergi obat antiinflamasi, gangguan lambung/ginjal, atau kondisi khusus.',
                'price' => 16500,
                'image' => 'images/apotek/landing-ibuprofen.png',
                'stock' => 0,
                'is_prescription' => false,
            ],
            [
                'slug' => 'vitamin-c-1000-mg',
                'name' => 'Vitamin C 1000 mg',
                'category' => 'vitamin-suplemen',
                'sub_label' => 'Suplemen imunitas',
                'desc' => 'Botol 30 tablet · Daya tahan tubuh',
                'therapeutic_description' => 'Suplemen vitamin C untuk mendukung asupan vitamin harian dan daya tahan tubuh.',
                'package_caption' => 'Kemasan Botol · 30 Tablet',
                'unit' => 'Botol',
                'unit_note' => '1 botol = 30 tablet',
                'dosage' => 'Ikuti aturan konsumsi yang tercantum pada kemasan.',
                'pharmacist_warning' => 'Jangan melampaui aturan konsumsi pada kemasan. Konsultasikan dengan apoteker jika memiliki kondisi medis atau sedang mengonsumsi obat lain.',
                'price' => 139400,
                'image' => 'images/apotek/landing-vitamin-c.png',
                'stock' => 15,
                'is_prescription' => false,
            ],
            [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'category' => 'antibiotik-infeksi',
                'sub_label' => 'Antibiotik penisilin',
                'desc' => 'Strip 10 kapsul · Antibiotik infeksi',
                'therapeutic_description' => 'Antibiotik golongan penisilin untuk mengatasi infeksi bakteri pada saluran pernapasan, telinga, dan kulit.',
                'package_caption' => 'Kemasan Strip · 10 Kaplet Salut Selaput',
                'unit' => 'Strip',
                'unit_note' => '1 strip = 10 kaplet',
                'dosage' => 'Gunakan tepat sesuai dosis dan lama penggunaan yang ditetapkan dokter. Ikuti jadwal pada resep dan habiskan sesuai arahan.',
                'pharmacist_warning' => 'Informasikan kepada apoteker jika Anda memiliki riwayat alergi penisilin, gangguan ginjal, atau sedang hamil/menyusui.',
                'price' => 16500,
                'image' => 'images/apotek/landing-amoxicillin.png',
                'stock' => 18,
                'is_prescription' => true,
            ],
            [
                'slug' => 'azithromycin-500-mg',
                'name' => 'Azithromycin 500 mg / Strip',
                'category' => 'antibiotik-infeksi',
                'sub_label' => 'Antibiotik makrolida',
                'desc' => 'Strip 6 kaplet · Antibiotik infeksi',
                'therapeutic_description' => 'Antibiotik golongan makrolida untuk menangani infeksi bakteri sesuai diagnosis dan resep dokter.',
                'package_caption' => 'Kemasan Strip · 6 Kaplet',
                'unit' => 'Strip',
                'unit_note' => '1 strip = 6 kaplet',
                'dosage' => 'Gunakan sesuai dosis dan lama penggunaan yang ditetapkan dokter.',
                'pharmacist_warning' => 'Obat ini memerlukan resep. Informasikan kepada dokter/apoteker tentang alergi, gangguan irama jantung, dan obat lain yang digunakan.',
                'price' => 37500,
                'image' => 'images/apotek/landing-azithromycin.png',
                'stock' => 10,
                'is_prescription' => true,
            ],
            [
                'slug' => 'sirup-batuk-herbal',
                'name' => 'Sirup Batuk Herbal',
                'category' => 'batuk-flu',
                'sub_label' => 'Pereda batuk dan dahak',
                'desc' => 'Botol 100 ml · Meredakan batuk berdahak',
                'therapeutic_description' => 'Sirup herbal untuk membantu meredakan batuk berdahak sesuai aturan penggunaan pada kemasan.',
                'package_caption' => 'Kemasan Botol · 100 ml',
                'unit' => 'Botol',
                'unit_note' => '1 botol = 100 ml',
                'dosage' => 'Kocok bila petunjuk kemasan mengharuskannya dan gunakan sesuai takaran yang tertera.',
                'pharmacist_warning' => 'Periksa komposisi sebelum digunakan. Konsultasikan dengan apoteker untuk anak-anak, kehamilan/menyusui, atau alergi bahan herbal.',
                'price' => 16000,
                'image' => 'images/apotek/landing-cough-syrup.png',
                'stock' => 20,
                'is_prescription' => false,
            ],
        ]);
    }
}
