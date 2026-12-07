<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockLog;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Kedai',
            'email' => 'admin@kopikasir.test',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $kasir = User::create([
            'name' => 'Budi Kasir',
            'email' => 'kasir@kopikasir.test',
            'role' => User::ROLE_KASIR,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $kopi = Category::create([
            'name' => 'Kopi',
            'slug' => 'kopi',
            'description' => 'Aneka minuman kopi panas dan dingin',
        ]);
        $nonKopi = Category::create([
            'name' => 'Non-Kopi',
            'slug' => 'non-kopi',
            'description' => 'Teh, matcha, cokelat, dan minuman segar',
        ]);
        $makanan = Category::create([
            'name' => 'Makanan Berat',
            'slug' => 'makanan-berat',
            'description' => 'Menu makanan utama kantin',
        ]);
        $snack = Category::create([
            'name' => 'Snack',
            'slug' => 'snack',
            'description' => 'Camilan pendamping kopi',
        ]);

        $menusData = [
            ['category_id' => $kopi->id, 'code' => 'KOP-001', 'name' => 'Kopi Latte', 'price' => 22000, 'stock' => 20, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $kopi->id, 'code' => 'KOP-002', 'name' => 'Americano', 'price' => 18000, 'stock' => 25, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $kopi->id, 'code' => 'KOP-003', 'name' => 'Es Kopi Susu Gula Aren', 'price' => 20000, 'stock' => 30, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $kopi->id, 'code' => 'KOP-004', 'name' => 'Cappuccino', 'price' => 23000, 'stock' => 4, 'min_stock' => 5, 'is_available' => true],

            ['category_id' => $nonKopi->id, 'code' => 'NON-001', 'name' => 'Matcha Latte', 'price' => 24000, 'stock' => 15, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $nonKopi->id, 'code' => 'NON-002', 'name' => 'Es Cokelat Klasik', 'price' => 20000, 'stock' => 18, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $nonKopi->id, 'code' => 'NON-003', 'name' => 'Lychee Tea', 'price' => 16000, 'stock' => 0, 'min_stock' => 5, 'is_available' => false],

            ['category_id' => $makanan->id, 'code' => 'MKN-001', 'name' => 'Nasi Goreng', 'price' => 28000, 'stock' => 15, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $makanan->id, 'code' => 'MKN-002', 'name' => 'Mie Goreng Spesial', 'price' => 25000, 'stock' => 12, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $makanan->id, 'code' => 'MKN-003', 'name' => 'Chicken Rice Bowl', 'price' => 30000, 'stock' => 10, 'min_stock' => 4, 'is_available' => true],

            ['category_id' => $snack->id, 'code' => 'SNK-001', 'name' => 'Croissant Butter', 'price' => 18000, 'stock' => 3, 'min_stock' => 5, 'is_available' => true],
            ['category_id' => $snack->id, 'code' => 'SNK-002', 'name' => 'Kentang Goreng', 'price' => 15000, 'stock' => 20, 'min_stock' => 5, 'is_available' => true],
        ];

        $menus = [];
        foreach ($menusData as $data) {
            $menu = Menu::create($data);
            $menus[$menu->code] = $menu;

            if ($menu->stock > 0) {
                StockLog::create([
                    'menu_id' => $menu->id,
                    'user_id' => $admin->id,
                    'action' => StockLog::ACTION_TAMBAH_STOK,
                    'change_qty' => $menu->stock,
                    'stock_before' => 0,
                    'stock_after' => $menu->stock,
                    'note' => 'Stok awal pembukaan kedai',
                ]);
            }
        }

        /** @var OrderService $orderService */
        $orderService = app(OrderService::class);

        // Contoh pesanan 1: sudah lunas & selesai
        $order1 = $orderService->createOrder(
            $kasir,
            'Meja 01 - Andi',
            [
                ['menu_id' => $menus['KOP-003']->id, 'qty' => 2, 'note' => 'Less ice'],
                ['menu_id' => $menus['SNK-002']->id, 'qty' => 1],
            ],
            'Antar ke meja pojok',
            ['method' => Payment::METHOD_TUNAI, 'cash_received' => 60000],
        );
        $orderService->updateStatus($order1, Order::STATUS_SIAP);
        $orderService->updateStatus($order1, Order::STATUS_SELESAI);

        // Contoh pesanan 2: masih diproses & belum dibayar (siap untuk demo pembatalan oleh Admin)
        $orderService->createOrder(
            $kasir,
            'Meja 03 - Sinta',
            [
                ['menu_id' => $menus['KOP-002']->id, 'qty' => 1],
                ['menu_id' => $menus['MKN-002']->id, 'qty' => 1],
            ],
            null,
            null,
        );
    }
}
