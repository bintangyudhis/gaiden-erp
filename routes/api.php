<?php

use App\Http\Controllers\Api\V1\AccountingController;
use App\Http\Controllers\Api\V1\CrmController;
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
    Route::get('/akuntansi/akun', [AccountingController::class, 'accounts']);
    Route::get('/akuntansi/akun/{account}', [AccountingController::class, 'account']);
    Route::get('/akuntansi/jurnal', [AccountingController::class, 'journalEntries']);
    Route::get('/akuntansi/jurnal/{journalEntry}', [AccountingController::class, 'journalEntry']);
    Route::get('/akuntansi/buku-besar/{account}', [AccountingController::class, 'ledger']);
    Route::get('/akuntansi/neraca-saldo', [AccountingController::class, 'trialBalance']);
    Route::get('/akuntansi/laporan/neraca', [AccountingController::class, 'neraca']);
    Route::get('/akuntansi/laporan/laba-rugi', [AccountingController::class, 'labaRugi']);
    Route::get('/akuntansi/laporan/arus-kas', [AccountingController::class, 'arusKas']);
    Route::get('/crm/tahap', [CrmController::class, 'stages']);
    Route::get('/crm/leads', [CrmController::class, 'leads']);
    Route::post('/crm/leads', [CrmController::class, 'storeLead']);
    Route::get('/crm/leads/{lead}', [CrmController::class, 'lead']);
    Route::put('/crm/leads/{lead}', [CrmController::class, 'updateLead']);
    Route::get('/crm/leads/{lead}/aktivitas', [CrmController::class, 'activities']);
    Route::post('/crm/leads/{lead}/aktivitas', [CrmController::class, 'storeActivity']);
    Route::post('/crm/leads/{lead}/konversi', [CrmController::class, 'convert']);
    Route::post('/crm/aktivitas/{activity}/selesai', [CrmController::class, 'completeActivity']);
});
