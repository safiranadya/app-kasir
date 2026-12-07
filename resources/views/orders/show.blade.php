@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_code)
@section('page_title', 'Pesanan ' . $order->order_code)

@section('topbar_actions')
    <a href="{{ route('orders.index') }}" class="btn btn-secondary">Semua Pesanan</a>
    @if($order->isPaid())
        <a href="{{ route('orders.receipt', $order) }}" class="btn">Cetak Struk</a>
    @endif
@endsection

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Pesanan</h2>
            <div class="form-inline">
                <span class="badge {{ match($order->status) {
                    'selesai' => 'badge-success',
                    'siap' => 'badge-info',
                    'batal' => 'badge-danger',
                    default => 'badge-warning',
                } }}">Status: {{ ucfirst($order->status) }}</span>
                <span class="badge {{ $order->isPaid() ? 'badge-success' : 'badge-neutral' }}">
                    Bayar: {{ $order->isPaid() ? 'Lunas' : 'Belum' }}
                </span>
            </div>
        </div>

        <table>
            <tbody>
                <tr>
                    <td class="text-muted" style="width: 160px;">Kode Pesanan</td>
                    <td><strong>{{ $order->order_code }}</strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Pemesan / Meja</td>
                    <td><strong>{{ $order->customer_name }}</strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Kasir</td>
                    <td>{{ $order->user?->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Waktu Dibuat</td>
                    <td>{{ $order->created_at->format('d M Y, H:i') }}</td>
                </tr>
                @if($order->notes)
                    <tr>
                        <td class="text-muted">Catatan</td>
                        <td style="white-space: pre-line;">{{ $order->notes }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <h3 style="font-size: 15px; margin: 18px 0 8px;">Item Pesanan</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th class="text-right">Harga</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->menu?->name ?? '-' }}</strong>
                                @if($item->note)
                                    <div class="text-muted" style="font-size: 12px;">Catatan: {{ $item->note }}</div>
                                @endif
                            </td>
                            <td class="text-right">{{ \App\Support\Money::rupiah($item->price_at_transaction) }}</td>
                            <td class="text-right">{{ $item->qty }}</td>
                            <td class="text-right"><strong>{{ \App\Support\Money::rupiah($item->subtotal) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Total Tagihan</th>
                        <th class="text-right" style="font-size: 16px; color: var(--text);">
                            {{ \App\Support\Money::rupiah($order->total_amount) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Status Pesanan</h2>
            </div>
            @php($nextStatus = $order->nextStatus())
            @if($nextStatus)
                <p class="text-muted" style="margin-top: 0;">
                    Alur status normal: <strong>diproses &rarr; siap &rarr; selesai</strong>.
                </p>
                <form method="POST" action="{{ route('orders.status', $order) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                    <button type="submit" class="btn btn-warning">
                        Ubah Status ke "{{ ucfirst($nextStatus) }}"
                    </button>
                </form>
            @else
                <p class="text-muted" style="margin: 0;">
                    Pesanan berada pada status akhir (<strong>{{ ucfirst($order->status) }}</strong>).
                </p>
            @endif
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Pembayaran</h2>
            </div>

            @if($order->isPaid())
                @foreach($order->payments as $payment)
                    <table>
                        <tbody>
                            <tr>
                                <td class="text-muted">Metode</td>
                                <td><strong>{{ strtoupper($payment->method) }}</strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Tagihan</td>
                                <td>{{ \App\Support\Money::rupiah($payment->amount) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Uang Diterima</td>
                                <td>{{ \App\Support\Money::rupiah($payment->cash_received) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kembalian</td>
                                <td><strong>{{ \App\Support\Money::rupiah($payment->change_amount) }}</strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Waktu Bayar</td>
                                <td>{{ $payment->paid_at->format('d M Y, H:i') }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endforeach
                <div style="margin-top: 12px;">
                    <a href="{{ route('orders.receipt', $order) }}" class="btn">Cetak Struk</a>
                </div>
            @elseif($order->isCancelled())
                <p class="text-muted" style="margin: 0;">Pesanan telah dibatalkan sehingga tidak dapat dibayar.</p>
            @else
                <form method="POST" action="{{ route('orders.pay', $order) }}">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="method">Metode Pembayaran</label>
                        <select name="method" id="method" class="form-control" onchange="toggleCashInput()">
                            <option value="tunai" @selected(old('method') === 'tunai')>Tunai</option>
                            <option value="qris" @selected(old('method') === 'qris')>QRIS</option>
                            <option value="transfer" @selected(old('method') === 'transfer')>Transfer</option>
                        </select>
                    </div>

                    <div class="form-group" id="cash-group">
                        <label class="form-label" for="cash_received">Uang Diterima (Total: {{ \App\Support\Money::rupiah($order->total_amount) }})</label>
                        <input type="number" name="cash_received" id="cash_received" min="0" step="500" class="form-control" value="{{ old('cash_received', $order->total_amount) }}" oninput="calcChange()">
                        <div class="form-inline" style="margin-top: 8px;">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="setCash({{ $order->total_amount }})">Uang Pas</button>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="setCash(50000)">Rp 50.000</button>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="setCash(100000)">Rp 100.000</button>
                        </div>
                        <div id="change-info" style="margin-top: 8px; font-weight: 700;">Kembalian: Rp 0</div>
                    </div>

                    <button type="submit" class="btn btn-success btn-block">Proses Pembayaran</button>
                </form>
            @endif
        </div>

        @if(auth()->user()->isAdmin() && $order->status === \App\Models\Order::STATUS_DIPROSES)
            <div class="card" style="border-color: #fecaca;">
                <div class="card-header">
                    <h2 class="card-title" style="color: var(--danger);">Pembatalan Pesanan (Admin)</h2>
                </div>
                <p class="text-muted" style="margin-top: 0; font-size: 13px;">
                    Stok seluruh menu akan dikembalikan otomatis dan tercatat di riwayat stok.
                    @if($order->isPaid())
                        <br><strong>Catatan:</strong> Pesanan ini sudah lunas; refund dilakukan manual di luar sistem.
                    @endif
                </p>
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan {{ $order->order_code }} dan kembalikan stok?')">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="reason">Alasan Pembatalan</label>
                        <input id="reason" name="reason" type="text" class="form-control" placeholder="Contoh: Pelanggan membatalkan pesanan">
                    </div>
                    <button type="submit" class="btn btn-danger">Batalkan Pesanan</button>
                </form>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Stok Terkait Pesanan Ini</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Menu</th>
                    <th>Aksi</th>
                    <th class="text-right">Perubahan</th>
                    <th class="text-right">Sebelum</th>
                    <th class="text-right">Sesudah</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->stockLogs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->menu?->name ?? '-' }}</td>
                        <td>{{ $log->action }}</td>
                        <td class="text-right">{{ $log->change_qty > 0 ? '+'.$log->change_qty : $log->change_qty }}</td>
                        <td class="text-right">{{ $log->stock_before }}</td>
                        <td class="text-right">{{ $log->stock_after }}</td>
                        <td>{{ $log->note }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">Tidak ada log stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const orderTotal = {{ $order->total_amount }};
function toggleCashInput() {
    const methodEl = document.getElementById('method');
    const cashGroup = document.getElementById('cash-group');
    if (!methodEl || !cashGroup) return;
    cashGroup.style.display = methodEl.value === 'tunai' ? 'block' : 'none';
}
function setCash(amount) {
    const input = document.getElementById('cash_received');
    if (input) {
        input.value = amount;
        calcChange();
    }
}
function calcChange() {
    const input = document.getElementById('cash_received');
    const info = document.getElementById('change-info');
    if (!input || !info) return;
    const cash = parseInt(input.value || '0', 10);
    const diff = cash - orderTotal;
    if (diff < 0) {
        info.style.color = 'var(--danger)';
        info.textContent = 'Kurang: Rp ' + Math.abs(diff).toLocaleString('id-ID');
    } else {
        info.style.color = 'var(--success)';
        info.textContent = 'Kembalian: Rp ' + diff.toLocaleString('id-ID');
    }
}
toggleCashInput();
calcChange();
</script>
@endpush
