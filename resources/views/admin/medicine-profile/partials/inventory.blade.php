<section
    class="medicine-card inventory-card"
    id="medicine-inventory"
    aria-labelledby="inventory-heading"
>
    <div class="inventory-card-header">
        <h2 id="inventory-heading">Daftar Inventaris Obat</h2>
        <label class="medicine-search">
            <img src="{{ asset('images/apotek/admin/search-normal.svg') }}" alt="" aria-hidden="true">
            <span class="visually-hidden">Cari nama obat, SKU, atau kategori</span>
            <input id="medicine-search" type="search" placeholder="Cari SKU atau nama obat..." autocomplete="off">
        </label>
    </div>

    <p class="medicine-feedback" id="medicine-feedback" role="status" aria-live="polite" @if (!session('status')) hidden @endif>{{ session('status') }}</p>
    @if ($errors->any())
        <div class="medicine-feedback is-warning" role="alert">
            <p>Perubahan belum disimpan. Periksa kembali data berikut:</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="medicine-table-scroll">
        <table class="medicine-table">
            <thead>
                <tr>
                    <th scope="col">Nama Obat</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Jenis</th>
                    <th scope="col">Stok</th>
                    <th scope="col">Harga</th>
                    <th class="medicine-actions-heading" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody id="medicine-list">
                @forelse ($medicines as $medicine)
                    <tr
                        data-medicine-row
                        data-medicine-name="{{ $medicine['name'] }}"
                        data-medicine-sku="{{ $medicine['sku'] }}"
                        data-medicine-category="{{ $medicine['category'] }}"
                        data-medicine-type="{{ $medicine['typeValue'] }}"
                        data-medicine-stock="{{ $medicine['stock'] }}"
                        data-medicine-unit="{{ $medicine['unit'] }}"
                        data-medicine-price="{{ $medicine['price'] }}"
                        data-medicine-photo-url="{{ $medicine['photoUrl'] ?? '' }}"
                        data-medicine-update-url="{{ $medicine['updateUrl'] }}"
                    >
                        <th class="medicine-name" scope="row">
                            <span class="medicine-name-cell">
                                @if ($medicine['photoUrl'])
                                    <img class="medicine-photo-thumbnail" src="{{ $medicine['photoUrl'] }}" alt="Foto {{ $medicine['name'] }}" loading="lazy">
                                @else
                                    <span class="medicine-photo-placeholder" aria-hidden="true">Foto</span>
                                @endif
                                <span>{{ $medicine['name'] }}<small>{{ $medicine['sku'] }}</small></span>
                            </span>
                        </th>
                        <td>{{ $medicine['category'] }}</td>
                        <td><span class="medicine-type-badge {{ $medicine['type'] === 'Wajib Resep' ? 'is-prescription' : '' }}">{{ $medicine['type'] }}</span></td>
                        <td><span class="medicine-stock-badge {{ $medicine['stock'] === 0 ? 'is-empty' : '' }}">{{ $medicine['stock'] === 0 ? '0 (Habis)' : $medicine['stock'].' '.$medicine['unit'] }}</span></td>
                        <td class="medicine-price">Rp {{ number_format($medicine['price'], 0, ',', '.') }}</td>
                        <td class="medicine-actions">
                            <button class="medicine-icon-button" type="button" data-medicine-action="edit" aria-label="Edit {{ $medicine['name'] }}">
                                <img src="{{ asset('images/apotek/admin/edit-2.svg') }}" alt="" aria-hidden="true">
                            </button>
                            <form method="post" action="{{ $medicine['deleteUrl'] }}" data-confirm-delete="{{ $medicine['name'] }}">
                                @csrf
                                @method('DELETE')
                                <button class="medicine-icon-button is-destructive" type="submit" aria-label="Hapus {{ $medicine['name'] }}">
                                    <img src="{{ asset('images/apotek/admin/trash.svg') }}" alt="" aria-hidden="true">
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="medicine-empty-state">Belum ada data obat. Tambahkan obat untuk mengisi inventaris.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <p class="medicine-empty-state" id="medicine-empty-state" hidden>Tidak ada obat yang cocok dengan pencarian.</p>
    </div>
</section>
