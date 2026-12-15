<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Struk {{ $order->reference }} — Apotek Karya Sehat</title>
        <link rel="stylesheet" href="{{ asset('css/receipt.css') }}">
    </head>
    <body>
        <main class="receipt">
            <header>
                <p>Apotek Karya Sehat</p>
                <span>“We Serve With Love” — Sejak 1999</span>
            </header>
            <section>
                <h1>Struk Pesanan</h1>
                <dl>
                    <div><dt>Nomor pesanan</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Penerima</dt><dd>{{ $customer->name }}</dd></div>
                    <div><dt>Selesai diambil</dt><dd>{{ $order->completed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
                    <div><dt>Apoteker</dt><dd>{{ $order->pharmacist_name ? 'apt. '.$order->pharmacist_name : '-' }}</dd></div>
                </dl>
            </section>
            <section>
                <h2>Rincian Obat</h2>
                @forelse ($order->items as $item)
                    <div class="receipt-item">
                        <span>{{ $item->name }}@if ($item->dosage) — {{ $item->dosage }} / {{ $item->unit }} @endif<br><small>{{ $item->quantity }} {{ $item->unit }}</small></span>
                        <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <div class="receipt-item">
                        <span>{{ $order->title }}<br><small>{{ $order->details }}</small></span>
                        <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                    </div>
                @endforelse
                <div class="receipt-total"><span>Total Dibayar</span><strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong></div>
            </section>
            <footer>
                <p>Jl. Jend. Sudirman No. 07, Purwokerto Selatan</p>
                <p>WhatsApp / Telegram: +62 811-2607-114</p>
            </footer>
        </main>
        <button class="receipt-print-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </body>
</html>
