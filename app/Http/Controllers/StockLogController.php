<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockLogController extends Controller
{
    public function index(Request $request): View
    {
        $menus = Menu::query()->orderBy('name')->get(['id', 'code', 'name']);

        $logs = StockLog::query()
            ->with(['menu', 'order', 'user'])
            ->when($request->filled('menu_id'), fn ($q) => $q->where('menu_id', $request->integer('menu_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->string('date')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('stock-logs.index', compact('logs', 'menus'));
    }
}
