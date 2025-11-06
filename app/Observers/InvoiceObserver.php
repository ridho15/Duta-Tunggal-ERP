<?php

namespace App\Observers;

use App\Models\AccountPayable;
use App\Models\AccountReceivable;
use App\Models\Invoice;
use App\Services\LedgerPostingService;
use Carbon\Carbon;

class InvoiceObserver
{
    protected $ledger;

    public function __construct()
    {
        $this->ledger = new LedgerPostingService();
    }

    public function created(Invoice $invoice)
    {
        // Create AP or AR depending on source
        if ($invoice->from_model_type == 'App\\Models\\PurchaseOrder') {
            // Create Account Payable
            $accountPayable = AccountPayable::create([
                'invoice_id' => $invoice->id,
                'supplier_id' => $invoice->fromModel->supplier_id,
                'total' => $invoice->total,
                'paid' => 0,
                'remaining' => $invoice->total,
                'status' => 'Belum Lunas'
            ]);
            // Create Ageing Schedule
            $accountPayable->ageingSchedule()->create([
                'invoice_date' => $invoice->invoice_date,
                'due_date' => $invoice->due_date,
                'days_outstanding' => Carbon::parse($invoice->invoice_date)->diffInDays($invoice->due_date),
                'bucket' => 'Current'
            ]);
        } elseif ($invoice->from_model_type == 'App\\Models\\SaleOrder') {
            // Create Account Receivable
            $accountReceivable = AccountReceivable::create([
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->fromModel->customer_id,
                'total' => $invoice->total,
                'paid' => 0,
                'remaining' => $invoice->total,
                'status' => "Belum Lunas"
            ]);
            // Create Ageing Schedule
            $accountReceivable->ageingSchedule()->create([
                'invoice_date' => $invoice->invoice_date,
                'due_date' => $invoice->due_date,
                'days_outstanding' => Carbon::parse($invoice->invoice_date)->diffInDays($invoice->due_date),
                'bucket' => 'Current'
            ]);
            
            // Post journal entries for sales invoice
            $this->postSalesInvoice($invoice);
        }

        // If invoice already paid on creation, post to ledger
        if (strtolower($invoice->status) === 'paid') {
            $this->ledger->postInvoice($invoice);
        }
    }

    public function updated(Invoice $invoice)
    {
        // When invoice status becomes 'paid', post to ledger
        if (strtolower($invoice->status) === 'paid') {
            $this->ledger->postInvoice($invoice);
        }
    }

    protected function postSalesInvoice(Invoice $invoice)
    {
        // Prevent duplicate posting
        if (\App\Models\JournalEntry::where('source_type', Invoice::class)->where('source_id', $invoice->id)->exists()) {
            return;
        }

        $date = $invoice->invoice_date ?? Carbon::now()->toDateString();
        
        // Get COAs
        $arCoa = \App\Models\ChartOfAccount::where('code', '1120')->first(); // Accounts Receivable
        $revenueCoa = \App\Models\ChartOfAccount::where('code', '4000')->first(); // Revenue/Sales
        
        if (!$arCoa || !$revenueCoa) {
            return; // Skip if COAs not found
        }

        $total = (float) $invoice->total;

        // DEBIT: Accounts Receivable (customer owes money)
        \App\Models\JournalEntry::create([
            'coa_id' => $arCoa->id,
            'date' => $date,
            'reference' => $invoice->invoice_number,
            'description' => 'Sales Invoice - Accounts Receivable',
            'debit' => $total,
            'credit' => 0,
            'journal_type' => 'sales',
            'source_type' => Invoice::class,
            'source_id' => $invoice->id,
        ]);

        // CREDIT: Revenue/Sales (income earned)
        \App\Models\JournalEntry::create([
            'coa_id' => $revenueCoa->id,
            'date' => $date,
            'reference' => $invoice->invoice_number,
            'description' => 'Sales Invoice - Revenue',
            'debit' => 0,
            'credit' => $total,
            'journal_type' => 'sales',
            'source_type' => Invoice::class,
            'source_id' => $invoice->id,
        ]);
    }
}
