<?php

namespace App\Observers;

use App\Models\AccountReceivable;
use App\Models\CustomerReceiptItem;
use App\Models\Deposit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CustomerReceiptItemObserver
{
    public function created(CustomerReceiptItem $customerReceiptItem): void
    {
        // Use invoice_id from customer_receipt_item if available, otherwise use from customer_receipt
        $invoiceId = $customerReceiptItem->invoice_id ?? $customerReceiptItem->customerReceipt->invoice_id;
        $accountReceivable = AccountReceivable::where('invoice_id', $invoiceId)->first();
        $customerReceipt = $customerReceiptItem->customerReceipt;
        
        // Update account receivable
        if ($accountReceivable) {
            $accountReceivable->paid = $accountReceivable->paid + $customerReceiptItem->amount;
            $accountReceivable->remaining = $accountReceivable->remaining - $customerReceiptItem->amount;
            $accountReceivable->save();
        }
        
        // Update status based on remaining amount
        if ($accountReceivable && $accountReceivable->remaining == 0) {
            $accountReceivable->invoice->update([
                'status' => 'paid'
            ]);

            $accountReceivable->update([
                'status' => 'Lunas'
            ]);

            if ($accountReceivable->ageingSchedule) {
                $accountReceivable->ageingSchedule->delete();
            }
        } elseif ($accountReceivable && $accountReceivable->paid > 0 && $accountReceivable->total > $accountReceivable->remaining) {
            $accountReceivable->invoice->update([
                'status' => 'partially_paid'
            ]);
        }
        
        // Update customer receipt status based on all selected invoices
        $this->updateCustomerReceiptStatus($customerReceipt);

        $deposit = Deposit::where('from_model_type', 'App\Models\Customer')
            ->where('from_model_id', $customerReceipt->customer_id)->where('status', 'active')->first();
        if ($deposit) {
            $deposit->remaining_amount = $deposit->remaining_amount - $customerReceiptItem->amount;
            $deposit->used_amount = $deposit->used_amount + $customerReceiptItem->amount;
            $deposit->save();

            $customerReceiptItem->depositLog()->create([
                'deposit_id' => $deposit->id,
                'amount' => $customerReceiptItem->amount,
                'type' => 'use',
                'created_by' => Auth::user() ? Auth::user()->id : 1 // Fallback to user ID 1 if no auth context
            ]);
        }

        if ($customerReceiptItem->coa_id || $customerReceipt->payment_method === 'Deposit') {
            $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($customerReceiptItem);
            $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($customerReceiptItem);
            $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($customerReceiptItem);
            
            $debitCoaId = $customerReceiptItem->coa_id;
            $debitDescription = 'Customer receipt item';
            
            // Define AR COA for credit entry
            $arCoaId = \App\Models\ChartOfAccount::where('code', '1120')->first()?->id ?? $customerReceiptItem->coa_id;
            
            if ($customerReceipt->payment_method === 'Deposit') {
                // For deposit payments from customer:
                // Dr: Kas/Bank (coa_id)
                // Cr: Hutang Titipan Konsumen (2160.04) - reduce liability
                // Cr: Accounts Receivable (1120) - reduce receivable
                $debitCoaId = $customerReceiptItem->coa_id;
                $debitDescription = 'Customer receipt item - Deposit from customer';
                
                // Additional CREDIT entry for Hutang Titipan Konsumen
                $liabilityCoaId = \App\Models\ChartOfAccount::where('code', '2160.04')->first()?->id;
                if ($liabilityCoaId) {
                    \App\Models\JournalEntry::create([
                        'coa_id' => $liabilityCoaId,
                        'date' => Carbon::now(),
                        'reference' => 'CR-' . $customerReceiptItem->id,
                        'description' => 'Customer receipt item - Deposit liability reduction',
                        'credit' => $customerReceiptItem->amount,
                        'journal_type' => 'Sales',
                        'source_type' => \App\Models\CustomerReceiptItem::class,
                        'source_id' => $customerReceiptItem->id,
                        'cabang_id' => $branchId,
                        'department_id' => $departmentId,
                        'project_id' => $projectId,
                    ]);
                }
            }
            
            // DEBIT entry
            $customerReceiptItem->journalEntry()->create([
                'coa_id' => $debitCoaId,
                'date' => Carbon::now(),
                'description' => $debitDescription,
                'debit' => $customerReceiptItem->amount,
                'journal_type' => 'Sales',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
            ]);
            
            // CREDIT: Accounts Receivable (reducing receivable)
            $arCoaId = \App\Models\ChartOfAccount::where('code', '1120')->first()?->id ?? $customerReceiptItem->coa_id;
            \App\Models\JournalEntry::create([
                'coa_id' => $arCoaId,
                'date' => Carbon::now(),
                'reference' => 'CR-' . $customerReceiptItem->id,
                'description' => 'Customer receipt item - Accounts Receivable',
                'credit' => $customerReceiptItem->amount,
                'journal_type' => 'Sales',
                'source_type' => \App\Models\CustomerReceiptItem::class,
                'source_id' => $customerReceiptItem->id,
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
            ]);
        }
    }
    
    private function updateCustomerReceiptStatus($customerReceipt)
    {
        // Check status of all invoices in selected_invoices
        if (!empty($customerReceipt->selected_invoices)) {
            $allPaid = true;
            $anyPartial = false;
            
            foreach ($customerReceipt->selected_invoices as $invoiceId) {
                $accountReceivable = AccountReceivable::where('invoice_id', $invoiceId)->first();
                if ($accountReceivable) {
                    if ($accountReceivable->remaining > 0) {
                        $allPaid = false;
                        if ($accountReceivable->paid > 0) {
                            $anyPartial = true;
                        }
                    }
                }
            }
            
            if ($allPaid) {
                $customerReceipt->update(['status' => 'Paid']);
            } elseif ($anyPartial) {
                $customerReceipt->update(['status' => 'Partial']);
            }
        }
    }
}
