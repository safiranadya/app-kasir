@extends('layouts.app')

@section('title', 'Buat Pesanan (POS)')
@section('page_title', 'Kasir — Buat Pesanan Baru')

@section('topbar_actions')
    <a href="{{ route('orders.index') }}" class="btn btn-secondary">Daftar Pesanan</a>
@endsection

@section('content')
<div class="pos-layout">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pilih Menu</h2>
            <div class="form-inline">
                <input type="text" id="menu-search" class="form-control" style="width: 190px;" placeholder="Cari menu...">
                <select id="category-filter" class="form-control" style="width: 160px;">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="menu-grid" id="menu-grid">
            @foreach($menus as $menu)
                @php($unavailable = ! $menu->canBeOrdered())
                <div
                    class="menu-tile {{ $unavailable ? 'disabled' : '' }}"
                    data-id="{{ $menu->id }}"
                    data-category="{{ $menu->category_id }}"
                    data-name="{{ strtolower($menu->name . ' ' . $menu->code) }}"
                >
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="menu-code">{{ $menu->code }} · {{ $menu->category->name }}</span>
                        @if($menu->stock <= 0)
                            <span class="badge badge-danger">Habis</span>
                        @elseif(! $menu->is_available)
                            <span class="badge badge-neutral">Nonaktif</span>
                        @elseif($menu->isLowStock())
                            <span class="badge badge-warning">Sisa {{ $menu->stock }}</span>
                        @else
                            <span class="badge badge-success">Stok {{ $menu->stock }}</span>
                        @endif
                    </div>
                    <div class="menu-name">{{ $menu->name }}</div>
                    <div class="menu-price">{{ \App\Support\Money::rupiah($menu->price) }}</div>
                    <button
                        type="button"
                        class="btn btn-sm {{ $unavailable ? 'btn-secondary' : '' }}"
                        {{ $unavailable ? 'disabled' : '' }}
                        onclick="addToCart({{ $menu->id }}, @js($menu->name), {{ $menu->price }}, {{ $menu->stock }})"
                    >
                        {{ $unavailable ? 'Tidak Tersedia' : '+ Tambah ke Keranjang' }}
                    </button>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Keranjang Pesanan</h2>
            <button type="button" class="btn btn-sm btn-secondary" onclick="clearCart()">Kosongkan</button>
        </div>

        <form method="POST" action="{{ route('orders.store') }}" id="order-form">
            @csrf

            <div class="form-group">
                <label class="form-label" for="customer_name">Nama Pemesan / Nomor Meja</label>
                <input id="customer_name" name="customer_name" type="text" class="form-control" value="{{ old('customer_name') }}" required placeholder="Contoh: Meja 04 / Budi">
            </div>

            <div id="cart-items-container">
                <div class="text-muted" id="cart-empty-msg" style="padding: 18px 0; text-align: center;">
                    Belum ada menu dipilih. Klik menu di sebelah kiri.
                </div>
            </div>

            <div class="form-group" style="margin-top: 12px;">
                <label class="form-label" for="notes">Catatan Pesanan (opsional)</label>
                <input id="notes" name="notes" type="text" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Bungkus terpisah">
            </div>

            <div style="border-top: 1px solid var(--border); padding-top: 12px; margin-top: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: 800; margin-bottom: 12px;">
                    <span>Estimasi Total</span>
                    <span id="cart-total-display">Rp 0</span>
                </div>

                <div class="form-group">
                    <label class="form-inline" style="cursor: pointer; font-weight: 600;">
                        <input type="checkbox" name="pay_now" id="pay_now" value="1" @checked(old('pay_now')) onchange="togglePayNow()">
                        Bayar langsung sekarang (opsional)
                    </label>
                </div>

                <div id="pay-now-fields" style="display: none; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-soft); margin-bottom: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="payment_method">Metode Pembayaran</label>
                        <select name="payment_method" id="payment_method" class="form-control" onchange="updateCashVisibility()">
                            <option value="tunai" @selected(old('payment_method') === 'tunai')>Tunai</option>
                            <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                            <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                        </select>
                    </div>
                    <div class="form-group" id="cash-received-group" style="margin-bottom: 0;">
                        <label class="form-label" for="cash_received">Uang Diterima (Rp)</label>
                        <input type="number" name="cash_received" id="cash_received" min="0" step="500" class="form-control" value="{{ old('cash_received') }}" oninput="updateChangePreview()">
                        <div class="text-muted" id="change-preview" style="font-size: 13px; margin-top: 6px;">Kembalian: Rp 0</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-block" id="submit-order-btn">Simpan Pesanan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@php($oldItems = old('items', []))
<script>
const menusMap = @json($menusMap);

let cart = @json($oldItems).map(item => {
    const m = menusMap[item.menu_id];
    return m ? {
        menu_id: Number(item.menu_id),
        name: m.name,
        price: Number(m.price),
        stock: Number(m.stock),
        qty: Number(item.qty) || 1,
        note: item.note || '',
    } : null;
}).filter(Boolean);

function formatRupiah(num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
}

function addToCart(menuId, name, price, stock) {
    const existing = cart.find(i => i.menu_id === menuId);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({ menu_id: menuId, name, price, stock, qty: 1, note: '' });
    }
    renderCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    renderCart();
}

function updateQty(index, value) {
    const qty = parseInt(value, 10);
    cart[index].qty = isNaN(qty) || qty < 1 ? 1 : qty;
    renderCart();
}

function updateNote(index, value) {
    cart[index].note = value;
}

function clearCart() {
    cart = [];
    renderCart();
}

function getCartTotal() {
    return cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
}

function renderCart() {
    const container = document.getElementById('cart-items-container');
    const emptyMsg = document.getElementById('cart-empty-msg');
    container.innerHTML = '';

    if (cart.length === 0) {
        container.appendChild(emptyMsg);
        emptyMsg.style.display = 'block';
        document.getElementById('cart-total-display').textContent = 'Rp 0';
        updateChangePreview();
        return;
    }

    cart.forEach((item, idx) => {
        const div = document.createElement('div');
        div.className = 'cart-item';
        const overStock = item.qty > item.stock;
        div.innerHTML = `
            <input type="hidden" name="items[${idx}][menu_id]" value="${item.menu_id}">
            <div style="display: flex; justify-content: space-between; align-items: start; gap: 8px; margin-bottom: 6px;">
                <div>
                    <strong>${item.name}</strong>
                    <div class="text-muted" style="font-size: 12px;">${formatRupiah(item.price)} · Stok tersedia: ${item.stock}</div>
                    ${overStock ? '<div style="color: var(--danger); font-size: 12px; font-weight: 700;">Peringatan: Qty melebihi stok!</div>' : ''}
                </div>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeFromCart(${idx})">×</button>
            </div>
            <div style="display: flex; gap: 8px; align-items: center;">
                <input type="number" name="items[${idx}][qty]" value="${item.qty}" min="1" class="form-control" style="width: 82px;" onchange="updateQty(${idx}, this.value)">
                <input type="text" name="items[${idx}][note]" value="${item.note.replace(/"/g, '&quot;')}" class="form-control" placeholder="Catatan item (mis. less sugar)" oninput="updateNote(${idx}, this.value)">
                <strong style="min-width: 95px; text-align: right;">${formatRupiah(item.price * item.qty)}</strong>
            </div>
        `;
        container.appendChild(div);
    });

    document.getElementById('cart-total-display').textContent = formatRupiah(getCartTotal());
    updateChangePreview();
}

function togglePayNow() {
    const checked = document.getElementById('pay_now').checked;
    document.getElementById('pay-now-fields').style.display = checked ? 'block' : 'none';
    updateCashVisibility();
}

function updateCashVisibility() {
    const method = document.getElementById('payment_method').value;
    document.getElementById('cash-received-group').style.display = method === 'tunai' ? 'block' : 'none';
    updateChangePreview();
}

function updateChangePreview() {
    const total = getCartTotal();
    const cash = parseInt(document.getElementById('cash_received').value || '0', 10);
    const change = cash - total;
    const el = document.getElementById('change-preview');
    if (cash === 0) {
        el.textContent = 'Kembalian: Rp 0';
    } else if (change < 0) {
        el.textContent = 'Kurang: ' + formatRupiah(Math.abs(change));
    } else {
        el.textContent = 'Kembalian: ' + formatRupiah(change);
    }
}

function filterMenus() {
    const search = document.getElementById('menu-search').value.trim().toLowerCase();
    const cat = document.getElementById('category-filter').value;
    document.querySelectorAll('#menu-grid .menu-tile').forEach(tile => {
        const matchCat = !cat || tile.dataset.category === cat;
        const matchSearch = !search || tile.dataset.name.includes(search);
        tile.style.display = (matchCat && matchSearch) ? 'flex' : 'none';
    });
}

document.getElementById('menu-search').addEventListener('input', filterMenus);
document.getElementById('category-filter').addEventListener('change', filterMenus);

renderCart();
togglePayNow();
</script>
@endpush
