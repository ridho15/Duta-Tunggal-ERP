<?php

namespace App\Models;

use App\Traits\LogsGlobalActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use App\Http\Controllers\HelperController;

class PurchaseReceipt extends Model
{
    use SoftDeletes, HasFactory,LogsGlobalActivity;
    protected $table = 'purchase_receipts';
    protected $fillable = [
        'receipt_number',
        'purchase_order_id',
        'receipt_date',
        'received_by',
        'notes',
        'currency_id',
        'other_cost',
        'status' // draft, partial, completed
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id')->withDefault();
    }

    public function purchaseReceiptItem()
    {
        return $this->hasMany(PurchaseReceiptItem::class, 'purchase_receipt_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by')->withDefault();
    }

    public function purchaseReceiptPhoto()
    {
        return $this->hasMany(PurchaseReceiptPhoto::class, 'purchase_receipt_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id')->withDefault();
    }

    public function purchaseReceiptBiaya()
    {
        return $this->hasMany(PurchaseReceiptBiaya::class, 'purchase_receipt_id');
    }

    /**
     * Update purchase receipt status based on QC items sent status
     * - completed: all items sent to QC
     * - partial: some items sent to QC
     * - draft: no items sent to QC
     */
    public function updateStatusBasedOnQCItems()
    {
        $totalItems = $this->purchaseReceiptItem()->count();
        $sentItems = $this->purchaseReceiptItem()->where('is_sent', true)->count();

        if ($totalItems === 0) {
            $this->status = 'draft';
        } elseif ($sentItems === $totalItems) {
            $this->status = 'completed';
        } elseif ($sentItems > 0) {
            $this->status = 'partial';
        } else {
            $this->status = 'draft';
        }

        $this->save();
    }

    protected static function booted()
    {
        static::created(function ($purchaseReceipt) {
            // Process stock movement for pre-QC items when receipt is created
            $receiptService = app(\App\Services\PurchaseReceiptService::class);
            $receiptService->processStockMovementForPreQcItems($purchaseReceipt);
        });

        // When a PurchaseReceipt's status becomes 'completed', evaluate the
        // related PurchaseOrder and mark it completed if all items are fulfilled.
        static::updated(function ($purchaseReceipt) {
            if (! $purchaseReceipt->isDirty('status')) {
                return;
            }

            if ($purchaseReceipt->status !== 'completed') {
                return;
            }

            $purchaseOrder = $purchaseReceipt->purchaseOrder;
            if (! $purchaseOrder || ! $purchaseOrder->exists) {
                return;
            }

            // Sum required quantity on PO and sum accepted qty from all receipts
            $totalNeeded = $purchaseOrder->purchaseOrderItem()->sum('quantity');
            $totalReceived = 0;
            foreach ($purchaseOrder->purchaseOrderItem as $poItem) {
                $totalReceived += (float) $poItem->purchaseReceiptItem()->sum('qty_accepted');
            }

            if ($totalNeeded > 0 && $totalReceived >= $totalNeeded) {
                $purchaseOrder->update([
                    'status' => 'completed',
                    'completed_by' => Auth::id() ?? null,
                    'completed_at' => Carbon::now(),
                ]);

                // Notify via helper (best-effort)
                try {
                    HelperController::sendNotification(isSuccess: true, message: 'Purchase Order Completed', title: 'Information');
                } catch (\Throwable $e) {
                    // swallow notification errors
                }
            }
        });

        static::deleting(function ($purchaseReceipt) {
            if ($purchaseReceipt->isForceDeleting()) {
                $purchaseReceipt->purchaseReceiptItem()->forceDelete();
                $purchaseReceipt->purchaseReceiptPhoto()->forceDelete();
                $purchaseReceipt->purchaseReceiptBiaya()->forceDelete();
            } else {
                $purchaseReceipt->purchaseReceiptItem()->delete();
                $purchaseReceipt->purchaseReceiptPhoto()->delete();
                $purchaseReceipt->purchaseReceiptBiaya()->delete();
            }
        });

        static::restoring(function ($purchaseReceipt) {
            $purchaseReceipt->purchaseReceiptItem()->withTrashed()->restore();
            $purchaseReceipt->purchaseReceiptPhoto()->withTrashed()->restore();
            $purchaseReceipt->purchaseReceiptBiaya()->withTrashed()->restore();
        });
    }
}
