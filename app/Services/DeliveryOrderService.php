<?php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderLog;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class DeliveryOrderService
{
    public function updateStatus($deliveryOrder, $status)
    {
        $deliveryOrder->update([
            'status' => $status
        ]);

        $this->createLog(delivery_order_id: $deliveryOrder->id, status: $status);
    }

    public function createLog($delivery_order_id, $status)
    {
        DeliveryOrderLog::create([
            'delivery_order_id' => $delivery_order_id,
            'status' => $status,
            'confirmed_by' => Auth::user()->id,
        ]);
    }

    public function updateQuantity() {}

    public function generateDoNumber()
    {
        $date = now()->format('Ymd');

        // Hitung berapa PO pada hari ini
        $last = DeliveryOrder::whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->first();

        $number = 1;

        if ($last) {
            // Ambil nomor urut terakhir
            $lastNumber = intval(substr($last->do_number, -4));
            $number = $lastNumber + 1;
        }

        return 'DO-' . $date . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Post delivery order to general ledger. Creates JournalEntry rows linked to the delivery order.
     */
    public function postDeliveryOrder(DeliveryOrder $deliveryOrder): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', DeliveryOrder::class)->where('source_id', $deliveryOrder->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'Delivery order already posted to ledger'];
        }

        $date = $deliveryOrder->delivery_date ?? Carbon::now()->toDateString();

        // Determine COAs
        $inventoryCoa = ChartOfAccount::where('code', '1140.01')->first(); // inventory
        $cogsCoa = ChartOfAccount::where('code', '5000')->first(); // Cost of Goods Sold

        // Calculate total delivered value (COGS)
        $totalValue = 0;
        foreach ($deliveryOrder->deliveryOrderItem as $item) {
            $qtyDelivered = $item->quantity ?? 0;
            if ($qtyDelivered > 0) {
                // Get cost from product cost_price
                $costPerUnit = $item->product->cost_price ?? 0;
                $totalValue += $qtyDelivered * $costPerUnit;
            }
        }

        $entryData = [];

        // Debit COGS (Cost of Goods Sold)
        if ($totalValue > 0 && $cogsCoa) {
            $entryData[] = [
                'coa_id' => $cogsCoa->id,
                'date' => $date,
                'reference' => $deliveryOrder->do_number,
                'description' => 'Delivery Order - Cost of Goods Sold for ' . $deliveryOrder->do_number,
                'debit' => $totalValue,
                'credit' => 0,
                'journal_type' => 'sales',
                'source_type' => DeliveryOrder::class,
                'source_id' => $deliveryOrder->id,
            ];
        }

        // Credit Inventory
        if ($totalValue > 0 && $inventoryCoa) {
            $entryData[] = [
                'coa_id' => $inventoryCoa->id,
                'date' => $date,
                'reference' => $deliveryOrder->do_number,
                'description' => 'Delivery Order - Inventory reduction for ' . $deliveryOrder->do_number,
                'debit' => 0,
                'credit' => $totalValue,
                'journal_type' => 'sales',
                'source_type' => DeliveryOrder::class,
                'source_id' => $deliveryOrder->id,
            ];
        }

        // Validate balance
        if (!$this->validateJournalBalance($entryData)) {
            return ['status' => 'error', 'message' => 'Journal entries are not balanced'];
        }

        // Create entries
        $entries = [];
        foreach ($entryData as $data) {
            $entries[] = JournalEntry::create($data);
        }

        return ['status' => 'posted', 'entries' => $entries];
    }

    /**
     * Validate that journal entries are balanced (debit = credit)
     */
    public function validateJournalBalance(array $entries): bool
    {
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($entries as $entry) {
            if ($entry instanceof JournalEntry) {
                $totalDebit += $entry->debit ?? 0;
                $totalCredit += $entry->credit ?? 0;
            } else {
                $totalDebit += $entry['debit'] ?? 0;
                $totalCredit += $entry['credit'] ?? 0;
            }
        }

        return abs($totalDebit - $totalCredit) < 0.01; // allow small floating point differences
    }
}
