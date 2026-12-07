@extends('layouts.app')

@section('title', 'Riwayat Stok')
@section('page_title', 'Riwayat Perubahan Stok')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('stock-logs.index') }}" class="form-inline">
        <select name="menu_id" class="form-control" style="width: 220px;">
            <option value="">Semua Menu</option>
            @foreach($menus as $menu)
                <option value="{{ $menu->id }}" @selected(request('menu_id') == $menu->id)>
                    {{ $menu->code }} - {{ $menu->name }}
                </option>
            @endforeach
        </select>

        <select name="action" class="form-control" style="width: 180px;">
            <option value="">Semua Aksi</option>
            <option value="keluar" @selected(request('action') === 'keluar')>keluar (pesanan)</option>
            <option value="batal_kembali" @selected(request('action') === 'batal_kembali')>batal_kembali</option>
            <option value="tambah_stok" @selected(request('action') === 'tambah_stok')>tambah_stok</option>
        </select>

        <input type="date" name="date" value="{{ request('date') }}" class="form-control" style="width: 170px;">

        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="{{ route('stock-logs.index') }}" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="card">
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
                    <th>Pesanan</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <strong>{{ $log->menu?->name ?? '-' }}</strong>
                            <div class="text-muted" style="font-size: 12px;">{{ $log->menu?->code }}</div>
                        </td>
                        <td>
                            <span class="badge {{ match($log->action) {
                                'tambah_stok' => 'badge-success',
                                'batal_kembali' => 'badge-info',
                                default => 'badge-warning',
                            } }}">{{ $log->action }}</span>
                        </td>
                        <td class="text-right">
                            <strong>{{ $log->change_qty > 0 ? '+'.$log->change_qty : $log->change_qty }}</strong>
                        </td>
                        <td class="text-right">{{ $log->stock_before }}</td>
                        <td class="text-right"><strong>{{ $log->stock_after }}</strong></td>
                        <td>
                            @if($log->order)
                                <a href="{{ route('orders.show', $log->order) }}">{{ $log->order->order_code }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $log->user?->name ?? '-' }}</td>
                        <td>{{ $log->note ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted">Belum ada riwayat stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $logs->links() }}</div>
</div>
@endsection
