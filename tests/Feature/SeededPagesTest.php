<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_database_renders_all_pages_without_errors(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@kopikasir.test')->firstOrFail();
        $kasir = User::where('email', 'kasir@kopikasir.test')->firstOrFail();
        $menu = Menu::firstOrFail();
        $order = Order::firstOrFail();

        $this->get('/login')->assertOk()->assertSee('KopiKasir');

        $this->actingAs($kasir);
        $this->get('/dashboard')->assertOk()->assertSee('KopiKasir');
        $this->get('/orders/create')->assertOk()->assertSee('Kopi Latte');
        $this->get('/orders')->assertOk()->assertSee($order->order_code);
        $this->get("/orders/{$order->id}")->assertOk()->assertSee($order->order_code);

        $this->actingAs($admin);
        $this->get('/dashboard')->assertOk();
        $this->get('/categories')->assertOk()->assertSee('Kopi');
        $this->get('/menus')->assertOk()->assertSee('Kopi Latte');
        $this->get('/menus/create')->assertOk();
        $this->get("/menus/{$menu->id}/edit")->assertOk();
        $this->get('/stock-logs')->assertOk();
        $this->get('/reports')->assertOk();
    }
}
