@if ($selectedOrder)
    <section class="prescription-review-card" id="verification-panel" aria-labelledby="prescription-review-title">
        @if ($selectedOrder['hasPrescription'])
            <header class="prescription-review-header">
                <div class="prescription-review-heading">
                    <span class="review-status-badge {{ $selectedOrder['prescriptionState'] === 'approved' ? 'complete' : '' }}" id="review-status">{{ $selectedOrder['prescriptionStatus'] }}</span>
                    <h2 id="prescription-review-title">Pemeriksaan Resep Dokter — #{{ $selectedOrder['id'] }}</h2>
                </div>
                <div class="preview-zoom-controls" aria-label="Kontrol pratinjau resep">
                    <button type="button" aria-label="Perbesar foto resep" data-zoom="in">
                        <img src="{{ asset('images/apotek/admin/search-zoom-in.svg') }}" alt="" aria-hidden="true">
                    </button>
                    <button type="button" aria-label="Perkecil foto resep" data-zoom="out">
                        <img src="{{ asset('images/apotek/admin/search-zoom-out.svg') }}" alt="" aria-hidden="true">
                    </button>
                </div>
            </header>

            <div class="prescription-review-grid">
                <div class="prescription-preview-column">
                    <div class="prescription-preview-stage">
                        <article class="prescription-paper" id="prescription-paper">
                            <div class="prescription-paper-brand">
                                <span class="prescription-paper-logo"><img src="{{ asset('images/apotek/logo.png') }}" alt=""></span>
                                <span><strong>Dokumen Resep Pesanan</strong><small>#{{ $selectedOrder['id'] }}</small></span>
                            </div>
                            <div class="prescription-paper-rule"></div>
                            <p class="prescription-paper-title">LAMPIRAN RESEP</p>
                            <div class="prescription-paper-meta">
                                <p><span>Nama pasien</span><strong>{{ $selectedOrder['customer'] }}</strong></p>
                                <p><span>Nama berkas</span><strong>{{ $selectedOrder['prescriptionFileName'] ?? 'Belum ada berkas' }}</strong></p>
                            </div>
                            @if ($selectedOrder['prescriptionAvailable'])
                                <a class="order-action-button primary prescription-attachment-button" href="{{ $selectedOrder['prescriptionUrl'] }}" target="_blank" rel="noopener">Buka lampiran privat</a>
                            @else
                                <p class="mock-document-label">Berkas belum tersedia pada storage. Pemeriksaan tidak dapat menggantikan dokumen resep asli.</p>
                            @endif
                        </article>
                    </div>
                    <p class="preview-caption">Dokumen dibaca dari storage privat. Tidak ada pratinjau resep dummy yang digunakan.</p>
                </div>

                <div class="prescription-checklist-column">
                    <div class="order-prescription-summary">
                        <span class="summary-eyebrow">Pelanggan &amp; Obat</span>
                        <strong>{{ $selectedOrder['customer'] }} • {{ $selectedOrder['medicine'] }}</strong>
                        <span class="prescription-total">Total Tagihan: Rp {{ number_format($selectedOrder['total'], 0, ',', '.') }}</span>
                    </div>

                    @if ($selectedOrder['canReviewPrescription'])
                        <form method="post" action="{{ route('admin.orders.prescription.approve', $selectedOrder['id']) }}">
                            @csrf
                            <fieldset class="pharmacy-checklist">
                                <legend>Daftar Periksa Kefarmasian (APJ)</legend>
                                <label class="verification-check">
                                    <input type="checkbox" name="verification[]" value="patient-identity">
                                    <span>Identitas pasien &amp; tanda tangan dokter terbaca jelas</span>
                                </label>
                                <label class="verification-check">
                                    <input type="checkbox" name="verification[]" value="medicine-match">
                                    <span>Nama obat, kekuatan sediaan, dan jumlah sesuai pesanan</span>
                                </label>
                                <label class="verification-check">
                                    <input type="checkbox" name="verification[]" value="prescription-valid">
                                    <span>Resep masih berlaku dan tidak ada duplikasi tebusan</span>
                                </label>
                            </fieldset>
                            <label class="payment-review-note">
                                <span>Catatan Pemeriksaan</span>
                                <textarea name="review_note" rows="2" maxlength="240">{{ old('review_note', $selectedOrder['reviewNote']) }}</textarea>
                            </label>
                            @error('verification') <p class="verification-feedback is-warning" role="alert">{{ $message }}</p> @enderror
                            <div class="prescription-decision-actions">
                                <button class="review-action-button approve" id="approve-prescription" type="submit" data-approval-allowed="{{ $selectedOrder['canApprovePrescription'] ? 'true' : 'false' }}" @disabled(!$selectedOrder['canApprovePrescription'])>
                                    <img src="{{ asset('images/apotek/admin/tick-circle.svg') }}" alt="" aria-hidden="true">
                                    Setujui Resep
                                </button>
                            </div>
                        </form>

                        <form method="post" action="{{ route('admin.orders.prescription.request-upload', $selectedOrder['id']) }}">
                            @csrf
                            <label class="payment-review-note">
                                <span>Alasan Minta Unggah Ulang</span>
                                <textarea name="review_note" rows="2" maxlength="500" required>{{ old('review_note') }}</textarea>
                            </label>
                            @error('review_note') <p class="verification-feedback is-warning" role="alert">{{ $message }}</p> @enderror
                            <button class="review-action-button request-upload" id="request-upload" type="submit">
                                <img src="{{ asset('images/apotek/admin/close-circle.svg') }}" alt="" aria-hidden="true">
                                Minta Unggah Ulang
                            </button>
                        </form>
                    @else
                        <p class="verification-feedback" role="status">
                            {{ $selectedOrder['prescriptionStatus'] }}
                            @if ($selectedOrder['reviewNote'])
                                — {{ $selectedOrder['reviewNote'] }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>
        @else
            <div class="no-prescription-state">
                <span class="review-status-badge complete">Obat Bebas</span>
                <h2 id="prescription-review-title">Pesanan #{{ $selectedOrder['id'] }} tidak memerlukan verifikasi resep</h2>
                <p>{{ $selectedOrder['customer'] }} memesan {{ $selectedOrder['medicine'] }}.</p>
                @if ($selectedOrder['canProcess'])
                    <form method="post" action="{{ route('admin.orders.process', $selectedOrder['id']) }}">
                        @csrf
                        <button class="order-action-button primary" type="submit">Proses Kemas</button>
                    </form>
                @else
                    <p>Pesanan dapat diproses setelah pembayaran terverifikasi.</p>
                @endif
            </div>
        @endif
        @if ($selectedOrder['canCancel'])
            <form class="order-cancel-form" method="post" action="{{ route('admin.orders.cancel', $selectedOrder['id']) }}" data-confirm-order-cancel>
                @csrf
                <button class="order-action-button order-cancel-button" type="submit">Batalkan Pesanan</button>
            </form>
        @endif
    </section>
@else
    <section class="prescription-review-card" id="verification-panel">
        <h2 id="prescription-review-title">Belum ada pesanan untuk diperiksa</h2>
        <p>Pesanan pelanggan akan tampil di antrean setelah tersimpan.</p>
    </section>
@endif
