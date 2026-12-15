<?php

namespace App\Http\Controllers;

use App\Services\MedicineCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add(Request $request, MedicineCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);
        $medicine = $catalog->findBySlug($validated['slug']);

        if ($medicine === null) {
            abort(404);
        }

        $redirect = redirect()->route('obat.detail', [
            'slug' => $medicine['slug'],
            'qty' => (int) $validated['qty'],
        ]);

        if ($medicine['stock'] <= 0) {
            return $redirect->withErrors(['qty' => 'Obat sedang habis dan tidak dapat ditambahkan.']);
        }

        $cart = $request->session()->get('cart', []);

        if (! is_array($cart)) {
            return $redirect->withErrors(['cart' => 'Data keranjang tidak valid. Silakan coba kembali.']);
        }

        $existingItem = $cart[$medicine['slug']] ?? [];
        $existingQuantity = is_array($existingItem)
            ? max(0, (int) ($existingItem['qty'] ?? 0))
            : 0;
        $quantity = $existingQuantity + (int) $validated['qty'];

        if ($quantity > $medicine['stock']) {
            return $redirect->withErrors([
                'qty' => 'Jumlah pesanan melebihi stok tersedia (' . (int) $medicine['stock'] . ' ' . $medicine['unit'] . ').',
            ]);
        }

        $cart[$medicine['slug']] = [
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
        $request->session()->put('cart', $cart);

        return redirect()->route('cartpembayaran.index')
            ->with('success', $medicine['name'] . ' berhasil ditambahkan ke keranjang.');
    }

    public function updateQuantity(Request $request, string $slug, MedicineCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:increase,decrease'],
        ]);
        $cart = $request->session()->get('cart', []);

        if (! is_array($cart) || ! isset($cart[$slug]) || ! is_array($cart[$slug])) {
            return redirect()->route('cartpembayaran.index')
                ->withErrors(['cart' => 'Item tidak ditemukan di keranjang.']);
        }

        $quantity = max(0, (int) ($cart[$slug]['qty'] ?? 0));

        if ($validated['action'] === 'decrease') {
            $quantity -= 1;

            if ($quantity === 0) {
                unset($cart[$slug]);
            } else {
                $cart[$slug]['qty'] = $quantity;
            }
        } else {
            $medicine = $catalog->findBySlug($slug);

            if ($medicine === null) {
                return redirect()->route('cartpembayaran.index')
                    ->withErrors(['cart' => 'Obat tidak ditemukan di katalog.']);
            }

            if ($quantity >= $medicine['stock']) {
                return redirect()->route('cartpembayaran.index')
                    ->withErrors(['qty' => 'Jumlah pesanan sudah mencapai stok tersedia.']);
            }

            $cart[$slug]['qty'] = $quantity + 1;
        }

        $request->session()->put('cart', $cart);

        return redirect()->route('cartpembayaran.index')
            ->with('success', 'Jumlah item keranjang berhasil diperbarui.');
    }

    public function remove(Request $request, string $id): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (! is_array($cart)) {
            return redirect()->route('cartpembayaran.index')
                ->withErrors(['cart' => 'Data keranjang tidak valid. Silakan coba kembali.']);
        }

        foreach ($cart as $key => $item) {
            if (! is_array($item)) {
                continue;
            }

            if ((string) $key === $id
                || (string) ($item['slug'] ?? '') === $id
                || (string) ($item['medicine_id'] ?? '') === $id) {
                unset($cart[$key]);
                $request->session()->put('cart', $cart);

                return redirect()->route('cartpembayaran.index')
                    ->with('success', 'Item berhasil dihapus dari keranjang.');
            }
        }

        return redirect()->route('cartpembayaran.index')
            ->withErrors(['cart' => 'Item tidak ditemukan di keranjang.']);
    }
}
