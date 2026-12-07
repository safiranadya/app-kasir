<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->string('start_date'))->startOfDay()
            : today()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->string('end_date'))->endOfDay()
            : today()->endOfDay();

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $ordersQuery = Order::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        $paidOrders = (clone $ordersQuery)
            ->where('payment_status', Order::PAYMENT_LUNAS)
            ->where('status', '!=', Order::STATUS_BATAL);

        $totalRevenue = (clone $paidOrders)->sum('total_amount');
        $paidOrderCount = (clone $paidOrders)->count();
        $unpaidOrderCount = (clone $ordersQuery)
            ->where('payment_status', Order::PAYMENT_BELUM)
            ->where('status', '!=', Order::STATUS_BATAL)
            ->count();
        $cancelledOrderCount = (clone $ordersQuery)
            ->where('status', Order::STATUS_BATAL)
            ->count();

        $paymentByMethod = Payment::query()
            ->select('method', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as total_amount'))
            ->whereHas('order', function ($q) use ($startDate, $endDate): void {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->where('status', '!=', Order::STATUS_BATAL);
            })
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        $topMenus = OrderItem::query()
            ->select('menu_id', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(subtotal) as total_sales'))
            ->whereHas('order', function ($q) use ($startDate, $endDate): void {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->where('status', '!=', Order::STATUS_BATAL);
            })
            ->with('menu.category')
            ->groupBy('menu_id')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $orders = (clone $ordersQuery)
            ->with(['user', 'latestPayment'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'totalRevenue' => $totalRevenue,
            'paidOrderCount' => $paidOrderCount,
            'unpaidOrderCount' => $unpaidOrderCount,
            'cancelledOrderCount' => $cancelledOrderCount,
            'paymentByMethod' => $paymentByMethod,
            'topMenus' => $topMenus,
            'orders' => $orders,
        ]);
    }
}
