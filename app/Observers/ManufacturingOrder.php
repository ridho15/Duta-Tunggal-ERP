<?php

namespace App\Observers;

use App\Models\ManufacturingOrder as ModelsManufacturingOrder;
use App\Models\StockMovement;
use Carbon\Carbon;

class ManufacturingOrder
{
    public function updated(ModelsManufacturingOrder $manufacturingOrder): void
    {
        // Stock movements are handled by MaterialIssue (for raw material out/return)
        // and FinishedGoodsCompletion (for finished goods in). Avoid creating
        // movements here to prevent double counting.
    }
}
