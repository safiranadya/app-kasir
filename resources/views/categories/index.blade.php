@extends('layouts.app')

@section('title', 'Kategori Menu')
@section('page_title', 'Kelola Kategori Menu')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Tambah Kategori Baru</h2>
        </div>
        <form method="POST" action="{{ route('categories.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="name">Nama Kategori</label>
                <input id="name" name="name" type="text" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: Kopi, Non-Kopi, Snack">
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Deskripsi (opsional)</label>
                <input id="description" name="description" type="text" class="form-control" value="{{ old('description') }}" placeholder="Keterangan singkat kategori">
            </div>
            <button type="submit" class="btn">Simpan Kategori</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Kategori ({{ $categories->count() }})</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama &amp; Edit</th>
                        <th class="text-right">Jumlah Menu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('categories.update', $category) }}" class="form-inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $category->name }}" class="form-control" style="width: 150px; padding: 5px 8px;" required>
                                    <input type="text" name="description" value="{{ $category->description }}" class="form-control" style="width: 180px; padding: 5px 8px;" placeholder="Deskripsi">
                                    <button type="submit" class="btn btn-sm btn-secondary">Simpan</button>
                                </form>
                            </td>
                            <td class="text-right">{{ $category->menus_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" {{ $category->menus_count > 0 ? 'disabled' : '' }}>Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted">Belum ada kategori.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
