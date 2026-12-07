@extends('layouts.app')

@section('title', 'Edit Menu')
@section('page_title', 'Edit Menu: ' . $menu->name)

@section('topbar_actions')
    <a href="{{ route('menus.index') }}" class="btn btn-secondary">Kembali</a>
@endsection

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Menu</h2>
        </div>
        <form method="POST" action="{{ route('menus.update', $menu) }}">
            @csrf
            @method('PUT')
            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $menu->category_id) == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="code">Kode Menu</label>
                    <input id="code" name="code" type="text" class="form-control" value="{{ old('code', $menu->code) }}" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="name">Nama Menu</label>
                <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $menu->name) }}" required>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="price">Harga Jual (Rp)</label>
                    <input id="price" name="price" type="number" min="500" step="500" class="form-control" value="{{ old('price', $menu->price) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="min_stock">Stok Minimum</label>
                    <input id="min_stock" name="min_stock" type="number" min="0" class="form-control" value="{{ old('min_stock', $menu->min_stock) }}" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-inline" style="cursor: pointer;">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $menu->is_available))>
                    Tersedia untuk dipesan (saat ini stok: {{ $menu->stock }})
                </label>
            </div>

            <button type="submit" class="btn">Simpan Perubahan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Tambah Stok (Tercatat di Riwayat Stok)</h2>
        </div>
        <p class="text-muted" style="margin-top: 0;">Stok saat ini: <strong>{{ $menu->stock }}</strong></p>
        <form method="POST" action="{{ route('menus.stock.add', $menu) }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="qty">Jumlah Tambahan</label>
                <input id="qty" name="qty" type="number" min="1" value="10" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="note">Catatan</label>
                <input id="note" name="note" type="text" class="form-control" placeholder="Contoh: Restock pagi">
            </div>
            <button type="submit" class="btn btn-success">Tambah Stok</button>
        </form>
    </div>
</div>
@endsection
