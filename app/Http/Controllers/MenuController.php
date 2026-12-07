<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddStockRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $categories = Category::query()->orderBy('name')->get();

        $menus = Menu::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.trim((string) $request->input('search')).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('code', 'like', $term));
            })
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('menus.index', compact('menus', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();

        return view('menus.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:30', 'unique:menus,code'],
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $stock = (int) $validated['stock'];

        Menu::create([
            'category_id' => (int) $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'stock' => $stock,
            'min_stock' => (int) $validated['min_stock'],
            'is_available' => $stock > 0 && $request->boolean('is_available', true),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        $categories = Category::query()->orderBy('name')->get();

        return view('menus.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('menus', 'code')->ignore($menu->id)],
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $menu->update([
            'category_id' => (int) $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'min_stock' => (int) $validated['min_stock'],
            'is_available' => $menu->stock > 0 && $request->boolean('is_available'),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->orderItems()->exists()) {
            return redirect()
                ->route('menus.index')
                ->with('error', 'Menu tidak dapat dihapus karena sudah pernah dipesan. Nonaktifkan saja jika tidak dijual.');
        }

        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', 'Menu berhasil dihapus.');
    }

    public function addStock(AddStockRequest $request, Menu $menu): RedirectResponse
    {
        try {
            $log = $this->stockService->addStock(
                $menu,
                $request->user(),
                $request->integer('qty'),
                $request->input('note'),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Stok {$menu->name} bertambah {$log->change_qty} (sekarang {$log->stock_after})."
        );
    }
}
