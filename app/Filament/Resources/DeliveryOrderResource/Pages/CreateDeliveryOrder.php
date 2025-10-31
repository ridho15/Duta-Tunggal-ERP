<?php

namespace App\Filament\Resources\DeliveryOrderResource\Pages;

use App\Filament\Resources\DeliveryOrderResource;
use App\Services\DeliveryOrderItemService;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrder extends CreateRecord
{
    protected static string $resource = DeliveryOrderResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Additional validation before creating
        app(DeliveryOrderItemService::class)->validateItemsForSalesOrder(
            (int) ($data['sales_order_id'] ?? 0),
            $data['deliveryOrderItem'] ?? []
        );

        return $data;
    }
}
