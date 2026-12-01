<?php

namespace App\Filament\Resources\ProductionOrders\Pages;

use App\Filament\Resources\ProductionOrders\ProductionOrderResource;
use App\Models\BillOfMaterial;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProductionOrder extends CreateRecord
{
    protected static string $resource = ProductionOrderResource::class;

    /**
     * Produk jadi diambil dari BOM yang dipilih, lalu kebutuhan
     * bahan disalin dan diskalakan dari BOM ke perintah ini.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $bom = BillOfMaterial::findOrFail($data['bill_of_material_id']);

        $data['product_id'] = $bom->product_id;
        $data['created_by_id'] = auth()->id();

        $order = static::getModel()::create($data);
        $order->syncItemsFromBom();

        return $order;
    }
}
