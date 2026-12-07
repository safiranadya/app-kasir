@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ringkasan')

@section('topbar_actions')
    <a href="{{ route('orders.create') }}" class="btn">+ Pesanan Baru</a>
@endsection

@section('content')
<div class="grid grid-4" style="margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-label">Omzet Hari Ini (Lunas)</div>
        <div class="stat-value">{{ \App\Support\Money::rupiah($todayRevenue) }}</div>
        <div class="stat-sub">Tanggal {{ now()->format('d M Y') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pesanan Hari Ini</div>
        <div class="stat-value">{{ $todayOrderCount }}</div>
        <div class="stat-sub">Tidak termasuk yang dibatalkan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pesanan Aktif</div>
        <div class="stat-value">{{ $activeOrdersCount }}</div>
        <div class="stat-sub">Status diproses / siap</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menunggu Pembayaran</div>
        <div class="stat-value">{{ $unpaidOrdersCount }}</div>
        <div class="stat-sub">Status bayar belum lunas</div>
    </div>
</div>

@if($lowStockMenus->isNotEmpty())
<div class="alert alert-warning">
    <strong>Peringatan Stok Minimum:</strong> Ada {{ $lowStockMenus->count() }} menu dengan stok habis atau menipis.
</div>
@endif

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Stok Hampir Habis / Habis</h2>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('menus.index', ['low_stock' => 1]) }}" class="btn btn-secondary btn-sm">Kelola Stok</a>
            @endif
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th class="text-right">Stok</th>
                        <th class="text-right">Min</th>
                        <th>Status</th>
                        @if(auth()->user()->isAdmin())
                            <th>Tambah Cepat</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($lowStockMenus as $menu)
                        <tr>
                            <td>
                                <strong>{{ $menu->name }}</strong>
                                <div class="text-muted" style="font-size: 12px;">{{ $menu->code }}</div>
                            </td>
                            <td>{{ $menu->category->name }}</td>
                            <td class="text-right"><strong>{{ $menu->stock }}</strong></td>
                            <td class="text-right">{{ $menu->min_stock }}</td>
                            <td>
                                @if($menu->stock <= 0)
                                    <span class="badge badge-danger">Habis</span>
                                @else
                                    <span class="badge badge-warning">Menipis</span>
                                @endif
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td>
                                    <form method="POST" action="{{ route('menus.stock.add', $menu) }}" class="form-inline">
                                        @csrf
                                        <input type="number" name="qty" min="1" value="10" class="form-control" style="width: 70px; padding: 4px 8px;">
                                        <button type="submit" class="btn btn-sm btn-success">+Stok</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="text-center text-muted">Semua stok menu dalam kondisi aman.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Menu Terlaris</h2>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-sm">Lihat Laporan</a>
            @endif
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th class="text-right">Terjual</th>
                        <th class="text-right">Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topMenus as $row)
                        <tr>
                            <td><strong>{{ $row->menu?->name ?? '-' }}</strong></td>
                            <td>{{ $row->menu?->category?->name ?? '-' }}</td>
                            <td class="text-right">{{ $row->total_qty }} porsi</td>
                            <td class="text-right">{{ \App\Support\Money::rupiah($row->total_sales) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">Belum ada data penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pesanan Terbaru</h2>
            <a href="{{ route('orders.index') }}" class="btn btn-secondary btn-sm">Semua Pesanan</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pemesan</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->order_code }}</strong></a></td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="text-right">{{ \App\Support\Money::rupiah($order->total_amount) }}</td>
                            <td>
                                <span class="badge {{ match($order->status) {
                                    'selesai' => 'badge-success',
                                    'siap' => 'badge-info',
                                    'batal' => 'badge-danger',
                                    default => 'badge-warning',
                                } }}">{{ ucfirst($order->status) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $order->isPaid() ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $order->isPaid() ? 'Lunas' : 'Belum' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Aktivitas Stok Terbaru</h2>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('stock-logs.index') }}" class="btn btn-secondary btn-sm">Semua Log</a>
            @endif
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Aksi</th>
                        <th class="text-right">Perubahan</th>
                        <th class="text-right">Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentStockLogs as $log)
                        <tr>
                            <td><strong>{{ $log->menu?->name ?? '-' }}</strong></td>
                            <td>
                                <span class="badge {{ match($log->action) {
                                    'tambah_stok' => 'badge-success',
                                    'batal_kembali' => 'badge-info',
                                    default => 'badge-warning',
                                } }}">{{ $log->action }}</span>
                            </td>
                            <td class="text-right">{{ $log->change_qty > 0 ? '+'.$log->change_qty : $log->change_qty }}</td>
                            <td class="text-right"><strong>{{ $log->stock_after }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">Belum ada log stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
