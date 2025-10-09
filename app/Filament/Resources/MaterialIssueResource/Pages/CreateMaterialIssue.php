<?php

namespace App\Filament\Resources\MaterialIssueResource\Pages;

use App\Filament\Resources\MaterialIssueResource;
use App\Models\MaterialIssue;
use App\Services\ManufacturingJournalService;
use App\Services\ManufacturingService;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateMaterialIssue extends CreateRecord
{
    protected static string $resource = MaterialIssueResource::class;

    protected function afterCreate(): void
    {
        // 1) Refresh material fulfillment on related plan
        /** @var MaterialIssue $mi */
        $mi = $this->record;
        if ($mi->production_plan_id) {
            try {
                $manufacturingService = app(ManufacturingService::class);
                $manufacturingService->updateMaterialFulfillment($mi->productionPlan);
            } catch (\Throwable $e) {
                // ignore
            }
        }

        // 2) Auto journal if created directly as completed
        /** @var MaterialIssue $mi */
        if ($mi->status === 'completed') {
            try {
                $journalService = app(ManufacturingJournalService::class);
                if ($mi->type === 'issue') {
                    $journalService->generateJournalForMaterialIssue($mi);
                } else {
                    $journalService->generateJournalForMaterialReturn($mi);
                }
                // And ensure MO qty_used aggregation is up to date
                $this->updateMoQtyUsed($mi);
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    /**
     * Mirror the observer's MO qty_used aggregation for the case when a record
     * is created directly in 'completed' status (no status transition happens).
     */
    private function updateMoQtyUsed(MaterialIssue $materialIssue): void
    {
        // Resolve target MO: prefer explicit manufacturing_order_id, fallback to production_plan_id
        $mo = null;
        if ($materialIssue->manufacturing_order_id) {
            $mo = \App\Models\ManufacturingOrder::find($materialIssue->manufacturing_order_id);
        }
        if (!$mo && $materialIssue->production_plan_id) {
            $mo = \App\Models\ManufacturingOrder::where('production_plan_id', $materialIssue->production_plan_id)
                ->latest('id')
                ->first();
        }

        if (!$mo) {
            return;
        }

        $mo->loadMissing(['manufacturingOrderMaterial']);

        foreach ($mo->manufacturingOrderMaterial as $mom) {
            // Sum of quantities from completed Material Issues of type 'issue' that relate to this MO
            $issuedQty = \App\Models\MaterialIssueItem::query()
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

            if ($mom->qty_used != $issuedQty) {
                $mom->qty_used = $issuedQty;
                $mom->save();
            }
        }
    }
}
