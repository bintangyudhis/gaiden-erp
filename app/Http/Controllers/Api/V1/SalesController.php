<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function invoices(Request $request): JsonResponse
    {
        $invoices = SalesInvoice::with(['contact:id,name,code', 'salesOrder:id,number'])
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
