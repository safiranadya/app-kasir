@extends('layouts.app')

@section('title', 'Laporan Penjualan')
@section('page_title', 'Laporan Penjualan per Periode')

@section('topbar_actions')
    <button type="button" class="btn btn-secondary no-print" onclick="window.print()">Cetak Laporan</button>
@endsection

@section('content')
<div class="card no-print">
    <form method="GET" action="{{ route('reports.index') }}" class="form-inline">
        <div class="form-inline">
            <label for="start_date" class="form-label" style="margin: 0;">Dari:</label>
            <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="form-control" style="width: 165px;">
        </div>
        <div class="form-inline">
            <label for="end_date" class="form-label" style="margin: 0;">Sampai:</label>
            <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="form-control" style="width: 165px;">
        </div>
        <button type="submit" class="btn">Tampilkan</button>
    </form>
</div>

<div class="grid grid-4" style="margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-label">Total Omzet (Lunas)</div>
        <div class="stat-value">{{ \App\Support\Money::rupiah($totalRevenue) }}</div>
        <div class="stat-sub">{{ $startDate }} s/d {{ $endDate }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pesanan Lunas</div>
        <div class="stat-value">{{ $paidOrderCount }}</div>
        <div class="stat-sub">Transaksi selesai bayar</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Belum Lunas</div>
        <div class="stat-value">{{ $unpaidOrderCount }}</div>
        <div class="stat-sub">Menunggu pembayaran</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Dibatalkan</div>
        <div class="stat-value">{{ $cancelledOrderCount }}</div>
        <div class="stat-sub">Stok sudah dikembalikan</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Rekap per Metode Pembayaran</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Metode</th>
                        <th class="text-right">Jumlah Transaksi</th>
                        <th class="text-right">Total Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(['tunai', 'qris', 'transfer'] as $method)
                        @php($row = $paymentByMethod->get($method))
                        <tr>
                            <td><strong>{{ strtoupper($method) }}</strong></td>
                            <td class="text-right">{{ $row?->tx_count ?? 0 }}</td>
                            <td class="text-right">{{ \App\Support\Money::rupiah($row?->total_amount ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Menu Terlaris Periode Ini</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topMenus as $item)
                        <tr>
                            <td><strong>{{ $item->menu?->name ?? '-' }}</strong></td>
                            <td>{{ $item->menu?->category?->name ?? '-' }}</td>
                            <td class="text-right">{{ $item->total_qty }}</td>
                            <td class="text-right">{{ \App\Support\Money::rupiah($item->total_sales) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">Belum ada penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Pesanan Periode Ini</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode</th>
                    <th>Pemesan</th>
                    <th>Kasir</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                    <th>Bayar</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->order_code }}</strong></a></td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->user?->name ?? '-' }}</td>
                        <td class="text-right">{{ \App\Support\Money::rupiah($order->total_amount) }}</td>
                        <td>{{ ucfirst($order->status) }}</td>
                        <td>{{ ucfirst($order->payment_status) }}</td>
                        <td>{{ strtoupper($order->latestPayment?->method ?? '-') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">Tidak ada pesanan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap no-print">{{ $orders->links() }}</div>
</div>
@endsection
