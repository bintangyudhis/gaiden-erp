<?php

use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\SalesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/produk', [MasterDataController::class, 'products']);
    Route::get('/kontak', [MasterDataController::class, 'contacts']);
    Route::get('/karyawan', [MasterDataController::class, 'employees']);
    Route::get('/penjualan', [SalesController::class, 'invoices']);
    Route::get('/pembelian', [PurchaseController::class, 'purchaseOrders']);
    Route::get('/pembelian/invoice', [PurchaseController::class, 'invoices']);
    Route::get('/stok', [InventoryController::class, 'stocks']);
    Route::get('/stok/mutasi', [InventoryController::class, 'movements']);
    Route::get('/stok/opname', [InventoryController::class, 'opnames']);
    Route::get('/stok/opname/{opname}', [InventoryController::class, 'opname']);
    Route::get('/stok/peringatan', [InventoryController::class, 'alerts']);
});
