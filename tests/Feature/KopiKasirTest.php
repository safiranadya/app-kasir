<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KopiKasirTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;
    private Category $kopiCategory;
    private Menu $latte;
    private Menu $nasiGoreng;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->kasir = User::factory()->create([
            'name' => 'Kasir Test',
            'email' => 'kasir@test.local',
            'role' => User::ROLE_KASIR,
        ]);

        $this->kopiCategory = Category::create([
            'name' => 'Kopi',
            'slug' => 'kopi',
        ]);

        $makananCategory = Category::create([
            'name' => 'Makanan',
            'slug' => 'makanan',
        ]);

        $this->latte = Menu::create([
            'category_id' => $this->kopiCategory->id,
            'code' => 'KOP-001',
            'name' => 'Kopi Latte',
            'price' => 22000,
            'stock' => 20,
            'min_stock' => 5,
            'is_available' => true,
        ]);

        $this->nasiGoreng = Menu::create([
            'category_id' => $makananCategory->id,
            'code' => 'MKN-001',
            'name' => 'Nasi Goreng',
            'price' => 28000,
            'stock' => 15,
            'min_stock' => 5,
            'is_available' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/orders/create')->assertRedirect('/login');
    }

    public function test_role_middleware_restricts_kasir_from_admin_routes(): void
    {
        $this->actingAs($this->kasir);

        $this->get('/categories')->assertForbidden();
        $this->get('/menus')->assertForbidden();
        $this->get('/stock-logs')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->post("/menus/{$this->latte->id}/stock", ['qty' => 5])->assertForbidden();
    }

    public function test_kasir_can_create_order_pay_cash_and_advance_status(): void
    {
        $this->actingAs($this->kasir);

        $response = $this->post('/orders', [
            'customer_name' => 'Meja 02',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 2, 'note' => 'Less sugar'],
                ['menu_id' => $this->nasiGoreng->id, 'qty' => 1],
            ],
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        // Server-calculated total: 2 * 22000 + 28000 = 72000
        $this->assertSame(72000, $order->total_amount);
        $this->assertSame(Order::STATUS_DIPROSES, $order->status);
        $this->assertSame(Order::PAYMENT_BELUM, $order->payment_status);

        // Stock decremented and stock_logs recorded
        $this->assertSame(18, $this->latte->fresh()->stock);
        $this->assertSame(14, $this->nasiGoreng->fresh()->stock);
        $this->assertDatabaseHas('stock_logs', [
            'menu_id' => $this->latte->id,
            'order_id' => $order->id,
            'action' => StockLog::ACTION_KELUAR,
            'change_qty' => -2,
            'stock_before' => 20,
            'stock_after' => 18,
        ]);

        // Payment with cash Rp 100.000 -> change Rp 28.000
        $this->post(route('orders.pay', $order), [
            'method' => 'tunai',
            'cash_received' => 100000,
        ])->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::PAYMENT_LUNAS, $order->fresh()->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'amount' => 72000,
            'method' => 'tunai',
            'cash_received' => 100000,
            'change_amount' => 28000,
        ]);

        // Status transitions: diproses -> siap -> selesai
        $this->patch(route('orders.status', $order), ['status' => 'siap'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('siap', $order->fresh()->status);

        $this->patch(route('orders.status', $order), ['status' => 'selesai'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('selesai', $order->fresh()->status);

        // Receipt page renders cleanly
        $this->get(route('orders.receipt', $order))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('28.000');
    }

    public function test_order_is_rejected_when_stock_is_insufficient(): void
    {
        $this->actingAs($this->kasir);

        $response = $this->post('/orders', [
            'customer_name' => 'Meja 99',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 50],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(20, $this->latte->fresh()->stock);
    }

    public function test_menu_becomes_unavailable_automatically_when_stock_reaches_zero(): void
    {
        $this->actingAs($this->kasir);

        $this->post('/orders', [
            'customer_name' => 'Borong Latte',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 20],
            ],
        ]);

        $freshLatte = $this->latte->fresh();
        $this->assertSame(0, $freshLatte->stock);
        $this->assertFalse($freshLatte->is_available);

        // Next order attempting to buy out-of-stock menu must fail
        $this->post('/orders', [
            'customer_name' => 'Telat Beli',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 1],
            ],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_cash_payment_under_total_is_rejected(): void
    {
        $this->actingAs($this->kasir);

        $this->post('/orders', [
            'customer_name' => 'Meja 05',
            'items' => [['menu_id' => $this->nasiGoreng->id, 'qty' => 1]],
        ]);
        $order = Order::firstOrFail();

        $this->post(route('orders.pay', $order), [
            'method' => 'tunai',
            'cash_received' => 10000,
        ])->assertSessionHas('error');

        $this->assertSame(Order::PAYMENT_BELUM, $order->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_can_cancel_diproses_order_and_restore_stock_while_kasir_cannot(): void
    {
        $this->actingAs($this->kasir);
        $this->post('/orders', [
            'customer_name' => 'Meja 04',
            'items' => [['menu_id' => $this->latte->id, 'qty' => 3]],
        ]);
        $order = Order::firstOrFail();

        // Kasir cannot cancel
        $this->post(route('orders.cancel', $order))->assertForbidden();

        // Admin can cancel while diproses
        $this->actingAs($this->admin);
        $this->post(route('orders.cancel', $order), ['reason' => 'Pelanggan ubah pikiran'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_BATAL, $order->fresh()->status);
        $this->assertSame(20, $this->latte->fresh()->stock);
        $this->assertDatabaseHas('stock_logs', [
            'menu_id' => $this->latte->id,
            'order_id' => $order->id,
            'action' => StockLog::ACTION_BATAL_KEMBALI,
            'change_qty' => 3,
            'stock_before' => 17,
            'stock_after' => 20,
        ]);

        // Cannot cancel again
        $this->post(route('orders.cancel', $order))->assertSessionHas('error');
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $this->actingAs($this->kasir);
        $this->post('/orders', [
            'customer_name' => 'Meja 06',
            'items' => [['menu_id' => $this->latte->id, 'qty' => 1]],
        ]);
        $order = Order::firstOrFail();

        // Skipping 'siap' directly to 'selesai' is invalid
        $this->patch(route('orders.status', $order), ['status' => 'selesai'])
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_DIPROSES, $order->fresh()->status);
    }

    public function test_admin_can_manage_categories_menus_add_stock_and_view_reports(): void
    {
        $this->actingAs($this->admin);

        $this->post('/categories', ['name' => 'Snack', 'description' => 'Camilan'])
            ->assertRedirect('/categories');
        $this->assertDatabaseHas('categories', ['name' => 'Snack']);

        $this->post('/menus', [
            'category_id' => $this->kopiCategory->id,
            'code' => 'KOP-099',
            'name' => 'Espresso',
            'price' => 15000,
            'stock' => 10,
            'min_stock' => 3,
            'is_available' => '1',
        ])->assertRedirect('/menus');
        $espresso = Menu::where('code', 'KOP-099')->firstOrFail();

        $this->post(route('menus.stock.add', $espresso), [
            'qty' => 5,
            'note' => 'Restock siang',
        ])->assertSessionHas('success');

        $this->assertSame(15, $espresso->fresh()->stock);
        $this->assertDatabaseHas('stock_logs', [
            'menu_id' => $espresso->id,
            'action' => StockLog::ACTION_TAMBAH_STOK,
            'change_qty' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
        ]);

        $this->get('/dashboard')->assertOk();
        $this->get('/stock-logs')->assertOk()->assertSee('Restock siang');
        $this->get('/reports')->assertOk();
    }

    public function test_rest_api_endpoints_work_with_resources_and_validations(): void
    {
        // Unauthenticated API returns 401
        $this->getJson('/api/v1/menus')->assertUnauthorized();

        // Authenticated kasir can fetch menus and create order
        $this->actingAs($this->kasir);

        $this->getJson('/api/v1/menus')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'price', 'stock', 'availability_label']]]);

        // Duplicate menu in same order rejected
        $this->postJson('/api/v1/orders', [
            'customer_name' => 'API Test',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 1],
                ['menu_id' => $this->latte->id, 'qty' => 2],
            ],
        ])->assertUnprocessable();

        // Valid order with pay_now via QRIS
        $createResponse = $this->postJson('/api/v1/orders', [
            'customer_name' => 'API Meja 1',
            'items' => [
                ['menu_id' => $this->latte->id, 'qty' => 2],
                ['menu_id' => $this->nasiGoreng->id, 'qty' => 1],
            ],
            'pay_now' => true,
            'payment_method' => 'qris',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.total_amount', 72000)
            ->assertJsonPath('data.payment_status', 'lunas')
            ->assertJsonPath('data.payments.0.method', 'qris');

        // Kasir forbidden from admin API endpoints
        $this->getJson('/api/v1/stock-logs')->assertForbidden();

        // Admin can add stock via API
        $this->actingAs($this->admin);
        $this->postJson("/api/v1/menus/{$this->latte->id}/stock", ['qty' => 5])
            ->assertOk()
            ->assertJsonPath('data.stock_after', 23);
    }
}
