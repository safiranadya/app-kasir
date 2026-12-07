<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $order->order_code }} — KopiKasir</title>
    <style>
        body {
            font-family: "Courier New", Courier, monospace;
            background: #f3efe9;
            margin: 0;
            padding: 24px;
            color: #111;
        }
        .actions {
            max-width: 340px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #ccc;
            background: #fff;
            color: #111;
            text-decoration: none;
            font-family: sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: #8b4513;
            color: #fff;
            border-color: #8b4513;
        }
        .receipt {
            max-width: 340px;
            margin: 0 auto;
            background: #fff;
            padding: 18px;
            border: 1px dashed #ccc;
        }
        .center { text-align: center; }
        .line { border-top: 1px dashed #333; margin: 10px 0; }
        .row { display: flex; justify-content: space-between; font-size: 13px; margin: 3px 0; }
        .bold { font-weight: 700; }
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none; }
            .receipt { border: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('orders.show', $order) }}" class="btn">&larr; Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
    </div>

    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size: 18px;">KOPIKASIR</div>
            <div style="font-size: 12px;">Kedai Kopi &amp; Kantin</div>
        </div>

        <div class="line"></div>
        <div class="row"><span>Kode</span><span>{{ $order->order_code }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Pemesan</span><span>{{ $order->customer_name }}</span></div>
        <div class="row"><span>Kasir</span><span>{{ $order->user?->name ?? '-' }}</span></div>
        <div class="line"></div>

        @foreach($order->items as $item)
            <div style="font-size: 13px; margin-bottom: 4px;">
                <div class="bold">{{ $item->menu?->name ?? '-' }}</div>
                <div class="row">
                    <span>{{ $item->qty }} x {{ \App\Support\Money::rupiah($item->price_at_transaction) }}</span>
                    <span>{{ \App\Support\Money::rupiah($item->subtotal) }}</span>
                </div>
                @if($item->note)
                    <div style="font-size: 11px; color: #555;">* {{ $item->note }}</div>
                @endif
            </div>
        @endforeach

        <div class="line"></div>
        <div class="row bold" style="font-size: 15px;">
            <span>TOTAL</span>
            <span>{{ \App\Support\Money::rupiah($order->total_amount) }}</span>
        </div>

        @if($order->latestPayment)
            <div class="row">
                <span>Metode</span>
                <span>{{ strtoupper($order->latestPayment->method) }}</span>
            </div>
            <div class="row">
                <span>Bayar</span>
                <span>{{ \App\Support\Money::rupiah($order->latestPayment->cash_received) }}</span>
            </div>
            <div class="row bold">
                <span>Kembalian</span>
                <span>{{ \App\Support\Money::rupiah($order->latestPayment->change_amount) }}</span>
            </div>
        @else
            <div class="row"><span>Status Bayar</span><span>BELUM LUNAS</span></div>
        @endif

        <div class="line"></div>
        <div class="center" style="font-size: 12px;">
            Terima kasih atas kunjungan Anda!
        </div>
    </div>
</body>
</html>
