<?php

namespace App\Observers;

use App\Models\PurchaseReceipt;
use App\Services\PurchaseReceiptService;

class PurchaseReceiptObserver
{
    protected $purchaseReceiptService;

    public function __construct(PurchaseReceiptService $purchaseReceiptService)
    {
        $this->purchaseReceiptService = $purchaseReceiptService;
    }

    public function updated(PurchaseReceipt $purchaseReceipt)
    {
        // Zero out temporary procurement positions should be called explicitly
        // during QC approval process, not automatically when receipt status changes
    }
}