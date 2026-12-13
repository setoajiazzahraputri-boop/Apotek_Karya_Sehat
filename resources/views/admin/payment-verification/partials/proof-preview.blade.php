@if ($selectedPayment['evidenceAvailable'])
    <iframe class="payment-evidence-frame" src="{{ $selectedPayment['evidenceUrl'] }}" title="Bukti pembayaran asli"></iframe>
@else
    <div class="payment-evidence-placeholder">
        <strong>Bukti belum tersedia</strong>
        <span>Belum ada berkas bukti yang tersimpan di penyimpanan privat.</span>
    </div>
@endif
