<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'KopiKasir') — KopiKasir</title>
    <link rel="stylesheet" href="{{ asset('css/kopikasir.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar no-print">
        <div class="brand">
            <div class="brand-mark">K</div>
            <div>
                <div class="brand-title">KopiKasir</div>
                <div class="brand-sub">Kasir &amp; Stok Kedai</div>
            </div>
        </div>

        <nav>
            <div class="nav-section">Operasional</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                Dashboard
            </a>
            <a href="{{ route('orders.create') }}" class="nav-link {{ request()->routeIs('orders.create') ? 'active' : '' }}">
                Buat Pesanan (POS)
            </a>
            <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.index', 'orders.show', 'orders.receipt') ? 'active' : '' }}">
                Daftar Pesanan
            </a>

            @if(auth()->user()->isAdmin())
                <div class="nav-section">Manajemen Admin</div>
                <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    Kategori Menu
                </a>
                <a href="{{ route('menus.index') }}" class="nav-link {{ request()->routeIs('menus.*') ? 'active' : '' }}">
                    Menu &amp; Stok
                </a>
                <a href="{{ route('stock-logs.index') }}" class="nav-link {{ request()->routeIs('stock-logs.*') ? 'active' : '' }}">
                    Riwayat Stok
                </a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    Laporan Penjualan
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="user-box">
                <div>
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="text-muted" style="font-size: 12px; color: #cdb8a6;">{{ auth()->user()->email }}</div>
                </div>
                <span class="user-role">{{ auth()->user()->role }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm btn-block">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar no-print">
            <h1 class="page-title">@yield('page_title', 'KopiKasir')</h1>
            <div class="form-inline">
                @yield('topbar_actions')
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>Terjadi kesalahan input:</strong>
                    <ul style="margin: 6px 0 0 18px; padding: 0;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
