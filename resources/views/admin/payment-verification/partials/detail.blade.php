@if ($selectedPayment)
<aside class="payment-detail-panel" id="payment-detail-panel" aria-label="Detail pembayaran terpilih">
    <div class="payment-detail-header">
        <h2 id="payment-detail-heading">Detail #{{ $selectedPayment['orderCode'] }}</h2>
        <span class="payment-status-badge is-{{ $selectedPayment['status'] }}" id="payment-detail-status">{{ $selectedPayment['status'] === 'pending' ? 'Menunggu Verifikasi' : ($selectedPayment['status'] === 'approved' ? 'Disetujui' : 'Ditolak') }}</span>
    </div>

    <section class="payment-proof-section" aria-label="Bukti transfer">
        <div class="payment-proof-meta">
            <h3>Bukti Transfer / Pembayaran</h3>
            <span id="payment-proof-filename">{{ $selectedPayment['proofFile'] }}</span>
        </div>
        <div class="payment-proof-frame">
            @include('admin.payment-verification.partials.proof-preview')
        </div>
        @if ($selectedPayment['evidenceAvailable'])
            <a class="payment-proof-expand" href="{{ $selectedPayment['evidenceUrl'] }}" target="_blank" rel="noopener">Buka bukti asli</a>
        @endif
    </section>

    <section class="payment-summary-section" aria-label="Ringkasan transaksi">
        <h3>Ringkasan transaksi</h3>
        <dl class="payment-summary-list">
            <div><dt>Pelanggan / Pengirim</dt><dd>{{ $selectedPayment['customer'] }}</dd></div>
            <div><dt>Bank / Metode</dt><dd>{{ $selectedPayment['method'] }}</dd></div>
            <div><dt>Nominal tagihan</dt><dd>Rp {{ number_format($selectedPayment['amount'], 0, ',', '.') }}</dd></div>
            <div><dt>Nominal yang dilaporkan</dt><dd class="payment-evidence-amount {{ $selectedPayment['amount'] === $selectedPayment['evidenceAmount'] ? '' : 'is-mismatch' }}">Rp {{ number_format($selectedPayment['evidenceAmount'], 0, ',', '.') }}</dd></div>
            <div><dt>Waktu unggah</dt><dd>{{ $selectedPayment['uploadedAt'] }}</dd></div>
            <div><dt>Rekening tujuan</dt><dd>{{ $selectedPayment['destination'] }}</dd></div>
            <div><dt>Referensi</dt><dd>{{ $selectedPayment['reference'] }}</dd></div>
        </dl>
    </section>

    @if ($selectedPayment['canReview'])
        <form class="payment-review-form" method="post" action="{{ route('admin.payment-verification.review', $selectedPayment['id']) }}">
            @csrf
            <fieldset class="payment-checklist">
                <legend>Daftar periksa verifikasi</legend>
                <label>
                    <input type="checkbox" name="verification[]" value="amount-matches">
                    <span class="payment-check-control"><img src="{{ asset('images/apotek/admin/payment-check.svg') }}" alt="" aria-hidden="true"></span>
                    <span>Nominal sama dengan tagihan</span>
                </label>
                <label>
                    <input type="checkbox" name="verification[]" value="destination-matches">
                    <span class="payment-check-control"><img src="{{ asset('images/apotek/admin/payment-check.svg') }}" alt="" aria-hidden="true"></span>
                    <span>Rekening tujuan Apotek Karya Sehat</span>
                </label>
                <label>
                    <input type="checkbox" name="verification[]" value="evidence-clear">
                    <span class="payment-check-control"><img src="{{ asset('images/apotek/admin/payment-check.svg') }}" alt="" aria-hidden="true"></span>
                    <span>Tanggal dan bukti transaksi jelas</span>
                </label>
            </fieldset>

            <label class="payment-review-note">
                <span>Catatan Pemeriksaan / Alasan Tolak</span>
                <textarea name="review_note" rows="2" maxlength="500" placeholder="Wajib diisi jika pembayaran ditolak...">{{ old('review_note', $selectedPayment['reviewNote']) }}</textarea>
            </label>

            @error('verification') <p class="payment-feedback is-error" role="alert">{{ $message }}</p> @enderror
            @error('review_note') <p class="payment-feedback is-error" role="alert">{{ $message }}</p> @enderror
            <p class="payment-feedback" role="status" aria-live="polite">{{ session('status') }}</p>

            <div class="payment-action-buttons">
                <button class="payment-action-button is-approve" type="submit" name="decision" value="approved">Terima</button>
                <button class="payment-action-button is-reject" type="submit" name="decision" value="rejected">Tolak</button>
            </div>
        </form>
        <p class="payment-action-hint">Keputusan akan disimpan ke database. Pengiriman notifikasi belum terhubung.</p>
    @else
        <p class="payment-action-hint">
            {{ $selectedPayment['status'] === 'pending' ? $selectedPayment['reviewHint'] : 'Pembayaran sudah diproses dan tidak dapat diubah dari halaman ini.' }}
        </p>
        @if ($selectedPayment['reviewNote'])
            <p class="payment-feedback">{{ $selectedPayment['reviewNote'] }}</p>
        @endif
    @endif
</aside>
@else
    <aside class="payment-detail-panel" aria-label="Detail pembayaran">
        <h2>Belum ada pembayaran</h2>
        <p>Pembayaran yang masuk akan tampil di sini untuk diperiksa.</p>
    </aside>
@endif
