<?php

namespace App\Filament\Resources\DeliveryOrderResource\Pages;

use App\Filament\Resources\DeliveryOrderResource;
use App\Models\DeliveryOrder;
use App\Services\DeliveryOrderItemService;
use App\Services\DeliveryOrderService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrder extends CreateRecord
{
    protected static string $resource = DeliveryOrderResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Validate warehouse confirmation for all selected sales orders
        $salesOrderIds = $data['sales_order_id'] ?? [];
        if (!empty($salesOrderIds)) {
            foreach ($salesOrderIds as $salesOrderId) {
                $salesOrder = \App\Models\SaleOrder::find($salesOrderId);
                if (!$salesOrder) {
                    throw new \Exception("Sales Order dengan ID {$salesOrderId} tidak ditemukan.");
                }
                
                if ($salesOrder->status !== 'confirmed') {
                    throw new \Exception("Sales Order {$salesOrder->so_number} belum dikonfirmasi warehouse (status: {$salesOrder->status}).");
                }
                
                if (!$salesOrder->warehouse_confirmed_at) {
                    throw new \Exception("Sales Order {$salesOrder->so_number} belum memiliki tanggal konfirmasi warehouse.");
                }
            }
            
            // Set warehouse_id from the first sales order (assuming all sales orders from same warehouse)
            $firstSalesOrder = \App\Models\SaleOrder::find($salesOrderIds[0]);
            if ($firstSalesOrder && !$data['warehouse_id']) {
                $data['warehouse_id'] = $firstSalesOrder->warehouse_id;
            }
        }

        // Additional validation before creating
        app(DeliveryOrderItemService::class)->validateItemsForSalesOrder(
            (int) ($data['sales_order_id'] ?? 0),
            $data['deliveryOrderItem'] ?? []
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        $deliveryOrder = $this->record;
        
        // Post delivery order to general ledger
        $deliveryOrderService = app(DeliveryOrderService::class);
        $result = $deliveryOrderService->postDeliveryOrder($deliveryOrder);
        
        if ($result['status'] === 'posted') {
            Notification::make()
                ->title('Delivery Order Posted Successfully')
                ->body('Delivery order has been posted to the general ledger with inventory reduction.')
                ->success()
                ->send();
        } elseif ($result['status'] === 'error') {
            Notification::make()
                ->title('Posting Failed')
                ->body($result['message'])
                ->danger()
                ->send();
        }
        // If status is 'skipped', it means already posted, so no notification needed
    }
}
