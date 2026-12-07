<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockLogResource;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $logs = StockLog::query()
            ->with(['menu', 'order', 'user'])
            ->when($request->filled('menu_id'), fn ($q) => $q->where('menu_id', $request->integer('menu_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return StockLogResource::collection($logs);
    }
}
