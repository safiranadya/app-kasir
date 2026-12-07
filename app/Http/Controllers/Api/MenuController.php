<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddStockRequest;
use App\Http\Resources\MenuResource;
use App\Http\Resources\StockLogResource;
use App\Models\Menu;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $menus = Menu::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('available_only'), fn ($q) => $q->where('is_available', true)->where('stock', '>', 0))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return MenuResource::collection($menus);
    }

    public function show(Menu $menu): MenuResource
    {
        $menu->load('category');

        return new MenuResource($menu);
    }

    public function addStock(AddStockRequest $request, Menu $menu): JsonResponse
    {
        try {
            $log = $this->stockService->addStock(
                $menu,
                $request->user(),
                $request->integer('qty'),
                $request->input('note'),
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $log->load(['menu', 'user']);

        return response()->json([
            'message' => 'Stok berhasil ditambahkan.',
            'data' => new StockLogResource($log),
        ]);
    }
}
