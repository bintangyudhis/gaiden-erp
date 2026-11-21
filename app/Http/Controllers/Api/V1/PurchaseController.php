<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function purchaseOrders(Request $request): JsonResponse
    {
        $orders = PurchaseOrder::with(['contact:id,name,code', 'warehouse:id,name'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('number', 'like', '%'.$request->string('search').'%');
            })
            ->orderByDesc('date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($orders);
    }

    public function invoices(Request $request): JsonResponse
    {
        $invoices = PurchaseInvoice::with(['contact:id,name,code', 'warehouse:id,name'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('number', 'like', '%'.$request->string('search').'%');
            })
            ->orderByDesc('date')
            ->paginate($request->integer('per_page', 15));

        return response()->json($invoices);
    }
}
