<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['user', 'items', 'latestPayment'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim((string) $request->input('search')).'%';
                $q->where(fn ($sub) => $sub
                    ->where('order_code', 'like', $term)
                    ->orWhere('customer_name', 'like', $term));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        $categories = Category::query()
            ->with(['menus' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $menus = Menu::query()
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $menusMap = $menus->keyBy('id')->map(fn (Menu $menu) => [
            'id' => $menu->id,
            'name' => $menu->name,
            'price' => $menu->price,
            'stock' => $menu->stock,
        ]);

        return view('orders.create', compact('categories', 'menus', 'menusMap'));
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $paymentData = null;
        if ($request->boolean('pay_now') && ! empty($validated['payment_method'])) {
            $paymentData = [
                'method' => $validated['payment_method'],
                'cash_received' => $validated['cash_received'] ?? null,
            ];
        }

        try {
            $order = $this->orderService->createOrder(
                $request->user(),
                $validated['customer_name'],
                $validated['items'],
                $validated['notes'] ?? null,
                $paymentData,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_code} berhasil dibuat dan stok telah dikurangi.");
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.menu', 'payments', 'stockLogs.menu']);

        return view('orders.show', compact('order'));
    }

    public function pay(PayOrderRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $payment = $this->orderService->payOrder(
                $order,
                $validated['method'],
                isset($validated['cash_received']) ? (int) $validated['cash_received'] : null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with(
                'success',
                'Pembayaran berhasil dicatat. Kembalian: Rp '.number_format($payment->change_amount, 0, ',', '.').'.'
            );
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diproses,siap,selesai'],
        ]);

        try {
            $updated = $this->orderService->updateStatus($order, $validated['status']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $updated)
            ->with('success', "Status pesanan diubah menjadi '{$updated->status}'.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $cancelled = $this->orderService->cancelOrder(
                $order,
                $request->user(),
                $validated['reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $cancelled)
            ->with('success', "Pesanan {$cancelled->order_code} dibatalkan dan stok dikembalikan.");
    }

    public function receipt(Order $order): View
    {
        $order->load(['user', 'items.menu', 'latestPayment']);

        return view('orders.receipt', compact('order'));
    }
}
