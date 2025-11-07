<?php

namespace App\Observers;

use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;

class PurchaseOrderObserver
{
    protected $purchaseOrderService;

    public function __construct(PurchaseOrderService $purchaseOrderService)
    {
        $this->purchaseOrderService = $purchaseOrderService;
    }

    /**
     * Handle the PurchaseOrder "saving" event.
     * This will be triggered when purchaseOrderItem or purchaseOrderBiaya relationships are updated
     */
    public function saving(PurchaseOrder $purchaseOrder): void
    {
        // Skip if this is already being called from updateTotalAmount to prevent infinite loop
        // Use the same flag as PurchaseOrderService
        if (\App\Services\PurchaseOrderService::isUpdatingTotalAmount()) {
            return;
        }

        // Update total amount whenever purchase order is saved
        // This ensures biaya lain is always included in total calculation
        $this->purchaseOrderService->updateTotalAmount($purchaseOrder);
    }

    /**
     * Handle the PurchaseOrder "created" event.
     */
    public function created(PurchaseOrder $purchaseOrder): void
    {
        // Update total amount when purchase order is first created
        $this->purchaseOrderService->updateTotalAmount($purchaseOrder);
    }

    /**
     * Handle the PurchaseOrder "updated" event.
     */
    public function updated(PurchaseOrder $purchaseOrder): void
    {
        // Update total amount when purchase order is updated
        $this->purchaseOrderService->updateTotalAmount($purchaseOrder);
    }
}