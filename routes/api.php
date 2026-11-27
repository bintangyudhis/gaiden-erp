<?php

use App\Http\Controllers\Api\V1\AccountingController;
use App\Http\Controllers\Api\V1\CrmController;
use App\Http\Controllers\Api\V1\HrController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Support\ApiTokenAbilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/produk', [MasterDataController::class, 'products'])->middleware('abilities:'.ApiTokenAbilities::BACA_PRODUK);
    Route::get('/kontak', [MasterDataController::class, 'contacts'])->middleware('abilities:'.ApiTokenAbilities::BACA_KONTAK);
    Route::get('/karyawan', [MasterDataController::class, 'employees'])->middleware('abilities:'.ApiTokenAbilities::BACA_KARYAWAN);
    Route::get('/hr/absensi', [HrController::class, 'attendances'])->middleware('abilities:'.ApiTokenAbilities::BACA_HR);
    Route::get('/hr/cuti', [HrController::class, 'leaveRequests'])->middleware('abilities:'.ApiTokenAbilities::BACA_HR);
    Route::get('/hr/penggajian', [HrController::class, 'payrolls'])->middleware('abilities:'.ApiTokenAbilities::BACA_HR);
    Route::get('/penjualan', [SalesController::class, 'invoices'])->middleware('abilities:'.ApiTokenAbilities::BACA_PENJUALAN);
    Route::get('/penjualan/penawaran', [SalesController::class, 'quotations'])->middleware('abilities:'.ApiTokenAbilities::BACA_PENJUALAN);
    Route::get('/penjualan/order', [SalesController::class, 'salesOrders'])->middleware('abilities:'.ApiTokenAbilities::BACA_PENJUALAN);
    Route::get('/penjualan/order/{salesOrder}', [SalesController::class, 'salesOrder'])->middleware('abilities:'.ApiTokenAbilities::BACA_PENJUALAN);
    Route::get('/pembelian', [PurchaseController::class, 'purchaseOrders'])->middleware('abilities:'.ApiTokenAbilities::BACA_PEMBELIAN);
    Route::get('/pembelian/order/{purchaseOrder}', [PurchaseController::class, 'purchaseOrder'])->middleware('abilities:'.ApiTokenAbilities::BACA_PEMBELIAN);
    Route::get('/pembelian/invoice', [PurchaseController::class, 'invoices'])->middleware('abilities:'.ApiTokenAbilities::BACA_PEMBELIAN);
    Route::get('/stok', [InventoryController::class, 'stocks'])->middleware('abilities:'.ApiTokenAbilities::BACA_STOK);
    Route::get('/stok/mutasi', [InventoryController::class, 'movements'])->middleware('abilities:'.ApiTokenAbilities::BACA_STOK);
    Route::get('/stok/opname', [InventoryController::class, 'opnames'])->middleware('abilities:'.ApiTokenAbilities::BACA_STOK);
    Route::get('/stok/opname/{opname}', [InventoryController::class, 'opname'])->middleware('abilities:'.ApiTokenAbilities::BACA_STOK);
    Route::get('/stok/peringatan', [InventoryController::class, 'alerts'])->middleware('abilities:'.ApiTokenAbilities::BACA_STOK);
    Route::get('/akuntansi/akun', [AccountingController::class, 'accounts'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/akun/{account}', [AccountingController::class, 'account'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/jurnal', [AccountingController::class, 'journalEntries'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/jurnal/{journalEntry}', [AccountingController::class, 'journalEntry'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/buku-besar/{account}', [AccountingController::class, 'ledger'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/neraca-saldo', [AccountingController::class, 'trialBalance'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/laporan/neraca', [AccountingController::class, 'neraca'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/laporan/laba-rugi', [AccountingController::class, 'labaRugi'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/akuntansi/laporan/arus-kas', [AccountingController::class, 'arusKas'])->middleware('abilities:'.ApiTokenAbilities::BACA_AKUNTANSI);
    Route::get('/crm/tahap', [CrmController::class, 'stages'])->middleware('abilities:'.ApiTokenAbilities::BACA_CRM);
    Route::get('/crm/leads', [CrmController::class, 'leads'])->middleware('abilities:'.ApiTokenAbilities::BACA_CRM);
    Route::post('/crm/leads', [CrmController::class, 'storeLead'])->middleware('abilities:'.ApiTokenAbilities::TULIS_CRM);
    Route::get('/crm/leads/{lead}', [CrmController::class, 'lead'])->middleware('abilities:'.ApiTokenAbilities::BACA_CRM);
    Route::put('/crm/leads/{lead}', [CrmController::class, 'updateLead'])->middleware('abilities:'.ApiTokenAbilities::TULIS_CRM);
    Route::get('/crm/leads/{lead}/aktivitas', [CrmController::class, 'activities'])->middleware('abilities:'.ApiTokenAbilities::BACA_CRM);
    Route::post('/crm/leads/{lead}/aktivitas', [CrmController::class, 'storeActivity'])->middleware('abilities:'.ApiTokenAbilities::TULIS_CRM);
    Route::post('/crm/leads/{lead}/konversi', [CrmController::class, 'convert'])->middleware('abilities:'.ApiTokenAbilities::TULIS_CRM);
    Route::post('/crm/aktivitas/{activity}/selesai', [CrmController::class, 'completeActivity'])->middleware('abilities:'.ApiTokenAbilities::TULIS_CRM);
});
