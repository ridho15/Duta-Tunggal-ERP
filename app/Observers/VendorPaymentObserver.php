<?php

namespace App\Observers;

use App\Models\VendorPayment;
use App\Services\LedgerPostingService;
use Illuminate\Support\Facades\Log;

class VendorPaymentObserver
{
    protected $ledger;

    public function __construct()
    {
        $this->ledger = new LedgerPostingService();
    }

    public function updated(VendorPayment $payment)
    {
        if (strtolower($payment->status) === 'paid') {
            $this->ledger->postVendorPayment($payment);
            $this->updateAccountPayableAndInvoiceStatus($payment);
        }
    }

    public function created(VendorPayment $payment)
    {
        if (strtolower($payment->status) === 'paid') {
            $this->ledger->postVendorPayment($payment);
            $this->updateAccountPayableAndInvoiceStatus($payment);
        }
    }

    public function updateAccountPayableAndInvoiceStatus(VendorPayment $payment)
    {
        // Get all invoices from payment details
        $paymentDetails = $payment->vendorPaymentDetail()->get();

        foreach ($paymentDetails as $detail) {
            $invoiceId = $detail->invoice_id;
            $paidAmount = $detail->amount;

            // Update Account Payable
            $accountPayable = \App\Models\AccountPayable::where('invoice_id', $invoiceId)->first();
            if (!$accountPayable) {
                throw new \Exception("Account payable not found for invoice {$invoiceId}");
            }
            
            // Force update to ensure status is set correctly
            $accountPayable->status = 'Lunas';
            $accountPayable->paid = $accountPayable->total;
            $accountPayable->remaining = 0;
            $accountPayable->save();
        }
    }
}
