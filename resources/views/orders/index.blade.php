@extends('layouts.app')

@section('title', 'Daftar Pesanan')
@section('page_title', 'Daftar Pesanan')

@section('topbar_actions')
    <a href="{{ route('orders.create') }}" class="btn">+ Buat Pesanan</a>
@endsection

@section('content')
<div class="card">
    <form method="GET" action="{{ route('orders.index') }}" class="form-inline">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" style="width: 230px;" placeholder="Cari kode pesanan atau pemesan...">

        <select name="status" class="form-control" style="width: 150px;">
            <option value="">Semua Status</option>
            @foreach(['diproses', 'siap', 'selesai', 'batal'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>

        <select name="payment_status" class="form-control" style="width: 160px;">
            <option value="">Semua Bayar</option>
            <option value="belum" @selected(request('payment_status') === 'belum')>Belum Lunas</option>
            <option value="lunas" @selected(request('payment_status') === 'lunas')>Lunas</option>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="{{ route('orders.index') }}" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Waktu</th>
                    <th>Pemesan / Meja</th>
                    <th>Kasir</th>
                    <th class="text-right">Item</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                    <th>Bayar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->order_code }}</strong></a></td>
                        <td>{{ $order->created_at->format('d/m H:i') }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->user?->name ?? '-' }}</td>
                        <td class="text-right">{{ $order->items->sum('qty') }}</td>
                        <td class="text-right"><strong>{{ \App\Support\Money::rupiah($order->total_amount) }}</strong></td>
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
                        <td>
                            <div class="form-inline">
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-secondary">Detail</a>
                                @if($order->isPaid())
                                    <a href="{{ route('orders.receipt', $order) }}" class="btn btn-sm btn-secondary">Struk</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted">Belum ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $orders->links() }}</div>
</div>
@endsection
