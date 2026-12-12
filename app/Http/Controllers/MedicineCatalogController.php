<?php

namespace App\Http\Controllers;

use App\Services\MedicineCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MedicineCatalogController extends Controller
{
    private const CATEGORIES = [
        'semua' => 'Semua Kategori',
        'demam-nyeri' => 'Demam & Nyeri',
        'vitamin-suplemen' => 'Vitamin & Suplemen',
        'antibiotik-infeksi' => 'Antibiotik & Infeksi',
        'batuk-flu' => 'Batuk & Flu',
    ];

    private const CATEGORY_SUBTITLES = [
        'semua' => 'Cari obat bebas, vitamin, atau obat resep dokter dengan informasi stok terkini.',
        'demam-nyeri' => 'Temukan obat pereda demam dan pereda nyeri beserta status stoknya.',
        'vitamin-suplemen' => 'Jaga daya tahan tubuh dengan pilihan vitamin dan suplemen terpercaya.',
        'antibiotik-infeksi' => 'Pilihan antibiotik resmi dengan pengawasan dan verifikasi resep Apoteker.',
        'batuk-flu' => 'Redakan gejala batuk dan flu dengan obat yang aman dan teruji.',
    ];

    public function __invoke(Request $request, MedicineCatalog $catalog)
    {
        $category = $request->query('kategori', 'semua');
        $category = is_string($category) && array_key_exists($category, self::CATEGORIES)
            ? $category
            : 'semua';

        $type = $request->query('jenis', 'semua');
        $type = is_string($type) && in_array($type, ['semua', 'bebas', 'resep'], true)
            ? $type
            : 'semua';
        $search = $request->query('search', '');
        $search = is_string($search) ? trim($search) : '';
        $onlyAvailable = $request->query('tersedia') === '1';

        $medicines = $catalog->all()
            ->filter(function (array $medicine) use ($category, $type, $search, $onlyAvailable) {
                if ($category !== 'semua' && $medicine['category'] !== $category) {
                    return false;
                }

                if ($type === 'bebas' && $medicine['is_prescription']) {
                    return false;
                }

                if ($type === 'resep' && ! $medicine['is_prescription']) {
                    return false;
                }

                if ($onlyAvailable && $medicine['stock'] <= 0) {
                    return false;
                }

                $searchable = Str::lower(implode(' ', [
                    $medicine['name'],
                    $medicine['category'],
                    $medicine['sub_label'],
                    $medicine['desc'],
                ]));

                return $search === '' || Str::contains($searchable, Str::lower($search));
            })
            ->values();

        return view('medicines.index', [
            'categories' => self::CATEGORIES,
            'category' => $category,
            'categoryTitle' => self::CATEGORIES[$category],
            'subtitle' => self::CATEGORY_SUBTITLES[$category],
            'type' => $type,
            'search' => $search,
            'onlyAvailable' => $onlyAvailable,
            'medicines' => $medicines,
        ]);
    }
}
