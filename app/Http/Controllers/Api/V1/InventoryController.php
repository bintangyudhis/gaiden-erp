<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function stocks(Request $request): JsonResponse
    {
        $stocks = Stock::with(['product:id,sku,name,purchase_price', 'warehouse:id,name'])
            ->when($request->filled('warehouse_id'), function ($query) use ($request) {
                $query->where('warehouse_id', $request->integer('warehouse_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->whereHas('product', fn ($product) => $product
                    ->where('name', 'like', $search)
                    ->orWhere('sku', 'like', $search));
            })
            ->when($request->string('filter')->value() === 'menipis', function ($query) {
                $query->whereColumn('quantity', '<=', 'min_quantity');
            })
            ->when($request->string('filter')->value() === 'minus', function ($query) {
                $query->where('quantity', '<', 0);
            })
            ->orderBy('quantity')
            ->paginate($request->integer('per_page', 15));

        return response()->json($stocks);
    }

    public function movements(Request $request): JsonResponse
    {
        $movements = StockMovement::with(['product:id,sku,name', 'warehouse:id,name'])
            ->when($request->filled('product_id'), function ($query) use ($request) {
                $query->where('product_id', $request->integer('product_id'));
            })
            ->when($request->filled('warehouse_id'), function ($query) use ($request) {
                $query->where('warehouse_id', $request->integer('warehouse_id'));
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json($movements);
    }

    public function opnames(Request $request): JsonResponse
    {
        $opnames = StockOpname::with(['warehouse:id,name', 'countedBy:id,name'])
            ->when($request->filled('warehouse_id'), function ($query) use ($request) {
                $query->where('warehouse_id', $request->integer('warehouse_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('number', 'like', '%'.$request->string('search').'%');
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return response()->json($opnames);
    }

    public function opname(StockOpname $opname): JsonResponse
    {
        $opname->load(['warehouse:id,name', 'branch:id,name', 'countedBy:id,name', 'items.product:id,sku,name']);

        return response()->json($opname);
    }

    public function alerts(Request $request): JsonResponse
    {
        $alerts = Stock::with(['product:id,sku,name', 'warehouse:id,name'])
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->when($request->filled('warehouse_id'), function ($query) use ($request) {
                $query->where('warehouse_id', $request->integer('warehouse_id'));
            })
            ->when($request->string('filter')->value() === 'minus', function ($query) {
                $query->where('quantity', '<', 0);
            })
            ->orderBy('quantity')
            ->paginate($request->integer('per_page', 15));

        return response()->json($alerts);
    }
}
