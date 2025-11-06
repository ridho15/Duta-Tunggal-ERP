<?php

namespace App\Services;

use App\Models\PurchaseReceipt;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Support\Carbon;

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
     * Post purchase receipt to general ledger. Creates JournalEntry rows linked to the receipt.
     */
    public function postPurchaseReceipt(PurchaseReceipt $receipt): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', PurchaseReceipt::class)->where('source_id', $receipt->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'Purchase receipt already posted to ledger'];
        }

        $receipt->loadMissing([
            'purchaseReceiptItem.purchaseOrderItem',
            'purchaseReceiptItem.product.inventoryCoa',
            'purchaseReceiptItem.product.unbilledPurchaseCoa',
        ]);

        $date = $receipt->receipt_date ?? Carbon::now()->toDateString();

        $defaultInventoryCoa = $this->resolveCoaByCodes(['1140.10', '1140.01']);
        $defaultUnbilledPurchaseCoa = $this->resolveCoaByCodes(['2190.10', '1180.01']);

        $debitTotals = [];
        $creditTotals = [];

        foreach ($receipt->purchaseReceiptItem as $item) {
            $qtyAccepted = max(0, $item->qty_accepted ?? 0);
            if ($qtyAccepted <= 0) {
                continue;
            }

            $poItem = $item->purchaseOrderItem;
            $unitPrice = $poItem?->unit_price ?? 0;
            if ($unitPrice <= 0) {
                continue;
            }

            $amount = round($qtyAccepted * $unitPrice, 2);
            if ($amount <= 0) {
                continue;
            }

            $product = $item->product;
            $inventoryCoa = $product?->inventoryCoa?->exists ? $product->inventoryCoa : $defaultInventoryCoa;
            $unbilledPurchaseCoa = $product?->unbilledPurchaseCoa?->exists ? $product->unbilledPurchaseCoa : $defaultUnbilledPurchaseCoa;

            if (! $inventoryCoa || ! $unbilledPurchaseCoa) {
                continue;
            }

            $debitTotals[$inventoryCoa->id]['coa'] = $inventoryCoa;
            $debitTotals[$inventoryCoa->id]['amount'] = ($debitTotals[$inventoryCoa->id]['amount'] ?? 0) + $amount;

            $creditTotals[$unbilledPurchaseCoa->id]['coa'] = $unbilledPurchaseCoa;
            $creditTotals[$unbilledPurchaseCoa->id]['amount'] = ($creditTotals[$unbilledPurchaseCoa->id]['amount'] ?? 0) + $amount;
        }

        if (empty($debitTotals) || empty($creditTotals)) {
            return ['status' => 'skipped', 'message' => 'No journal entries generated'];
        }

        $entries = [];

        foreach ($debitTotals as $debitData) {
            $entries[] = JournalEntry::create([
                'coa_id' => $debitData['coa']->id,
                'date' => $date,
                'reference' => $receipt->receipt_number,
                'description' => 'Purchase Receipt - Inventory for ' . $receipt->receipt_number,
                'debit' => round($debitData['amount'], 2),
                'credit' => 0,
                'journal_type' => 'purchase',
                'source_type' => PurchaseReceipt::class,
                'source_id' => $receipt->id,
            ]);
        }

        foreach ($creditTotals as $creditData) {
            $entries[] = JournalEntry::create([
                'coa_id' => $creditData['coa']->id,
                'date' => $date,
                'reference' => $receipt->receipt_number,
                'description' => 'Purchase Receipt - Unbilled Purchase for ' . $receipt->receipt_number,
                'debit' => 0,
                'credit' => round($creditData['amount'], 2),
                'journal_type' => 'purchase',
                'source_type' => PurchaseReceipt::class,
                'source_id' => $receipt->id,
            ]);
        }

        if (! $this->validateJournalBalance($entries)) {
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
}
