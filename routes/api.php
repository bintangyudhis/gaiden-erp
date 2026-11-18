<?php

use App\Http\Controllers\Api\V1\MasterDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/produk', [MasterDataController::class, 'products']);
    Route::get('/kontak', [MasterDataController::class, 'contacts']);
    Route::get('/karyawan', [MasterDataController::class, 'employees']);
});
