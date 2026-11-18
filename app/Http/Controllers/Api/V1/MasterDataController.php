<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Employee;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function products(Request $request): JsonResponse
    {
        $products = Product::with(['category:id,name', 'unit:id,name,symbol'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('search').'%')
                    ->orWhere('sku', 'like', '%'.$request->string('search').'%');
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return response()->json($products);
    }

    public function contacts(Request $request): JsonResponse
    {
        $contacts = Contact::query()
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->string('type'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('search').'%')
                    ->orWhere('code', 'like', '%'.$request->string('search').'%');
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return response()->json($contacts);
    }

    public function employees(Request $request): JsonResponse
    {
        $employees = Employee::with(['branch:id,name', 'department:id,name', 'designation:id,name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('search').'%')
                    ->orWhere('code', 'like', '%'.$request->string('search').'%');
            })
            ->when($request->filled('department_id'), function ($query) use ($request) {
                $query->where('department_id', $request->integer('department_id'));
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return response()->json($employees);
    }
}
