<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — KopiKasir</title>
    <link rel="stylesheet" href="{{ asset('css/kopikasir.css') }}">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 18px;">
            <div class="brand-mark">K</div>
            <div>
                <h1 style="margin: 0; font-size: 22px;">KopiKasir</h1>
                <div class="text-muted" style="font-size: 13px;">Sistem Kasir &amp; Stok Kedai Kopi</div>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="nama@kopikasir.test">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" name="password" type="password" class="form-control" required placeholder="••••••••">
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                <input id="remember" name="remember" type="checkbox" value="1">
                <label for="remember" style="font-size: 13px; color: var(--muted);">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-block">Masuk ke Aplikasi</button>
        </form>

        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border);">
            <div class="text-muted" style="font-size: 12px; font-weight: 700; margin-bottom: 8px;">AKUN DEMO (hasil seeder)</div>
            <div class="form-inline" style="justify-content: space-between;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fillCreds('admin@kopikasir.test', 'password')">
                    Isi Akun Admin
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="fillCreds('kasir@kopikasir.test', 'password')">
                    Isi Akun Kasir
                </button>
            </div>
        </div>
    </div>
</div>
<script>
function fillCreds(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>
</body>
</html>
