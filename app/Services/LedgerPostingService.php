<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\VendorPayment;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use Illuminate\Support\Carbon;

class LedgerPostingService
{
    /**
     * Post invoice to general ledger. Creates JournalEntry rows linked to the invoice.
     */
    public function postInvoice(Invoice $invoice): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', Invoice::class)->where('source_id', $invoice->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'Invoice already posted to ledger'];
        }

        $date = $invoice->invoice_date ?? Carbon::now()->toDateString();

        // Determine COAs
        // Check if this is asset purchase
        $isAssetPurchase = false;
        if ($invoice->from_model_type === 'App\\Models\\PurchaseOrder') {
            $purchaseOrder = $invoice->fromModel;
            $isAssetPurchase = $purchaseOrder && $purchaseOrder->is_asset;
        }
        
        $inventoryCoa = ChartOfAccount::where('code', '1140.01')->first(); // default inventory
        $fixedAssetCoa = ChartOfAccount::where('code', '1500')->first() ?? ChartOfAccount::find(11); // HARGA PEROLEHAN ASET TETAP
        $ppnMasukanCoa = ChartOfAccount::where('code', '1170.06')->first();
        $utangCoa = ChartOfAccount::where('code', '2110')->first();

        // Use fixed asset COA if it's asset purchase, otherwise inventory
        $debitCoa = $isAssetPurchase ? $fixedAssetCoa : $inventoryCoa;

        // Totals
        $subtotal = (float) $invoice->subtotal;
        $tax = (float) $invoice->tax;
        $total = (float) $invoice->total;

        $entries = [];

        // For purchase invoices, inventory recognition now happens through QC approval
        // So we skip creating inventory debit entries here
        $isPurchaseInvoice = $invoice->from_model_type === 'App\\Models\\PurchaseOrder';
        
        // Debit Inventory or Fixed Asset (skip for purchase invoices - inventory recognized via QC)
        if (!$isPurchaseInvoice && $subtotal > 0 && $debitCoa) {
            $description = $isAssetPurchase ? 'Purchase - Fixed Asset for ' . $invoice->invoice_number : 'Purchase - Inventory for ' . $invoice->invoice_number;
            $entries[] = JournalEntry::create([
                'coa_id' => $debitCoa->id,
                'date' => $date,
                'reference' => $invoice->invoice_number,
                'description' => $description,
                'debit' => $subtotal,
                'credit' => 0,
                'journal_type' => 'purchase',
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]);
        }

        // Debit PPN Masukan (skip for purchase invoices - tax recognized via QC)
        if (!$isPurchaseInvoice && $tax > 0 && $ppnMasukanCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $ppnMasukanCoa->id,
                'date' => $date,
                'reference' => $invoice->invoice_number,
                'description' => 'PPN Masukan for ' . $invoice->invoice_number,
                'debit' => $tax,
                'credit' => 0,
                'journal_type' => 'purchase',
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]);
        }

        // Credit Accounts Payable
        $accountsPayableCredit = $subtotal + $tax;
        if ($accountsPayableCredit > 0 && $utangCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $utangCoa->id,
                'date' => $date,
                'reference' => $invoice->invoice_number,
                'description' => 'Accounts Payable for ' . $invoice->invoice_number,
                'debit' => 0,
                'credit' => $accountsPayableCredit,
                'journal_type' => 'purchase',
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]);
        }

        // Handle other fees (biaya lain) from purchase order
        if ($invoice->from_model_type === 'App\\Models\\PurchaseOrder') {
            $purchaseOrder = $invoice->fromModel;
            if ($purchaseOrder && $purchaseOrder->exists) {
                foreach ($purchaseOrder->purchaseOrderBiaya as $biaya) {
                    if ($biaya->masuk_invoice == 1 && $biaya->coa) {
                        $biayaAmount = ($biaya->total * $biaya->currency->to_rupiah);
                        if ($biayaAmount > 0) {
                            // Debit expense account for the cost
                            $entries[] = JournalEntry::create([
                                'coa_id' => $biaya->coa_id,
                                'date' => $date,
                                'reference' => $invoice->invoice_number,
                                'description' => 'Purchase cost - ' . $biaya->nama_biaya . ' for ' . $invoice->invoice_number,
                                'debit' => $biayaAmount,
                                'credit' => 0,
                                'journal_type' => 'purchase',
                                'source_type' => Invoice::class,
                                'source_id' => $invoice->id,
                            ]);

                            // Credit Accounts Payable for the cost
                            $entries[] = JournalEntry::create([
                                'coa_id' => $utangCoa->id,
                                'date' => $date,
                                'reference' => $invoice->invoice_number,
                                'description' => 'Accounts Payable for ' . $biaya->nama_biaya . ' - ' . $invoice->invoice_number,
                                'debit' => 0,
                                'credit' => $biayaAmount,
                                'journal_type' => 'purchase',
                                'source_type' => Invoice::class,
                                'source_id' => $invoice->id,
                            ]);
                        }
                    }
                }
            }
        }

        return ['status' => 'posted', 'entries' => $entries];
    }

    /**
     * Post vendor payment (cash/bank) to ledger. Debits AP and credits bank/cash.
     */
    public function postVendorPayment(VendorPayment $payment): array
    {
        if (JournalEntry::where('source_type', VendorPayment::class)->where('source_id', $payment->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'VendorPayment already posted to ledger'];
        }

        $date = $payment->payment_date ?? Carbon::now()->toDateString();

        $total = (float) $payment->total_payment;

        // Determine COAs
        $utangCoa = ChartOfAccount::where('code', '2110')->first();
        $bankCoa = $payment->coa_id ? $payment->coa : ChartOfAccount::where('code', '1112.01')->first();

        $entries = [];

        // Debit Accounts Payable
        if ($total > 0 && $utangCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $utangCoa->id,
                'date' => $date,
                'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                'description' => 'Payment to supplier for payment id ' . $payment->id,
                'debit' => $total,
                'credit' => 0,
                'journal_type' => 'payment',
                'source_type' => VendorPayment::class,
                'source_id' => $payment->id,
            ]);
        }

        // Credit Bank/Cash (use payment.coa_id if set)
        if ($total > 0 && $bankCoa) {
            $entries[] = JournalEntry::create([
                'coa_id' => $bankCoa->id,
                'date' => $date,
                'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                'description' => 'Bank/Cash for payment id ' . $payment->id,
                'debit' => 0,
                'credit' => $total,
                'journal_type' => 'payment',
                'source_type' => VendorPayment::class,
                'source_id' => $payment->id,
            ]);
        }

        return ['status' => 'posted', 'entries' => $entries];
    }
}
