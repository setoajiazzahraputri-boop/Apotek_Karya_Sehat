<section class="prescription-review-card" id="verification-panel" aria-labelledby="prescription-review-title">
    @if ($selectedOrder['hasPrescription'])
        <header class="prescription-review-header">
            <div class="prescription-review-heading">
                <span class="review-status-badge" id="review-status">Menunggu Verifikasi APJ</span>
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
                <div class="prescription-preview-stage" aria-label="Pratinjau foto resep dokter (mock)">
                    <article class="prescription-paper" id="prescription-paper">
                        <div class="prescription-paper-brand">
                            <span class="prescription-paper-logo"><img src="{{ asset('images/apotek/logo.png') }}" alt=""></span>
                            <span><strong>Apotek Karya Sehat</strong><small>Panel verifikasi resep</small></span>
                        </div>
                        <div class="prescription-paper-rule"></div>
                        <p class="prescription-paper-title">RESEP DOKTER</p>
                        <div class="prescription-paper-meta">
                            <p><span>Nama pasien</span><strong>{{ $selectedOrder['customer'] }}</strong></p>
                            <p><span>Tanggal resep</span><strong>{{ $selectedOrder['prescriptionDate'] }}</strong></p>
                        </div>
                        <div class="prescription-rx-mark">R/</div>
                        <div class="prescription-paper-medicine">
                            <strong>{{ $selectedOrder['medicine'] }}</strong>
                            <span>Aturan pakai mengikuti petunjuk dokter</span>
                        </div>
                        <div class="prescription-paper-signature">
                            <span>{{ $selectedOrder['clinic'] }}</span>
                            <span class="signature-line"></span>
                            <strong>{{ $selectedOrder['doctor'] }}</strong>
                            <small>Dokter pemeriksa • data simulasi</small>
                        </div>
                        <span class="mock-document-label">PRATINJAU DOKUMEN MOCK</span>
                    </article>
                </div>
                <p class="preview-caption">Dokumen resep contoh untuk simulasi pemeriksaan. Data pasien dan resep perlu diganti dengan lampiran asli dari sistem.</p>
            </div>

            <div class="prescription-checklist-column">
                <div class="order-prescription-summary">
                    <span class="summary-eyebrow">Pelanggan &amp; Obat</span>
                    <strong>{{ $selectedOrder['customer'] }} • {{ $selectedOrder['medicine'] }}</strong>
                    <span class="prescription-total">Total Tagihan: Rp {{ number_format($selectedOrder['total'], 0, ',', '.') }}</span>
                </div>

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

                <p class="verification-feedback" id="verification-feedback" role="status" aria-live="polite" hidden></p>
                <div class="prescription-decision-actions">
                    <button class="review-action-button approve" id="approve-prescription" type="button" disabled>
                        <img src="{{ asset('images/apotek/admin/tick-circle.svg') }}" alt="" aria-hidden="true">
                        Setujui Resep
                    </button>
                    <button class="review-action-button request-upload" id="request-upload" type="button">
                        <img src="{{ asset('images/apotek/admin/close-circle.svg') }}" alt="" aria-hidden="true">
                        Minta Unggah Ulang
                    </button>
                </div>
            </div>
        </div>
    @else
        <div class="no-prescription-state">
            <span class="review-status-badge complete">Obat Bebas</span>
            <h2 id="prescription-review-title">Pesanan #{{ $selectedOrder['id'] }} tidak memerlukan verifikasi resep</h2>
            <p>{{ $selectedOrder['customer'] }} memesan {{ $selectedOrder['medicine'] }}. Pesanan ini dapat dilanjutkan ke proses pengemasan.</p>
            <p class="verification-feedback" id="verification-feedback" role="status" aria-live="polite" hidden></p>
        </div>
    @endif
</section>
