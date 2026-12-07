@extends('layouts.app')

@section('title', 'Menu & Stok')
@section('page_title', 'Kelola Menu & Stok')

@section('topbar_actions')
    <a href="{{ route('menus.create') }}" class="btn">+ Tambah Menu</a>
@endsection

@section('content')
<div class="card">
    <form method="GET" action="{{ route('menus.index') }}" class="form-inline" style="justify-content: space-between;">
        <div class="form-inline">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" style="width: 220px;" placeholder="Cari nama atau kode menu...">
            <select name="category_id" class="form-control" style="width: 180px;">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <label class="form-inline" style="font-size: 13px; cursor: pointer;">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock'))>
                Stok Menipis / Habis
            </label>
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="{{ route('menus.index') }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th class="text-right">Harga</th>
                    <th class="text-right">Stok</th>
                    <th>Status</th>
                    <th>Tambah Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $menu)
                    <tr>
                        <td><strong>{{ $menu->code }}</strong></td>
                        <td>{{ $menu->name }}</td>
                        <td>{{ $menu->category->name }}</td>
                        <td class="text-right">{{ \App\Support\Money::rupiah($menu->price) }}</td>
                        <td class="text-right">
                            <strong>{{ $menu->stock }}</strong>
                            <span class="text-muted" style="font-size: 12px;">/ min {{ $menu->min_stock }}</span>
                        </td>
                        <td>
                            @if($menu->stock <= 0)
                                <span class="badge badge-danger">Habis</span>
                            @elseif(! $menu->is_available)
                                <span class="badge badge-neutral">Nonaktif</span>
                            @elseif($menu->isLowStock())
                                <span class="badge badge-warning">Stok Menipis</span>
                            @else
                                <span class="badge badge-success">Tersedia</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('menus.stock.add', $menu) }}" class="form-inline">
                                @csrf
                                <input type="number" name="qty" min="1" value="10" class="form-control" style="width: 68px; padding: 4px 8px;" required>
                                <input type="text" name="note" class="form-control" style="width: 110px; padding: 4px 8px;" placeholder="Catatan">
                                <button type="submit" class="btn btn-sm btn-success">+Stok</button>
                            </form>
                        </td>
                        <td>
                            <div class="form-inline">
                                <a href="{{ route('menus.edit', $menu) }}" class="btn btn-sm btn-secondary">Edit</a>
                                <form method="POST" action="{{ route('menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu {{ $menu->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">Tidak ada menu yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $menus->links() }}</div>
</div>
@endsection
