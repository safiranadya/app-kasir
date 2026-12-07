@extends('layouts.app')

@section('title', 'Tambah Menu')
@section('page_title', 'Tambah Menu Baru')

@section('topbar_actions')
    <a href="{{ route('menus.index') }}" class="btn btn-secondary">Kembali</a>
@endsection

@section('content')
<div class="card" style="max-width: 640px;">
    <form method="POST" action="{{ route('menus.store') }}">
        @csrf
        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="category_id">Kategori</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="code">Kode Menu</label>
                <input id="code" name="code" type="text" class="form-control" value="{{ old('code') }}" required placeholder="KOP-001">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="name">Nama Menu</label>
            <input id="name" name="name" type="text" class="form-control" value="{{ old('name') }}" required placeholder="Es Kopi Latte">
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="price">Harga Jual (Rp)</label>
                <input id="price" name="price" type="number" min="500" step="500" class="form-control" value="{{ old('price', 15000) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="stock">Stok Awal</label>
                <input id="stock" name="stock" type="number" min="0" class="form-control" value="{{ old('stock', 20) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="min_stock">Stok Minimum</label>
                <input id="min_stock" name="min_stock" type="number" min="0" class="form-control" value="{{ old('min_stock', 5) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-inline" style="cursor: pointer;">
                <input type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
                Tersedia untuk dipesan (otomatis nonaktif jika stok 0)
            </label>
        </div>

        <button type="submit" class="btn">Simpan Menu</button>
    </form>
</div>
@endsection
