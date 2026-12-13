<dialog class="medicine-dialog" id="medicine-dialog" aria-labelledby="medicine-dialog-heading">
    <form class="medicine-dialog-form" id="medicine-form" method="post" enctype="multipart/form-data" action="{{ route('admin.medicine-profile.medicines.store') }}" data-store-url="{{ route('admin.medicine-profile.medicines.store') }}">
        @csrf
        <input type="hidden" name="_method" value="">
        <div class="medicine-dialog-heading">
            <div>
                <h2 id="medicine-dialog-heading">Tambah Obat Baru</h2>
                <p>Perubahan inventaris akan disimpan ke database apotek.</p>
            </div>
            <button class="medicine-dialog-close" type="button" data-close-medicine-dialog aria-label="Tutup">&times;</button>
        </div>

        <div class="medicine-form-grid">
            <label class="medicine-field">
                <span>Nama Obat</span>
                <input name="name" type="text" required maxlength="120">
            </label>
            <label class="medicine-field">
                <span>SKU</span>
                <input name="sku" type="text" required maxlength="32">
            </label>
            <label class="medicine-field">
                <span>Kategori</span>
                <input name="category" type="text" required maxlength="80">
            </label>
            <label class="medicine-field">
                <span>Jenis</span>
                <select name="type" required>
                    <option value="otc">Obat Bebas</option>
                    <option value="prescription">Wajib Resep</option>
                </select>
            </label>
            <label class="medicine-field">
                <span>Stok</span>
                <input name="stock" type="number" min="0" step="1" required>
            </label>
            <label class="medicine-field">
                <span>Satuan Stok</span>
                <input name="unit" type="text" value="strip" required maxlength="24">
            </label>
            <label class="medicine-field medicine-field-wide">
                <span>Harga (Rp)</span>
                <input name="price" type="number" min="0" step="1" required>
            </label>
            <label class="medicine-field medicine-field-wide">
                <span>Foto Obat</span>
                <input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small class="medicine-photo-help">JPG, PNG, atau WebP; maksimal 5 MB dan 4096 × 4096 piksel.</small>
                <span class="medicine-photo-preview" id="medicine-photo-preview">
                    <img id="medicine-photo-preview-image" alt="Pratinjau foto obat" hidden>
                    <span id="medicine-photo-preview-empty">Pratinjau foto akan muncul di sini.</span>
                </span>
            </label>
        </div>

        <p class="medicine-feedback dialog-feedback" id="medicine-dialog-feedback" role="alert" hidden></p>

        <div class="medicine-dialog-actions">
            <button class="medicine-secondary-button" type="button" data-close-medicine-dialog>Batal</button>
            <button class="medicine-primary-button" type="submit">Simpan Obat</button>
        </div>
    </form>
</dialog>
