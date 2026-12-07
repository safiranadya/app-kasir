<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PayOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with(['user', 'items.menu', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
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
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        $order->load(['user', 'items.menu', 'payments']);

        return new OrderResource($order);
    }

    public function pay(PayOrderRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();

        try {
            $payment = $this->orderService->payOrder(
                $order,
                $validated['method'],
                isset($validated['cash_received']) ? (int) $validated['cash_received'] : null,
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => [
                'payment' => new PaymentResource($payment),
                'order' => new OrderResource($order->fresh(['user', 'items.menu', 'payments'])),
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diproses,siap,selesai'],
        ]);

        try {
            $updated = $this->orderService->updateStatus($order, $validated['status']);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Status pesanan diperbarui.',
            'data' => new OrderResource($updated),
        ]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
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
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.',
            'data' => new OrderResource($cancelled),
        ]);
    }
}
