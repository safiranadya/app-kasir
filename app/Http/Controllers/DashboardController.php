<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockLog;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();

        $todayOrdersQuery = Order::query()->whereDate('created_at', $today);

        $todayRevenue = (clone $todayOrdersQuery)
            ->where('payment_status', Order::PAYMENT_LUNAS)
            ->where('status', '!=', Order::STATUS_BATAL)
            ->sum('total_amount');

        $todayOrderCount = (clone $todayOrdersQuery)
            ->where('status', '!=', Order::STATUS_BATAL)
            ->count();

        $activeOrdersCount = Order::query()
            ->whereIn('status', [Order::STATUS_DIPROSES, Order::STATUS_SIAP])
            ->count();

        $unpaidOrdersCount = Order::query()
            ->where('payment_status', Order::PAYMENT_BELUM)
            ->where('status', '!=', Order::STATUS_BATAL)
            ->count();

        $lowStockMenus = Menu::query()
            ->with('category')
            ->lowStock()
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $topMenus = OrderItem::query()
            ->select('menu_id', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(subtotal) as total_sales'))
            ->whereHas('order', fn ($q) => $q->where('status', '!=', Order::STATUS_BATAL))
            ->with('menu.category')
            ->groupBy('menu_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $recentOrders = Order::query()
            ->with(['user', 'items'])
            ->latest()
            ->limit(6)
            ->get();

        $recentStockLogs = StockLog::query()
            ->with(['menu', 'order', 'user'])
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard', compact(
            'todayRevenue',
            'todayOrderCount',
            'activeOrdersCount',
            'unpaidOrdersCount',
            'lowStockMenus',
            'topMenus',
            'recentOrders',
            'recentStockLogs',
        ));
    }
}
