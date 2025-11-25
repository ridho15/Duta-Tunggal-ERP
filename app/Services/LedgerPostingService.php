<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\VendorPayment;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\Deposit;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Traits\JournalValidationTrait;

class LedgerPostingService
{
    use JournalValidationTrait;
    /**
     * Post invoice to general ledger. Creates JournalEntry rows linked to the invoice.
     */
    public function postInvoice(Invoice $invoice): array
    {
        // prevent duplicate posting
        if (JournalEntry::where('source_type', Invoice::class)->where('source_id', $invoice->id)->exists()) {
            Log::info('Invoice already posted, skipping', ['invoice_id' => $invoice->id]);
            return ['status' => 'skipped', 'message' => 'Invoice already posted to ledger'];
        }

        // Skip sales invoices - they are handled by InvoiceObserver
        if ($invoice->from_model_type === 'App\\Models\\SaleOrder') {
            Log::info('Skipping sales invoice');
            return ['status' => 'skipped', 'message' => 'Sales invoices are posted by InvoiceObserver'];
        }

        // Skip if not a purchase invoice
        if ($invoice->from_model_type !== 'App\\Models\\PurchaseOrder') {
            return ['status' => 'skipped', 'message' => 'Only purchase invoices are handled by this method'];
        }

        $date = $invoice->invoice_date ?? Carbon::now()->toDateString();

        // Determine COAs
        // Check if this is asset purchase
        $isAssetPurchase = false;
        $isImportPurchase = false;
        if ($invoice->from_model_type === PurchaseOrder::class) {
            $purchaseOrder = $invoice->fromModel;
            $isAssetPurchase = $purchaseOrder && $purchaseOrder->is_asset;
            $isImportPurchase = $purchaseOrder && $purchaseOrder->is_import;
        }
        
        $inventoryCoa = ChartOfAccount::where('code', '1140.01')->first(); // default inventory
        $fixedAssetCoa = ChartOfAccount::where('code', '1500')->first() ?? ChartOfAccount::find(11); // HARGA PEROLEHAN ASET TETAP
        $ppnMasukanCoa = ChartOfAccount::where('code', '1170.06')->first();
        $utangCoa = ChartOfAccount::where('code', '2110')->first();
        $unbilledPurchaseCoa = ChartOfAccount::where('code', '2100.10')->first(); // Penerimaan Barang Belum Tertagih

        // Use fixed asset COA if it's asset purchase, otherwise inventory
        $debitCoa = $isAssetPurchase ? $fixedAssetCoa : $inventoryCoa;

        // Totals
        $subtotal = (float) $invoice->subtotal;
        $tax = (float) $invoice->tax;
        $total = (float) $invoice->total;

        $entries = [];

        // For purchase invoices, inventory recognition now happens through QC approval
        // So we skip creating inventory debit entries here
    $isPurchaseInvoice = $invoice->from_model_type === PurchaseOrder::class;
    $isGoodsReceiptInvoice = $invoice->from_model_type === PurchaseReceipt::class;
        
        // For purchase invoices, credit unbilled purchase liability to close it
        // When invoice is received, convert unbilled purchase to accounts payable
        if ($isPurchaseInvoice && $subtotal > 0 && $unbilledPurchaseCoa) {
            $creditAmount = $isImportPurchase ? $subtotal : $subtotal + $tax;
            $entries[] = JournalEntry::create([
                'coa_id' => $unbilledPurchaseCoa->id,
                'date' => $date,
                'reference' => $invoice->invoice_number,
                'description' => 'Invoice received - close unbilled purchase for ' . $invoice->invoice_number,
                'debit' => 0,
                'credit' => $creditAmount,
                'journal_type' => 'purchase',
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]);
        }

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

        // Debit PPN Masukan for import purchases or non-procurement invoices only.
        // For local purchases, PPN is already included in the price, so no separate PPN Masukan entry needed.
        if (($isPurchaseInvoice && $isImportPurchase && $tax > 0 && $ppnMasukanCoa) ||
            (!$isPurchaseInvoice && !$isGoodsReceiptInvoice && $tax > 0 && $ppnMasukanCoa)) {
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
        } elseif (!$isGoodsReceiptInvoice && !$isPurchaseInvoice && $tax > 0 && $ppnMasukanCoa) {
            // Non-procurement invoices (e.g. services) can still recognize PPN immediately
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

        // Debit Accounts Payable for purchase invoices (adjust liability)
        // Credit Accounts Payable for non-purchase invoices (reduce liability)
        $accountsPayableAmount = $isPurchaseInvoice ? ($isImportPurchase ? $subtotal : $subtotal + $tax) : $subtotal + $tax;
        if ($accountsPayableAmount > 0 && $utangCoa) {
            $isDebit = $isPurchaseInvoice || !$isPurchaseInvoice; // Debit for purchase invoices, credit for others
            $entries[] = JournalEntry::create([
                'coa_id' => $utangCoa->id,
                'date' => $date,
                'reference' => $invoice->invoice_number,
                'description' => 'Accounts Payable for ' . $invoice->invoice_number,
                'debit' => $isDebit ? $accountsPayableAmount : 0,
                'credit' => $isDebit ? 0 : $accountsPayableAmount,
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

        // Validate that entries are balanced
        $this->validateJournalEntries($entries);

        return ['status' => 'posted', 'entries' => $entries];
    }

    /**
     * Post deposit creation to general ledger. Ensures deposit creation always
     * generates corresponding journal entries regardless of UI path.
     */
    public function postDeposit(\App\Models\Deposit $deposit): array
    {
        if (\App\Models\JournalEntry::where('source_type', \App\Models\Deposit::class)->where('source_id', $deposit->id)->exists()) {
            return ['status' => 'skipped', 'message' => 'Deposit already posted to ledger'];
        }

        $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($deposit);
        $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($deposit);
        $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($deposit);

        $entries = [];
        $date = now()->toDateString();

        // Supplier deposit (uang muka pembelian)
        if ($deposit->from_model_type === 'App\\Models\\Supplier') {
            // Debit: Uang Muka (deposit account)
            if ($deposit->coa_id) {
                $entries[] = \App\Models\JournalEntry::create([
                    'coa_id' => $deposit->coa_id,
                    'date' => $date,
                    'reference' => 'DEP-' . $deposit->id,
                    'description' => 'Deposit to supplier - ' . ($deposit->fromModel->name ?? ''),
                    'debit' => $deposit->amount,
                    'credit' => 0,
                    'journal_type' => 'deposit',
                    'source_type' => \App\Models\Deposit::class,
                    'source_id' => $deposit->id,
                    'cabang_id' => $branchId,
                    'department_id' => $departmentId,
                    'project_id' => $projectId,
                ]);
            }

            // Credit: Kas/Bank (try to find default)
            $bankCoa = \App\Models\ChartOfAccount::where('code', 'LIKE', '111%')->first();
            if ($bankCoa) {
                $entries[] = \App\Models\JournalEntry::create([
                    'coa_id' => $bankCoa->id,
                    'date' => $date,
                    'reference' => 'DEP-' . $deposit->id,
                    'description' => 'Payment for deposit to supplier - ' . ($deposit->fromModel->name ?? ''),
                    'debit' => 0,
                    'credit' => $deposit->amount,
                    'journal_type' => 'deposit',
                    'source_type' => \App\Models\Deposit::class,
                    'source_id' => $deposit->id,
                    'cabang_id' => $branchId,
                    'department_id' => $departmentId,
                    'project_id' => $projectId,
                ]);
            }

        } elseif ($deposit->from_model_type === 'App\\Models\\Customer') {
            // Customer deposit (receipt from customer)
            // Debit: Kas/Bank (coa_id in deposit)
            if ($deposit->coa_id) {
                $entries[] = \App\Models\JournalEntry::create([
                    'coa_id' => $deposit->coa_id,
                    'date' => $date,
                    'reference' => 'DEP-' . $deposit->id,
                    'description' => 'Deposit from customer - ' . ($deposit->fromModel->name ?? ''),
                    'debit' => $deposit->amount,
                    'credit' => 0,
                    'journal_type' => 'deposit',
                    'source_type' => \App\Models\Deposit::class,
                    'source_id' => $deposit->id,
                    'cabang_id' => $branchId,
                    'department_id' => $departmentId,
                    'project_id' => $projectId,
                ]);
            }

            // Credit: Customer deposit liability
            $liabilityCoa = \App\Models\ChartOfAccount::where('code', '2160.04')->first();
            if ($liabilityCoa) {
                $entries[] = \App\Models\JournalEntry::create([
                    'coa_id' => $liabilityCoa->id,
                    'date' => $date,
                    'reference' => 'DEP-' . $deposit->id,
                    'description' => 'Deposit from customer - ' . ($deposit->fromModel->name ?? ''),
                    'debit' => 0,
                    'credit' => $deposit->amount,
                    'journal_type' => 'deposit',
                    'source_type' => \App\Models\Deposit::class,
                    'source_id' => $deposit->id,
                    'cabang_id' => $branchId,
                    'department_id' => $departmentId,
                    'project_id' => $projectId,
                ]);
            }
        }

        // Validate
        $this->validateJournalEntries($entries);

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
        $details = $payment->vendorPaymentDetail()->get();

        $total = (float) ($details->sum('amount') ?: $payment->total_payment);

        if ($total <= 0) {
            return ['status' => 'skipped', 'message' => 'VendorPayment has no amount to post'];
        }

    $utangCoa = ChartOfAccount::where('code', '2110')->first();
    $defaultBankCoa = $payment->coa_id ? $payment->coa : ChartOfAccount::where('code', '1112.01')->first();
    $ppnMasukanCoa = ChartOfAccount::where('code', '1170.06')->first();
    $pph22Coa = ChartOfAccount::where('code', '1170.02')->first();
    $beaMasukCoa = ChartOfAccount::where('code', '5130')->first();

        $entries = [];

        if ($utangCoa) {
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

        $depositDetailsAmount = $details->filter(function ($detail) {
            return strtolower($detail->method ?? '') === 'deposit';
        })->sum('amount');

        $paymentMarkedDeposit = strtolower($payment->payment_method ?? '') === 'deposit';
        if ($depositDetailsAmount <= 0 && $paymentMarkedDeposit) {
            $depositDetailsAmount = $total;
        }

        $depositAmount = (float) min($total, $depositDetailsAmount);
        $cashBankAmount = (float) max(0, $total - $depositAmount);

        if ($depositAmount > 0) {
            $depositCoa = $this->resolveDepositCoa($payment);
            if ($depositCoa) {
                $entries[] = JournalEntry::create([
                    'coa_id' => $depositCoa->id,
                    'date' => $date,
                    'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                    'description' => 'Deposit / Uang Muka usage for payment id ' . $payment->id,
                    'debit' => 0,
                    'credit' => $depositAmount,
                    'journal_type' => 'payment',
                    'source_type' => VendorPayment::class,
                    'source_id' => $payment->id,
                ]);
            } else {
                // If deposit account is missing, fall back to bank/cash to keep journal balanced
                $cashBankAmount += $depositAmount;
                $depositAmount = 0;
            }
        }

        $nonDepositDetails = $details->filter(function ($detail) {
            return strtolower($detail->method ?? '') !== 'deposit';
        });

        if ($nonDepositDetails->isNotEmpty()) {
            $grouped = $nonDepositDetails->groupBy(function ($detail) {
                return $detail->coa_id ?? 'default';
            });

            foreach ($grouped as $coaKey => $group) {
                $amount = (float) $group->sum('amount');
                if ($amount <= 0) {
                    continue;
                }

                $coa = $coaKey === 'default'
                    ? $defaultBankCoa
                    : ChartOfAccount::find($group->first()->coa_id);

                if (!$coa) {
                    $coa = $defaultBankCoa;
                }

                if (!$coa) {
                    Log::error('No COA found for payment group', [
                        'coaKey' => $coaKey,
                        'group' => $group->toArray()
                    ]);
                    continue;
                }

                $entries[] = JournalEntry::create([
                    'coa_id' => $coa->id,
                    'date' => $date,
                    'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                    'description' => 'Bank/Cash for payment id ' . $payment->id . ' via ' . ($group->first()->method ?? 'Cash/Bank'),
                    'debit' => 0,
                    'credit' => $amount,
                    'journal_type' => 'payment',
                    'source_type' => VendorPayment::class,
                    'source_id' => $payment->id,
                ]);
            }
        } elseif ($cashBankAmount > 0) {
            // If no details or all details are deposit, use payment's coa_id or default bank coa
            $coa = $defaultBankCoa ?: ($payment->coa_id ? ChartOfAccount::find($payment->coa_id) : null);
            if ($coa) {
                $entries[] = JournalEntry::create([
                    'coa_id' => $coa->id,
                    'date' => $date,
                    'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                    'description' => 'Bank/Cash for payment id ' . $payment->id,
                    'debit' => 0,
                    'credit' => $cashBankAmount,
                    'journal_type' => 'payment',
                    'source_type' => VendorPayment::class,
                    'source_id' => $payment->id,
                ]);
            } else {
                Log::error('No COA available for payment credit entry', [
                    'payment_id' => $payment->id,
                    'defaultBankCoa_exists' => $defaultBankCoa ? true : false,
                    'payment_coa_id' => $payment->coa_id
                ]);
            }
        }

        if ($payment->is_import_payment && $defaultBankCoa) {
            $importDefinitions = [
                [
                    'amount' => (float) $payment->ppn_import_amount,
                    'debit_coa' => $ppnMasukanCoa,
                    'description' => 'PPN Impor'
                ],
                [
                    'amount' => (float) $payment->pph22_amount,
                    'debit_coa' => $pph22Coa,
                    'description' => 'PPh 22 Impor'
                ],
                [
                    'amount' => (float) $payment->bea_masuk_amount,
                    'debit_coa' => $beaMasukCoa,
                    'description' => 'Bea Masuk'
                ],
            ];

            foreach ($importDefinitions as $definition) {
                $amount = $definition['amount'];
                $debitCoa = $definition['debit_coa'];
                if ($amount <= 0 || !$debitCoa) {
                    continue;
                }

                $entries[] = JournalEntry::create([
                    'coa_id' => $debitCoa->id,
                    'date' => $date,
                    'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                    'description' => $definition['description'] . ' payment id ' . $payment->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'journal_type' => 'payment',
                    'source_type' => VendorPayment::class,
                    'source_id' => $payment->id,
                ]);

                $entries[] = JournalEntry::create([
                    'coa_id' => $defaultBankCoa->id,
                    'date' => $date,
                    'reference' => 'PAY-' . ($payment->id ?? 'N/A'),
                    'description' => 'Kas/Bank ' . strtolower($definition['description']) . ' payment id ' . $payment->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'journal_type' => 'payment',
                    'source_type' => VendorPayment::class,
                    'source_id' => $payment->id,
                ]);
            }
        }

        // Validate that entries are balanced
        $this->validateJournalEntries($entries);

        return ['status' => 'posted', 'entries' => $entries];
    }

    protected function resolveDepositCoa(VendorPayment $payment): ?ChartOfAccount
    {
        $deposit = Deposit::where('from_model_type', Supplier::class)
            ->where('from_model_id', $payment->supplier_id)
            ->where('status', 'active')
            ->first();

        if ($deposit && $deposit->coa) {
            return $deposit->coa;
        }

        $preferredCodes = ['1150.01', '1150.02', '1150'];
        foreach ($preferredCodes as $code) {
            $coa = ChartOfAccount::where('code', $code)->first();
            if ($coa) {
                return $coa;
            }
        }

        return ChartOfAccount::where('name', 'LIKE', '%UANG MUKA%')->first();
    }
}
