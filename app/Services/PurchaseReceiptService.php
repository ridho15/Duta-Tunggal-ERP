<?php

namespace App\Services;

use App\Models\PurchaseReceipt;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Support\Carbon;

class PurchaseReceiptService
{
    public function generateReceiptNumber()
    {
        $date = now()->format('Ymd');

        // Hitung berapa PO pada hari ini
        $lastPurchaseReceipt = PurchaseReceipt::whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->first();

        $number = 1;

        if ($lastPurchaseReceipt) {
            // Ambil nomor urut terakhir
            $lastNumber = intval(substr($lastPurchaseReceipt->receipt_number, -4));
            $number = $lastNumber + 1;
        }

        return 'RN-' . $date . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Post purchase receipt to general ledger. Creates JournalEntry rows linked to the receipt.
     */
    public function postPurchaseReceipt(PurchaseReceipt $receipt): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', PurchaseReceipt::class)->where('source_id', $receipt->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'Purchase receipt already posted to ledger'];
        }

        $date = $receipt->receipt_date ?? Carbon::now()->toDateString();

        // Determine COAs
        $inventoryCoa = ChartOfAccount::where('code', '1140.01')->first(); // inventory
        $inventoryInTransitCoa = ChartOfAccount::where('code', '1180.01')->first(); // barang dalam perjalanan

        // Calculate total received value
        $totalValue = 0;
        foreach ($receipt->purchaseReceiptItem as $item) {
            $qtyAccepted = $item->qty_accepted ?? 0;
            if ($qtyAccepted > 0) {
                // Get price from purchase order item
                $poItem = $item->purchaseOrderItem;
                if ($poItem) {
                    $totalValue += $qtyAccepted * $poItem->unit_price;
                }
            }
        }

        $entries = [];

        // Debit Inventory
        if ($totalValue > 0 && $inventoryCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $inventoryCoa->id,
                'date' => $date,
                'reference' => $receipt->receipt_number,
                'description' => 'Purchase Receipt - Inventory for ' . $receipt->receipt_number,
                'debit' => $totalValue,
                'credit' => 0,
                'journal_type' => 'purchase',
                'source_type' => PurchaseReceipt::class,
                'source_id' => $receipt->id,
            ]);
        }

        // Credit Inventory in Transit
        if ($totalValue > 0 && $inventoryInTransitCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $inventoryInTransitCoa->id,
                'date' => $date,
                'reference' => $receipt->receipt_number,
                'description' => 'Purchase Receipt - Inventory in Transit for ' . $receipt->receipt_number,
                'debit' => 0,
                'credit' => $totalValue,
                'journal_type' => 'purchase',
                'source_type' => PurchaseReceipt::class,
                'source_id' => $receipt->id,
            ]);
        }

        // Validate balance before creating entries
        if (!$this->validateJournalBalance($entries)) {
            return ['status' => 'error', 'message' => 'Journal entries are not balanced'];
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
