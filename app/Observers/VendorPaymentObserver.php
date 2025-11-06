<?php

namespace App\Observers;

use App\Models\VendorPayment;
use App\Services\LedgerPostingService;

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
        }
    }

    public function created(VendorPayment $payment)
    {
        if (strtolower($payment->status) === 'paid') {
            $this->ledger->postVendorPayment($payment);
        }
    }
}
