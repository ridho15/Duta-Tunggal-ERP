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

echo "=== TESTING CUSTOMER RECEIPT WITH MULTIPLE INVOICES ===\n\n";

// Get customer 22
$customer = Customer::find(22);
if (!$customer) {
    echo "Customer 22 not found!\n";
    exit(1);
}

echo "Customer: {$customer->name} (ID: {$customer->id})\n";
echo "Testing multiple invoice selection scenarios...\n\n";

// Get available invoices for customer 22
$invoices = DB::table('invoices')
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

echo "Available invoices for payment:\n";
foreach ($invoices as $invoice) {
    echo "  - {$invoice->invoice_number}: Rp " . number_format($invoice->remaining, 0, ',', '.') . "\n";
}
echo "\n";

// Test Scenario 1: Pay single invoice partially
echo "=== SCENARIO 1: Partial Payment of Single Invoice ===\n";
$firstInvoice = $invoices->first();
$partialAmount = 100000; // Pay 100k from available amount

$receipt1 = CustomerReceipt::create([
    'customer_id' => 22,
    'payment_date' => '2025-09-08',
    'total_payment' => $partialAmount,
    'selected_invoices' => [$firstInvoice->id],
    'invoice_receipts' => [$firstInvoice->id => $partialAmount],
    'payment_method' => 'Cash',
    'coa_id' => 1,
    'status' => 'Draft',
    'notes' => 'Partial payment test'
]);

$item1 = CustomerReceiptItem::create([
    'customer_receipt_id' => $receipt1->id,
    'invoice_id' => $firstInvoice->id,
    'amount' => $partialAmount,
    'method' => 'Cash'
]);

echo "Created partial payment:\n";
echo "  Receipt ID: {$receipt1->id}\n";
echo "  Invoice: {$firstInvoice->invoice_number}\n";
echo "  Amount: Rp " . number_format($partialAmount, 0, ',', '.') . "\n";
echo "  Receipt Item ID: {$item1->id}\n\n";

// Test Scenario 2: Pay multiple invoices
echo "=== SCENARIO 2: Multiple Invoice Payment ===\n";
$invoice1 = $invoices->get(0);
$invoice2 = $invoices->get(1) ?? $invoice1;
$invoice3 = $invoices->get(2) ?? $invoice1;

$amount1 = 50000;
$amount2 = 75000; 
$amount3 = 125000;
$totalAmount = $amount1 + $amount2 + $amount3;

$selectedInvoices = [$invoice1->id, $invoice2->id, $invoice3->id];
$invoiceReceipts = [
    $invoice1->id => $amount1,
    $invoice2->id => $amount2,
    $invoice3->id => $amount3
];

$receipt2 = CustomerReceipt::create([
    'customer_id' => 22,
    'payment_date' => '2025-09-08',
    'total_payment' => $totalAmount,
    'selected_invoices' => $selectedInvoices,
    'invoice_receipts' => $invoiceReceipts,
    'payment_method' => 'Transfer',
    'coa_id' => 1,
    'status' => 'Draft',
    'notes' => 'Multiple invoice payment test'
]);

// Create receipt items for each invoice
foreach ($invoiceReceipts as $invoiceId => $amount) {
    CustomerReceiptItem::create([
        'customer_receipt_id' => $receipt2->id,
        'invoice_id' => $invoiceId,
        'amount' => $amount,
        'method' => 'Transfer'
    ]);
}

echo "Created multiple invoice payment:\n";
echo "  Receipt ID: {$receipt2->id}\n";
echo "  Selected Invoices: " . json_encode($selectedInvoices) . "\n";
echo "  Invoice Receipts: " . json_encode($invoiceReceipts) . "\n";
echo "  Total Amount: Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
echo "  Receipt Items: " . count($invoiceReceipts) . "\n\n";

// Test Scenario 3: Full payment of one invoice
echo "=== SCENARIO 3: Full Payment of Single Invoice ===\n";
$lastInvoice = $invoices->last();
$fullAmount = $lastInvoice->remaining;

$receipt3 = CustomerReceipt::create([
    'customer_id' => 22,
    'payment_date' => '2025-09-08',
    'total_payment' => $fullAmount,
    'selected_invoices' => [$lastInvoice->id],
    'invoice_receipts' => [$lastInvoice->id => $fullAmount],
    'payment_method' => 'Cash',
    'coa_id' => 1,
    'status' => 'Paid',
    'notes' => 'Full payment test'
]);

$item3 = CustomerReceiptItem::create([
    'customer_receipt_id' => $receipt3->id,
    'invoice_id' => $lastInvoice->id,
    'amount' => $fullAmount,
    'method' => 'Cash'
]);

echo "Created full payment:\n";
echo "  Receipt ID: {$receipt3->id}\n";
echo "  Invoice: {$lastInvoice->invoice_number}\n";
echo "  Amount: Rp " . number_format($fullAmount, 0, ',', '.') . "\n";
echo "  Status: Paid\n";
echo "  Receipt Item ID: {$item3->id}\n\n";

// Summary
echo "=== TESTING SUMMARY ===\n";
echo "Created " . CustomerReceipt::where('customer_id', 22)->count() . " customer receipts for testing\n";
echo "Created " . CustomerReceiptItem::whereHas('customerReceipt', function($q) {
    $q->where('customer_id', 22);
})->count() . " receipt items\n\n";

echo "Now you can test the Customer Receipt form with:\n";
echo "1. Multiple invoice selection\n";
echo "2. Partial payments\n";
echo "3. Full payments\n";
echo "4. Different payment methods\n";
echo "5. Various amount distributions\n\n";

echo "Open the Customer Receipt form in browser to test invoice selection!\n";
