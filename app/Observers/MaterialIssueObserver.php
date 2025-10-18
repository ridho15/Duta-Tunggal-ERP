<?php

namespace App\Observers;

use App\Models\MaterialIssue;
use App\Models\ManufacturingOrder;
use App\Models\MaterialIssueItem;
use App\Models\ManufacturingOrderMaterial;
use App\Services\ManufacturingJournalService;

class MaterialIssueObserver
{
    /**
     * Handle the MaterialIssue "updated" event.
     */
    public function updated(MaterialIssue $materialIssue): void
    {
        // Always keep total_cost in sync
        $materialIssue->updateTotalCost();

        // If status transitioned to completed, generate journal and update MO usages
        $originalStatus = $materialIssue->getOriginal('status');
        if ($originalStatus !== 'completed' && $materialIssue->status === 'completed') {
            $this->generateJournal($materialIssue);
            $this->createStockMovements($materialIssue);
            $this->updateMoQtyUsed($materialIssue);
        }
    }

    /**
     * Handle the MaterialIssue "created" event.
     */
    public function created(MaterialIssue $materialIssue): void
    {
        // Initialize total cost on create
        $materialIssue->updateTotalCost();

        // If created directly as completed, mirror update behavior
        if ($materialIssue->status === 'completed') {
            $this->generateJournal($materialIssue);
            $this->createStockMovements($materialIssue);
            $this->updateMoQtyUsed($materialIssue);
        }
    }

    protected function generateJournal(MaterialIssue $materialIssue): void
    {
        try {
            $journalService = app(ManufacturingJournalService::class);
            if ($materialIssue->type === 'issue') {
                $journalService->generateJournalForMaterialIssue($materialIssue);
            } else {
                $journalService->generateJournalForMaterialReturn($materialIssue);
            }
        } catch (\Throwable $e) {
            // Swallow to avoid breaking update flow; logging can be added if needed
        }
    }

    protected function updateMoQtyUsed(MaterialIssue $materialIssue): void
    {
        // Resolve target MO: prefer explicit manufacturing_order_id, fallback to production_plan_id
        $mo = null;
        if ($materialIssue->manufacturing_order_id) {
            $mo = ManufacturingOrder::find($materialIssue->manufacturing_order_id);
        }
        if (!$mo && $materialIssue->production_plan_id) {
            $mo = ManufacturingOrder::where('production_plan_id', $materialIssue->production_plan_id)
                ->latest('id')
                ->first();
        }

        if (!$mo) {
            return;
        }

        // For each MO material, aggregate completed ISSUE quantities from MaterialIssueItems
        $mo->loadMissing(['manufacturingOrderMaterial']);

        foreach ($mo->manufacturingOrderMaterial as $mom) {
            // Sum of quantities from completed Material Issues of type 'issue' that relate to this MO
            $issuedQty = MaterialIssueItem::query()
                ->where('product_id', $mom->material_id)
                ->whereHas('materialIssue', function ($q) use ($mo) {
                    $q->where('type', 'issue')
                        ->where('status', 'completed')
                        ->where(function ($q2) use ($mo) {
                            $q2->where('manufacturing_order_id', $mo->id)
                               ->orWhere(function ($q3) use ($mo) {
                                   $q3->whereNull('manufacturing_order_id')
                                      ->where('production_plan_id', $mo->production_plan_id);
                               });
                        });
                })
                ->sum('quantity');

            // Update qty_used to reflect total issued
            if ($mom->qty_used != $issuedQty) {
                $mom->qty_used = $issuedQty;
                $mom->save();
            }
        }
    }

    /**
     * Create stock movements based on completed material issues/returns
     */
    protected function createStockMovements(MaterialIssue $materialIssue): void
    {
        try {
            $materialIssue->loadMissing('items');
            foreach ($materialIssue->items as $item) {
                $value = $item->total_cost ?? ($item->cost_per_unit ? $item->cost_per_unit * $item->quantity : null);

                \App\Models\StockMovement::create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $item->warehouse_id ?? $materialIssue->warehouse_id,
                    'rak_id' => $item->rak_id,
                    'quantity' => $item->quantity,
                    'value' => $value,
                    'type' => $materialIssue->type === 'issue' ? 'manufacture_out' : 'manufacture_in',
                    'date' => $materialIssue->issue_date,
                    'from_model_type' => MaterialIssue::class,
                    'from_model_id' => $materialIssue->id,
                    'meta' => array_filter([
                        'source' => 'material_issue',
                        'material_issue_id' => $materialIssue->id,
                        'material_issue_type' => $materialIssue->type,
                        'material_issue_number' => $materialIssue->issue_number ?? null,
                        'production_plan_id' => $materialIssue->production_plan_id,
                        'manufacturing_order_id' => $materialIssue->manufacturing_order_id,
                    ]),
                ]);
            }
        } catch (\Throwable $e) {
            // Swallow to keep flow; optionally log
        }
    }
}
