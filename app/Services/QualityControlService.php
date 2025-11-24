<?php

namespace App\Services;

use App\Http\Controllers\HelperController;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceiptItem;
use App\Models\QualityControl;
use App\Services\ReturnProductService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class QualityControlService
{
    public function generateQcNumber()
    {
        $date = now()->format('Ymd');

        // Hitung berapa PO pada hari ini
        $last = QualityControl::whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->first();

        $number = 1;

        if ($last) {
            // Ambil nomor urut terakhir
            $lastNumber = intval(substr($last->qc_number, -4));
            $number = $lastNumber + 1;
        }

        return 'QC-' . $date . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
    /**
     * @deprecated This method is no longer used in the main QC flow.
     * The current flow is QC-before-receipt: PurchaseOrder → QC → PurchaseReceipt.
     * This method remains for backward compatibility only.
     *
     * Create a Quality Control record from a PurchaseReceiptItem.
     * This represents the old flow: PurchaseOrder → PurchaseReceipt → QC
     */
    public function createQCFromPurchaseReceiptItem($purchaseReceiptItem, $data)
    {
        $qualityControlService = app(QualityControlService::class);
        $qc_number = $qualityControlService->generateQcNumber();
        $qualityControl = QualityControl::where('qc_number', $qc_number)->first();
        while ($qualityControl) {
            $qc_number = $qc_number . '1';
        }
        return $purchaseReceiptItem->qualityControl()->create([
            'qc_number' => $qc_number,
            'passed_quantity' => $purchaseReceiptItem->qty_accepted,
            'rejected_quantity' => 0,
            'status' => 0,
            'inspected_by' => $data['inspected_by'],
            'warehouse_id' => $purchaseReceiptItem->warehouse_id,
            'product_id' => $purchaseReceiptItem->product_id,
            'rak_id' => $purchaseReceiptItem->rak_id
        ]);
    }

    /**
     * Create a Quality Control record from a PurchaseOrderItem.
     * This does not create receipts immediately; when QC is completed, a receipt
     * will be generated from the QC result.
     *
     * @param \App\Models\PurchaseOrderItem $purchaseOrderItem
     * @param array $data
     * @return \App\Models\QualityControl
     */
    public function createQCFromPurchaseOrderItem($purchaseOrderItem, $data)
    {
        $qualityControl = QualityControl::create([
            'qc_number' => $this->generateQcNumber(),
            'passed_quantity' => $data['passed_quantity'] ?? 0,
            'rejected_quantity' => $data['rejected_quantity'] ?? 0,
            'status' => 0,
            'inspected_by' => $data['inspected_by'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? optional($purchaseOrderItem->purchaseOrder)->warehouse_id,
            'product_id' => $purchaseOrderItem->product_id,
            'rak_id' => $data['rak_id'] ?? null,
            'from_model_type' => \App\Models\PurchaseOrderItem::class,
            'from_model_id' => $purchaseOrderItem->id,
        ]);

        return $qualityControl;
    }

    public function completeQualityControl($qualityControl, $data)
    {
        $productService = app(ProductService::class);
        // Only create stock movement immediately when QC is attached to a PurchaseReceiptItem
        // (existing flow). When QC originates from a PurchaseOrderItem (QC-before-receipt)
        // we defer inventory posting until receipt is created.
        if ($qualityControl->passed_quantity > 0 && $qualityControl->from_model_type === \App\Models\PurchaseReceiptItem::class) {
            $value = null;
            $meta = [];

            $purchaseReceiptItem = $qualityControl->fromModel;
            $unitCost = optional($purchaseReceiptItem->purchaseOrderItem)->unit_price ?? (float) ($purchaseReceiptItem->product->cost_price ?? 0);
            $value = round($unitCost * $qualityControl->passed_quantity, 2);

            $meta = array_filter([
                'source' => 'purchase_receipt',
                'purchase_receipt_id' => $purchaseReceiptItem->purchase_receipt_id,
                'purchase_receipt_item_id' => $purchaseReceiptItem->id,
                'unit_cost' => $unitCost,
                'currency' => optional(optional($purchaseReceiptItem->purchaseOrderItem)->currency)->code,
                'purchase_order_item_id' => optional($purchaseReceiptItem->purchaseOrderItem)->id,
                'receipt_number' => optional($purchaseReceiptItem->purchaseReceipt)->receipt_number,
            ]);

            $productService->createStockMovement(
                $qualityControl->product_id,
                $qualityControl->warehouse_id,
                $qualityControl->passed_quantity,
                'purchase_in',
                Carbon::now(),
                $qualityControl->notes,
                $qualityControl->rak_id,
                $qualityControl,
                $value,
                $meta
            );
        }

        // For QC from PurchaseOrderItem, stock movement will be created when receipt is made
        // This ensures proper sequencing: QC → Receipt → Stock Inbound

        if ($qualityControl->rejected_quantity > 0) {
            $returnProductService = app(ReturnProductService::class);
            $returnData = array_merge($data, [
                'return_number' => $returnProductService->generateReturnNumber(),
                'from_model_id' => $qualityControl->id,
                'from_model_type' => QualityControl::class,
                'warehouse_id' => $qualityControl->warehouse_id,
                'status' => 'draft',
            ]);
            $returnProduct = $qualityControl->returnProduct()->create($returnData);
            $qualityControl->returnProductItem()->create([
                'return_product_id' => $returnProduct->id,
                'product_id' => $qualityControl->product_id,
                'quantity' => $qualityControl->rejected_quantity,
                'condition' => $data['item_condition'] ?? 'damage',
            ]);

            if ($qualityControl->from_model_type === PurchaseReceiptItem::class) {
                $purchaseReceiptItem = $qualityControl->fromModel;

                if ($purchaseReceiptItem && $purchaseReceiptItem->exists) {
                    $purchaseReceiptItem->update([
                        'qty_accepted' => max(0, $purchaseReceiptItem->qty_accepted - $qualityControl->rejected_quantity),
                    ]);
                }
            }
        }

        if ($qualityControl->from_model_type == 'App\Models\Production' && $qualityControl->passed_quantity >= $qualityControl->fromModel->manufacturingOrder->quantity) {
            $qualityControl->fromModel->manufacturingOrder->update([
                'status' => 'completed'
            ]);
            HelperController::sendNotification(isSuccess: true, title: "Information", message: "Manufacturing Completed");
        }

        $qualityControl->update([
            'status' => 1,
            'date_send_stock' => Carbon::now()
        ]);

        // Post inventory journal entries for purchase receipt items
        // Journal entries are now created when "Masuk Stock" button is clicked, not automatically on QC completion
        // if ($qualityControl->from_model_type === \App\Models\PurchaseReceiptItem::class) {
        //     $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        //     $purchaseReceiptService->postItemInventoryAfterQC($qualityControl->fromModel);
        // }

        // If QC originated from a PurchaseOrderItem (new QC-before-receipt flow),
        // create PurchaseReceipt/Item from QC, create temporary procurement journal,
        // then post inventory for that created receipt item.
        if ($qualityControl->from_model_type === \App\Models\PurchaseOrderItem::class) {
            \Illuminate\Support\Facades\Log::info('QC from PurchaseOrderItem detected, creating receipt from QC');
            // QC originated from PO item (QC-before-receipt flow):
            // - create PurchaseReceipt + PurchaseReceiptItem from QC
            // - create temporary procurement journal for the created receipt item (handled in createReceiptFromQC)
            // - do NOT post inventory here; inventory posting is deferred to when the PurchaseReceipt is posted
            $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);

            // Create receipt and receipt item from QC (this will create the temporary procurement journal)
            $receiptItem = $purchaseReceiptService->createReceiptFromQC($qualityControl);

            if ($receiptItem) {
                // Update receipt status based on QC items (helper on model)
                try {
                    $receiptItem->purchaseReceipt->updateStatusBasedOnQCItems();
                } catch (\Throwable $e) {
                    // ignore errors here; receipt/status update is best-effort
                }
            }
        }
    }

    public function checkPenerimaanBarang($qualityControl)
    {
        $purchaseOrder = PurchaseOrder::whereHas('purchaseOrderItem', function ($query) use ($qualityControl) {
            $query->whereHas('purchaseReceiptItem', function ($query) use ($qualityControl) {
                $query->where('is_sent', 1)->whereHas('qualityControl', function ($query) use ($qualityControl) {
                    $query->where('status', 1)->where('id', $qualityControl->id);
                });
            });
        })->first();

        $totalQuantityDibutuhkan = 0;
        $totalQuantityYangDiterima = 0;
        if ($purchaseOrder) {
            foreach ($purchaseOrder->purchaseOrderItem as $purchaseOrderItem) {
                $totalQuantityDibutuhkan += $purchaseOrderItem->quantity;
                foreach ($purchaseOrderItem->purchaseReceiptItem as $purchaseReceiptItem) {
                    $totalQuantityYangDiterima += $purchaseReceiptItem->qualityControl->passed_quantity;
                }
            }
            if ($totalQuantityDibutuhkan == $totalQuantityYangDiterima) {
                $purchaseOrder->update([
                    'status' => 'completed',
                    'completed_by' => Auth::user()->id,
                    'completed_at' => Carbon::now()
                ]);

                HelperController::sendNotification(isSuccess: true, message: 'Purchase Order Completed', title: 'Information');
            }
        }
    }
}
