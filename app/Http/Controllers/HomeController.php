<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $categories = ['Obat Bebas', 'Vitamin & Suplemen', 'Obat Resep'];
        $category = $request->query('kategori');
        $category = in_array($category, $categories, true) ? $category : null;
        $search = trim((string) $request->query('q', ''));

        $medicines = collect([
            [
                'slug' => 'paracetamol-500-mg',
                'name' => 'Paracetamol 500 mg / Strip',
                'category' => 'Obat Bebas',
                'description' => 'Strip 10 tablet · Penurun demam & nyeri',
                'price' => 4000,
                'image' => 'landing-paracetamol.png',
                'prescription' => false,
            ],
            [
                'slug' => 'vitamin-c-1000-mg',
                'name' => 'Vitamin C 1000 mg',
                'category' => 'Vitamin & Suplemen',
                'description' => 'Botol 30 tablet · Daya tahan tubuh',
                'price' => 139400,
                'image' => 'landing-vitamin-c.png',
                'prescription' => false,
            ],
            [
                'slug' => 'amoxicillin-500-mg',
                'name' => 'Amoxicillin 500 mg / Strip',
                'category' => 'Obat Resep',
                'description' => 'Strip 10 kapsul · Antibiotik infeksi',
                'price' => 16500,
                'image' => 'landing-amoxicillin.png',
                'prescription' => true,
            ],
            [
                'slug' => 'sirup-batuk-herbal',
                'name' => 'Sirup Batuk Herbal',
                'category' => 'Obat Bebas',
                'description' => 'Botol 100 ml · Meredakan batuk berdahak',
                'price' => 16000,
                'image' => 'landing-cough-syrup.png',
                'prescription' => false,
            ],
        ])
            ->when($category, fn ($items) => $items->where('category', $category))
            ->filter(function (array $medicine) use ($search) {
                if ($search === '') {
                    return true;
                }

                $searchable = Str::lower(implode(' ', [
                    $medicine['name'],
                    $medicine['category'],
                    $medicine['description'],
                ]));

                return Str::contains($searchable, Str::lower($search));
            })
            ->values();

        return view('home', compact('categories', 'category', 'search', 'medicines'));
    }
}
