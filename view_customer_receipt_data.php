#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CustomerReceipt;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\AccountReceivable;
use App\Models\CustomerReceiptItem;
use Illuminate\Support\Facades\DB;

echo "=== CUSTOMER RECEIPT DATA OVERVIEW ===\n\n";

// Get customer 22
$customer = Customer::find(22);
echo "Customer: {$customer->name} (ID: {$customer->id})\n\n";

// Show all customer receipts
$receipts = CustomerReceipt::where('customer_id', 22)->with('customerReceiptItem')->get();
echo "Total Customer Receipts: " . $receipts->count() . "\n\n";

foreach ($receipts as $receipt) {
    echo "Receipt ID: {$receipt->id}\n";
    echo "  Date: {$receipt->payment_date}\n";
    echo "  Total Payment: Rp " . number_format($receipt->total_payment, 0, ',', '.') . "\n";
    echo "  Status: {$receipt->status}\n";
    echo "  Payment Method: {$receipt->payment_method}\n";
    echo "  Selected Invoices: " . json_encode($receipt->selected_invoices) . "\n";
    echo "  Invoice Receipts: " . json_encode($receipt->invoice_receipts) . "\n";
    echo "  Receipt Items: " . $receipt->customerReceiptItem->count() . "\n";
    
    foreach ($receipt->customerReceiptItem as $item) {
        $invoice = Invoice::find($item->invoice_id);
        $invoiceNumber = $invoice ? $invoice->invoice_number : $item->invoice_id;
        echo "    - Invoice {$invoiceNumber}: Rp " . number_format($item->amount, 0, ',', '.') . " ({$item->method})\n";
    }
    
    if ($receipt->notes) {
        echo "  Notes: {$receipt->notes}\n";
    }
    echo "\n";
}

// Show remaining outstanding invoices
echo "=== REMAINING OUTSTANDING INVOICES ===\n";
$outstandingInvoices = DB::table('invoices')
    ->join('sale_orders', function($join) {
        $join->on('invoices.from_model_id', '=', 'sale_orders.id')
             ->where('sale_orders.customer_id', 22)
             ->whereIn('sale_orders.status', ['confirmed', 'received', 'completed'])
             ->whereNull('sale_orders.deleted_at');
    })
    ->join('account_receivables', 'invoices.id', '=', 'account_receivables.invoice_id')
    ->where('invoices.from_model_type', 'App\\Models\\SaleOrder')
    ->where('account_receivables.remaining', '>', 0)
    ->whereNull('invoices.deleted_at')
    ->whereNull('account_receivables.deleted_at')
    ->select('invoices.*', 'account_receivables.remaining')
    ->distinct()
    ->get();

$totalOutstanding = 0;
foreach ($outstandingInvoices as $invoice) {
    echo "Invoice {$invoice->invoice_number}:\n";
    echo "  Remaining: Rp " . number_format($invoice->remaining, 0, ',', '.') . "\n";
    $totalOutstanding += $invoice->remaining;
}

echo "\nTotal Outstanding Amount: Rp " . number_format($totalOutstanding, 0, ',', '.') . "\n\n";

echo "=== FORM TESTING READY ===\n";
echo "You now have:\n";
echo "✅ Multiple invoices with different amounts\n";
echo "✅ Partial and full payment examples\n";
echo "✅ Various customer receipt scenarios\n";
echo "✅ Outstanding amounts to test with\n\n";

echo "Test the Customer Receipt form by:\n";
echo "1. Opening /admin/customer-receipts/create\n";
echo "2. Selecting Customer Testing 1 (ID: 22)\n";
echo "3. Checking/unchecking different invoices\n";
echo "4. Entering different amounts for each invoice\n";
echo "5. Verifying the total payment calculation\n";
echo "6. Submitting the form\n";
echo "7. Checking that selected_invoices and invoice_receipts are saved correctly\n\n";

echo "Use the browser console to see JavaScript debug messages during form interaction.\n";
