<?php

namespace App\Observers;

use App\Http\Controllers\HelperController;
use App\Models\AccountPayable;
use App\Models\ChartOfAccount;
use App\Models\Deposit;
use App\Models\DepositLog;
use App\Models\JournalEntry;
use App\Models\VendorPaymentDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class VendorPaymentDetailObserver
{
    /**
     * Handle the VendorPaymentDetail "created" event.
     */
    public function created(VendorPaymentDetail $vendorPaymentDetail): void
    {
        $accountPayable = AccountPayable::where('invoice_id', $vendorPaymentDetail->invoice_id)->first();
        $vendorPayment = $vendorPaymentDetail->vendorPayment;
        // Update account payable
        if ($accountPayable) {
            $accountPayable->update([
                'paid' => $accountPayable->paid + $vendorPaymentDetail->amount,
                'remaining' => max(0, $accountPayable->remaining - $vendorPaymentDetail->amount),
            ]);
        }
        // Update vendor payment
        if ($accountPayable->remaining == 0) {
            $vendorPayment->update([
                'status' => 'Paid'
            ]);

            $accountPayable->invoice->update([
                'status' => 'paid'
            ]);

            $accountPayable->update([
                'status' => 'Lunas'
            ]);

            $accountPayable->ageingSchedule->delete();
        } elseif ($accountPayable->paid > 0 && $accountPayable->total > $accountPayable->remaining) {
            $vendorPayment->update([
                'status' => 'Partial'
            ]);

            $accountPayable->invoice->update([
                'status' => 'partially_paid'
            ]);
        }

        $detailMethod = strtolower($vendorPaymentDetail->method ?? $vendorPayment->payment_method ?? '');
        if ($detailMethod === 'deposit') {
            $deposit = Deposit::where('from_model_type', 'App\Models\Supplier')
                ->where('from_model_id', $vendorPayment->supplier_id)
                ->where('status', 'active')
                ->first();

            if ($deposit) {
                $deposit->remaining_amount = max(0, $deposit->remaining_amount - $vendorPaymentDetail->amount);
                $deposit->used_amount = $deposit->used_amount + $vendorPaymentDetail->amount;
                if ($deposit->remaining_amount <= 0) {
                    $deposit->status = 'closed';
                }
                $deposit->save();

                $vendorPaymentDetail->depositLog()->create([
                    'deposit_id' => $deposit->id,
                    'amount' => $vendorPaymentDetail->amount,
                    'type' => 'use',
                    'created_by' => Auth::id(),
                ]);
            }
        }

        if ($vendorPaymentDetail->coa_id) {
                $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($vendorPaymentDetail);
                $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($vendorPaymentDetail);
                $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($vendorPaymentDetail);
                // Temporarily disable journal posting to avoid double entries
                // $vendorPaymentDetail->journalEntry()->create([
                //     'coa_id' => $vendorPaymentDetail->coa_id,
                //     'date' => Carbon::now(),
                //     'description' => 'Vendor Payment Detail',
                //     'credit' => $vendorPaymentDetail->amount,
                //     'journal_type' => 'Purchase',
                //     'cabang_id' => $branchId,
                //     'department_id' => $departmentId,
                //     'project_id' => $projectId,
                // ]);
        }
    }

    /**
     * Handle the VendorPaymentDetail "updated" event.
     */
    public function updated(VendorPaymentDetail $vendorPaymentDetail): void
    {
        //
    }

    /**
     * Handle the VendorPaymentDetail "deleted" event.
     */
    public function deleted(VendorPaymentDetail $vendorPaymentDetail): void
    {
        //
    }

    /**
     * Handle the VendorPaymentDetail "restored" event.
     */
    public function restored(VendorPaymentDetail $vendorPaymentDetail): void
    {
        //
    }

    /**
     * Handle the VendorPaymentDetail "force deleted" event.
     */
    public function forceDeleted(VendorPaymentDetail $vendorPaymentDetail): void
    {
        //
    }
}
