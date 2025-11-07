<?php

namespace App\Services;

use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PurchaseReceiptService
{
    /**
     * Lightweight cache so repeated COA lookups by code stay fast.
     *
     * @var array<string, ?ChartOfAccount>
     */
    protected static array $coaCache = [];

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
     * Post purchase receipt to general ledger.
     * Note: Individual items should be sent to QC separately using sendItemToQualityControl()
     */
    public function postPurchaseReceipt(PurchaseReceipt $receipt): array
    {
        // For now, this method just validates the receipt structure
        // Individual item posting happens when items are sent to QC

        $receipt->loadMissing([
            'purchaseReceiptItem.purchaseOrderItem',
            'purchaseReceiptItem.product',
            'purchaseReceiptBiaya.coa',
        ]);

        $validItems = 0;
        foreach ($receipt->purchaseReceiptItem as $item) {
            $qtyAccepted = max(0, $item->qty_accepted ?? 0);
            if ($qtyAccepted > 0) {
                $poItem = $item->purchaseOrderItem;
                $unitPrice = $poItem?->unit_price ?? 0;
                if ($unitPrice > 0) {
                    $validItems++;
                }
            }
        }

        if ($validItems === 0) {
            return ['status' => 'skipped', 'message' => 'No valid items to process'];
        }

        return ['status' => 'validated', 'message' => 'Receipt validated. Send individual items to QC for journal posting.'];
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

    protected function resolveCoaByCodes(array $codes): ?ChartOfAccount
    {
        foreach ($codes as $code) {
            if (! $code) {
                continue;
            }

            if (! array_key_exists($code, self::$coaCache)) {
                self::$coaCache[$code] = ChartOfAccount::where('code', $code)->first();
            }

            if (self::$coaCache[$code]) {
                return self::$coaCache[$code];
            }
        }

        return null;
    }

    protected function getCoaByCode(string $code): ?ChartOfAccount
    {
        if (! array_key_exists($code, self::$coaCache)) {
            self::$coaCache[$code] = ChartOfAccount::where('code', $code)->first();
        }

        return self::$coaCache[$code];
    }

    /**
     * Send purchase receipt item to quality control.
     * Creates temporary procurement journal entry when item is sent to QC.
     */
    public function sendItemToQualityControl(PurchaseReceiptItem $item): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', PurchaseReceiptItem::class)
                       ->where('source_id', $item->id)
                       ->where('description', 'like', '%Temporary Procurement%')
                       ->exists()) {
            return ['status' => 'skipped', 'message' => 'Item already sent to quality control'];
        }

        $item->loadMissing([
            'purchaseOrderItem',
            'product.temporaryProcurementCoa',
            'product.unbilledPurchaseCoa',
            'purchaseReceipt.currency'
        ]);

        $qtyAccepted = max(0, $item->qty_accepted ?? 0);
        if ($qtyAccepted <= 0) {
            return ['status' => 'skipped', 'message' => 'No accepted quantity to send to QC'];
        }

        $poItem = $item->purchaseOrderItem;
        $unitPrice = $poItem?->unit_price ?? 0;
        if ($unitPrice <= 0) {
            return ['status' => 'skipped', 'message' => 'Invalid unit price'];
        }

        $amount = round($qtyAccepted * $unitPrice, 2);
        if ($amount <= 0) {
            return ['status' => 'skipped', 'message' => 'Invalid amount'];
        }

        $product = $item->product;
        $temporaryProcurementCoa = $product?->temporaryProcurementCoa?->exists ? $product->temporaryProcurementCoa : null;

        if (! $temporaryProcurementCoa) {
            return ['status' => 'skipped', 'message' => 'No temporary procurement COA configured for product'];
        }

        // Find unbilled purchase COA from product configuration
        $unbilledPurchaseCoa = $product?->unbilledPurchaseCoa?->exists ? $product->unbilledPurchaseCoa : null;
        if (! $unbilledPurchaseCoa) {
            return ['status' => 'skipped', 'message' => 'No unbilled purchase COA configured for product'];
        }

        $date = $item->purchaseReceipt->receipt_date ?? Carbon::now()->toDateString();

        // Create transaction ID for double-entry bookkeeping
        $transactionId = (string) Str::uuid();

        // Debit temporary procurement position when item is sent to QC
        $debitEntry = JournalEntry::create([
            'coa_id' => $temporaryProcurementCoa->id,
            'date' => $date,
            'reference' => $item->purchaseReceipt->receipt_number,
            'description' => 'Temporary Procurement - Item sent to QC: ' . $product->name . ' (' . $qtyAccepted . ' ' . $product->unit . ')',
            'debit' => round($amount, 2),
            'credit' => 0,
            'journal_type' => 'procurement',
            'source_type' => PurchaseReceiptItem::class,
            'source_id' => $item->id,
            'transaction_id' => $transactionId,
        ]);

        // Credit unbilled purchase liability
        $creditEntry = JournalEntry::create([
            'coa_id' => $unbilledPurchaseCoa->id,
            'date' => $date,
            'reference' => $item->purchaseReceipt->receipt_number,
            'description' => 'Temporary Procurement - Item sent to QC: ' . $product->name . ' (' . $qtyAccepted . ' ' . $product->unit . ')',
            'debit' => 0,
            'credit' => round($amount, 2),
            'journal_type' => 'procurement',
            'source_type' => PurchaseReceiptItem::class,
            'source_id' => $item->id,
            'transaction_id' => $transactionId,
        ]);

        // Mark the item as sent to QC
        $item->update(['is_sent' => true]);

        return ['status' => 'posted', 'entries' => [$debitEntry, $creditEntry]];
    }

    /**
     * Post inventory for purchase receipt item after quality control approval.
     * Creates inventory entry and closes the temporary procurement position.
     */
    public function postItemInventoryAfterQC(PurchaseReceiptItem $item): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', PurchaseReceiptItem::class)
                       ->where('source_id', $item->id)
                       ->where('description', 'like', '%Inventory Stock%')
                       ->exists()) {
            return ['status' => 'skipped', 'message' => 'Item inventory already posted'];
        }

        $item->loadMissing([
            'purchaseOrderItem',
            'product.inventoryCoa',
            'product.temporaryProcurementCoa',
            'product.unbilledPurchaseCoa',
            'purchaseReceipt.currency'
        ]);

        $qtyAccepted = max(0, $item->qty_accepted ?? 0);
        if ($qtyAccepted <= 0) {
            return ['status' => 'skipped', 'message' => 'No accepted quantity to post inventory'];
        }

        $poItem = $item->purchaseOrderItem;
        $unitPrice = $poItem?->unit_price ?? 0;
        if ($unitPrice <= 0) {
            return ['status' => 'skipped', 'message' => 'Invalid unit price'];
        }

        $amount = round($qtyAccepted * $unitPrice, 2);
        if ($amount <= 0) {
            return ['status' => 'skipped', 'message' => 'Invalid amount'];
        }

        $product = $item->product;
        $inventoryCoa = $product?->inventoryCoa?->exists ? $product->inventoryCoa : $this->resolveCoaByCodes(['1140.10', '1140.01']);
        $temporaryProcurementCoa = $product?->temporaryProcurementCoa?->exists ? $product->temporaryProcurementCoa : null;
        $unbilledPurchaseCoa = $product?->unbilledPurchaseCoa?->exists ? $product->unbilledPurchaseCoa : $this->resolveCoaByCodes(['1180.01']);

        if (! $inventoryCoa || ! $temporaryProcurementCoa || ! $unbilledPurchaseCoa) {
            return ['status' => 'skipped', 'message' => 'Missing required COA configuration'];
        }

        $date = $item->purchaseReceipt->receipt_date ?? Carbon::now()->toDateString();

        $entries = [];

        // Debit inventory account
        $entries[] = JournalEntry::create([
            'coa_id' => $inventoryCoa->id,
            'date' => $date,
            'reference' => $item->purchaseReceipt->receipt_number,
            'description' => 'Inventory Stock - QC Approved: ' . $product->name . ' (' . $qtyAccepted . ' ' . $product->unit . ')',
            'debit' => round($amount, 2),
            'credit' => 0,
            'journal_type' => 'inventory',
            'source_type' => PurchaseReceiptItem::class,
            'source_id' => $item->id,
        ]);

        // Credit temporary procurement position to close it
        $entries[] = JournalEntry::create([
            'coa_id' => $temporaryProcurementCoa->id,
            'date' => $date,
            'reference' => $item->purchaseReceipt->receipt_number,
            'description' => 'Close Temporary Procurement - QC Approved: ' . $product->name . ' (' . $qtyAccepted . ' ' . $product->unit . ')',
            'debit' => 0,
            'credit' => round($amount, 2),
            'journal_type' => 'inventory',
            'source_type' => PurchaseReceiptItem::class,
            'source_id' => $item->id,
        ]);

        if (! $this->validateJournalBalance($entries)) {
            return ['status' => 'error', 'message' => 'Journal entries are not balanced'];
        }

        return ['status' => 'posted', 'entries' => $entries];
    }

    /**
     * Zero out temporary procurement positions when purchase receipt is completed.
     * This reverses the temporary procurement entries created when items were sent to QC.
     */
    public function zeroOutTemporaryProcurementPositions(PurchaseReceipt $receipt): array
    {
        // Get item IDs for this receipt
        $itemIds = $receipt->purchaseReceiptItem()->pluck('id');

        if ($itemIds->isEmpty()) {
            return ['status' => 'success', 'message' => 'No items found for this receipt'];
        }

        // Get all temporary procurement entries for this receipt's items
        $tempEntries = JournalEntry::where('description', 'like', '%Temporary Procurement%')
            ->where('source_type', PurchaseReceiptItem::class)
            ->whereIn('source_id', $itemIds)
            ->where('coa_id', $this->getCoaByCode('1400.01')->id) // Temporary Procurement COA
            ->get();

        if ($tempEntries->isEmpty()) {
            return ['status' => 'success', 'message' => 'No temporary procurement entries to zero out'];
        }

        // Calculate total debit amount from temporary procurement entries
        $totalDebit = $tempEntries->sum('debit');

        if ($totalDebit <= 0) {
            return ['status' => 'success', 'message' => 'No debit amount to zero out'];
        }

        // Create transaction ID for this operation
        $transactionId = Str::uuid();

        // Create reversing entries:
        // 1. Credit the temporary procurement account (reverse the original debit)
        $entries[] = [
            'date' => now(),
            'coa_id' => $this->getCoaByCode('1400.01')->id, // Temporary Procurement COA
            'debit' => 0,
            'credit' => round($totalDebit, 2),
            'description' => 'Zero out temporary procurement positions - ' . $receipt->receipt_number,
            'transaction_id' => $transactionId,
            'journal_type' => 'inventory',
            'source_type' => PurchaseReceipt::class,
            'source_id' => $receipt->id,
        ];

        // 2. Debit the unbilled purchase account (reverse the original credit)
        $entries[] = [
            'date' => now(),
            'coa_id' => $this->getCoaByCode('1180.01')->id, // Unbilled Purchase COA
            'debit' => round($totalDebit, 2),
            'credit' => 0,
            'description' => 'Zero out temporary procurement positions - ' . $receipt->receipt_number,
            'transaction_id' => $transactionId,
            'journal_type' => 'inventory',
            'source_type' => PurchaseReceipt::class,
            'source_id' => $receipt->id,
        ];

        if (! $this->validateJournalBalance($entries)) {
            return ['status' => 'error', 'message' => 'Journal entries are not balanced'];
        }

        // Post the entries
        foreach ($entries as $entryData) {
            JournalEntry::create($entryData);
        }

        return ['status' => 'posted', 'entries' => $entries];
    }
}
